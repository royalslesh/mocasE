<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends Controller
{
    public function index()
    {
        // On réinitialise l'école active quand on revient à la liste globale
        session()->forget('active_school_name');

        return Inertia::render('SuperAdmin/Schools/Index', [
            'schools' => School::with(['proviseur', 'adjoint'])->get()
        ]);
    }

    public function storeSchool(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'proviseur_name' => 'required|string|max:255',
            'proviseur_email' => 'required|email|unique:users,email',
            'adjoint_name' => 'nullable|string|max:255',
            'adjoint_email' => 'nullable|email|unique:users,email',
            'cycle' => 'nullable|in:secondaire,primaire,maternelle',
            'section' => 'nullable|in:francophone,anglophone',
            'head_title' => 'nullable|string|max:100',
            'sections_config' => 'nullable|array',
            'theme_color' => 'nullable|string|max:50',
        ]);

        $cycle = $request->input('cycle', 'secondaire');
        $section = $request->input('section', 'francophone');
        $defaultHeadTitle = in_array($cycle, ['primaire', 'maternelle'], true) ? 'Directeur' : 'Proviseur';
        $sectionsConfig = array_merge($request->sections_config ?? [], [
            'cycle'   => $cycle,
            'section' => $section,
        ]);

        $academicYear = date('n') >= 8 ? (date('Y') . '-' . (date('Y') + 1)) : ((date('Y') - 1) . '-' . date('Y'));

        return DB::transaction(function () use ($request, $cycle, $section, $defaultHeadTitle, $sectionsConfig, $academicYear) {
            $school = School::create([
                'name' => $request->name,
                'head_title' => $request->head_title ?: $defaultHeadTitle,
                'academic_year' => $academicYear,
                'sections_config' => $sectionsConfig,
                'theme_color' => $request->theme_color ?? 'emerald',
                'super_admin_consent' => true, // Granted by default — Proviseur can revoke
            ]);

            $proviseur = User::create([
                'name' => $request->proviseur_name,
                'email' => $request->proviseur_email,
                'password' => Hash::make('Mocas2026'), // Default temporary password
                'role' => User::ROLE_PROVISEUR,
                'school_id' => $school->id,
            ]);

            $school->update(['proviseur_id' => $proviseur->id]);

            if ($request->adjoint_name) {
                $adjoint = User::create([
                    'name' => $request->adjoint_name,
                    'email' => $request->adjoint_email,
                    'password' => Hash::make('Mocas2026'),
                    'role' => User::ROLE_PROVISEUR, // Assistant Proviseur also has Proviseur role
                    'school_id' => $school->id,
                ]);
                $school->update(['adjoint_id' => $adjoint->id]);
            }

            // Automate creation of official levels according to the chosen cycle (Secondaire, Primaire, Maternelle)
            $defaultLevels = \App\Services\EducationCycleService::getPresetLevels($cycle, $section);

            foreach ($defaultLevels as $levelData) {
                \App\Models\Level::create([
                    'name'      => $levelData['name'],
                    'section'   => $levelData['section'],
                    'order'     => $levelData['order'],
                    'school_id' => $school->id,
                ]);
            }

            return redirect()->back()->with('success', "École ({$cycle}), Responsable et Niveaux créés avec succès.");
        });
    }

    public function manage(School $school)
    {
        // Stockage du nom et de l'id de l'école en session pour la gestion globale
        session([
            'active_school_name' => $school->name,
            'active_school_id' => $school->id,
        ]);

        // Chargement des informations liées à l'école pour la gestion
        $school->load(['proviseur', 'adjoint']);

        $staff = User::where('school_id', $school->id)
            ->whereNotIn('role', ['etudiant', 'super_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return Inertia::render('SuperAdmin/Schools/Manage', [
            'school' => $school,
            'staff' => $staff,
        ]);
    }

    public function update(Request $request, School $school)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'head_title' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:255',
            'contacts' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $school->update($request->only('name', 'head_title', 'city', 'contacts', 'description'));

        return redirect()->back()->with('success', 'Établissement mis à jour avec succès.');
    }

    public function toggleSchoolStatus(School $school)
    {
        $school->update(['is_active' => !$school->is_active]);
        return redirect()->back()->with('success', 'Statut de l\'école mis à jour.');
    }

    public function toggleSuperAdminConsent(School $school)
    {
        $school->update(['super_admin_consent' => !$school->super_admin_consent]);
        return redirect()->back()->with('success', 'Consentement mis à jour.');
    }

    /**
     * Changer le Proviseur de l'établissement (Action réservée exclusivement au Super Admin).
     */
    public function changeProviseur(Request $request, School $school)
    {
        $request->validate([
            'mode' => 'required|in:existing,new',
            'user_id' => 'required_if:mode,existing|nullable|exists:users,id',
            'name' => 'required_if:mode,new|nullable|string|max:255',
            'email' => 'required_if:mode,new|nullable|email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'old_proviseur_action' => 'nullable|in:enseignant,censeur,detach',
        ]);

        return DB::transaction(function () use ($request, $school) {
            $oldProviseur = $school->proviseur;
            $newProviseur = null;

            if ($request->mode === 'existing') {
                $newProviseur = User::findOrFail($request->user_id);
                $newProviseur->update([
                    'role' => User::ROLE_PROVISEUR,
                    'school_id' => $school->id,
                ]);
            } else {
                $newProviseur = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password ?: 'Mocas2026'),
                    'role' => User::ROLE_PROVISEUR,
                    'school_id' => $school->id,
                ]);
            }

            // Mise à jour de l'ancien proviseur s'il existe et diffère
            if ($oldProviseur && $oldProviseur->id !== $newProviseur->id) {
                if ($request->old_proviseur_action === 'censeur') {
                    $oldProviseur->update(['role' => User::ROLE_CENSEUR]);
                } elseif ($request->old_proviseur_action === 'detach') {
                    $oldProviseur->update(['school_id' => null, 'role' => User::ROLE_VISITEUR]);
                } else {
                    $oldProviseur->update(['role' => User::ROLE_ENSEIGNANT]);
                }
            }

            $school->update(['proviseur_id' => $newProviseur->id]);

            return redirect()->back()->with('success', "Le Proviseur de l'établissement {$school->name} a été changé pour {$newProviseur->name} avec succès.");
        });
    }
}
