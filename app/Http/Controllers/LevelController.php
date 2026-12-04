<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Level;
use Inertia\Inertia;

class LevelController extends Controller
{
    private function getActiveSchoolId(Request $request)
    {
        if ($request->user()->role === 'super_admin' && session('active_school_id')) {
            return session('active_school_id');
        }
        return $request->user()->school_id;
    }

    public function index(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);
        $school = $schoolId ? \App\Models\School::find($schoolId) : null;
        $cycle = \App\Services\EducationCycleService::detectCycle(null, $school);
        $isSecondary = ($cycle === \App\Services\EducationCycleService::CYCLE_SECONDAIRE);

        return Inertia::render('Levels/Index', [
            'school_cycle' => $cycle,
            'levels' => Level::where('school_id', $schoolId)
                ->with(['censeur', 'surveillant'])
                ->orderBy('order')
                ->get(),
            'available_censeurs' => $isSecondary
                ? \App\Models\User::where('school_id', $schoolId)
                    ->whereIn('role', ['censeur', 'vice_principal'])
                    ->get()
                : [],
            'available_surveillants' => $isSecondary
                ? \App\Models\User::where('school_id', $schoolId)
                    ->where('role', 'surveillant')
                    ->get()
                : [],
        ]);
    }

    public function store(Request $request)
    {
        return back()->with('error', 'La structure des niveaux est gérée par cycle (Secondaire, Primaire, Maternelle). Utilisez l\'initialisation par cycle.');
    }

    /**
     * Initialise en 1 clic les niveaux officiels d'un cycle (Maternelle, Primaire, Secondaire)
     * dans le module Niveaux existant, sans dupliquer les niveaux déjà présents.
     */
    public function seedCycle(Request $request)
    {
        $request->validate([
            'cycle'   => 'required|in:maternelle,primaire,secondaire',
            'section' => 'required|in:francophone,anglophone',
        ]);

        $schoolId = $this->getActiveSchoolId($request);
        $presets = \App\Services\EducationCycleService::getPresetLevels($request->cycle, $request->section);
        $created = 0;

        foreach ($presets as $preset) {
            $exists = Level::where('school_id', $schoolId)
                ->where('name', $preset['name'])
                ->where('section', $preset['section'])
                ->exists();

            if (!$exists) {
                Level::create([
                    'school_id' => $schoolId,
                    'name'      => $preset['name'],
                    'section'   => $preset['section'],
                    'order'     => $preset['order'],
                ]);
                $created++;
            }
        }

        return back()->with('success', $created > 0
            ? "{$created} niveau(x) ajouté(s) pour le cycle {$request->cycle} ({$request->section})."
            : "Tous les niveaux de ce cycle existent déjà.");
    }

    public function update(Request $request, Level $level)
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'order' => 'required|integer|min:1|max:12',
            'censeur_id' => 'nullable|exists:users,id',
            'surveillant_id' => 'nullable|exists:users,id'
        ]);

        $schoolId = $this->getActiveSchoolId($request);

        // Check if censeur is already assigned to another level (Secondary only)
        if ($request->filled('censeur_id') && (int) $request->censeur_id !== (int) $level->censeur_id) {
            $exists = Level::where('school_id', $schoolId)
                ->where('censeur_id', $request->censeur_id)
                ->exists();
            if ($exists) {
                return back()->with('error', 'Ce censeur est déjà assigné à un autre niveau.');
            }
        }

        $level->update($request->only('name', 'order', 'censeur_id', 'surveillant_id'));

        // Update all classes of this level with the new censeur
        \App\Models\Classe::where('level_id', $level->id)->update(['censeur_id' => $request->censeur_id]);

        return redirect()->back()->with('success', 'Niveau mis à jour.');
    }

    public function destroy(Level $level)
    {
        return back()->with('error', 'La suppression des niveaux de base est désactivée pour préserver la structure académique.');
    }
}
