<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\GradingDeadline;
use App\Models\GradeExtensionRequest;
use App\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeadlineController extends Controller
{
    /**
     * Affichage du panneau de contrôle des séquences et délais (Proviseur)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $school = $user->school ?? School::find($schoolId);

        $deadlines = GradingDeadline::where('school_id', $schoolId)->orderBy('sequence')->get();
        $requests = GradeExtensionRequest::where('school_id', $schoolId)
            ->with(['teacher', 'classe', 'subject'])
            ->latest()
            ->get();

        // Récupérer l'état d'ouverture de chaque séquence (1 à 6) dans l'établissement
        $firstClass = Classe::where('school_id', $schoolId)->first();
        $sequenceStates = [];
        for ($s = 1; $s <= 6; $s++) {
            $field = "seq{$s}_auth";
            $sequenceStates[$s] = $firstClass ? (bool) $firstClass->$field : false;
        }

        return Inertia::render('Proviseur/Deadlines', [
            'deadlines' => $deadlines,
            'sequenceStates' => $sequenceStates,
            'extensionRequests' => $requests,
            'school' => $school ? [
                'id' => $school->id,
                'name' => $school->name,
                'academic_year' => $school->academic_year ?? '2025/2026',
            ] : null,
        ]);
    }

    /**
     * Bascule d'ouverture / fermeture individuelle d'UNE séquence (Séquence par Séquence)
     */
    public function toggleSequence(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['proviseur', 'super_admin'])) {
            abort(403, "Action réservée au Proviseur ou Super Administrateur.");
        }

        $request->validate([
            'sequence' => 'required|integer|min:1|max:6',
        ]);

        $schoolId = $user->school_id;
        $sequence = (int) $request->sequence;
        $authField = "seq{$sequence}_auth";

        // Vérifier l'état actuel sur la première classe
        $firstClass = Classe::where('school_id', $schoolId)->first();
        $isCurrentlyOpen = $firstClass ? (bool) $firstClass->$authField : false;
        $newState = !$isCurrentlyOpen;

        // Mise à jour de CETTE séquence uniquement pour toutes les classes de l'établissement
        Classe::where('school_id', $schoolId)->update([$authField => $newState]);

        // S'assurer que le compte établissement est débloqué pour la saisie
        $school = $user->school ?? School::find($schoolId);
        if ($school && !$school->is_grades_submission_open && $newState) {
            $school->update(['is_grades_submission_open' => true]);
        }

        $statusWord = $newState ? "ouverte à la saisie" : "verrouillée";
        return back()->with('success', "La Séquence {$sequence} est désormais {$statusWord} pour l'ensemble des classes.");
    }

    /**
     * Enregistrement en masse des dates limites par séquence
     */
    public function storeDeadlines(Request $request)
    {
        $schoolId = $request->user()->school_id;

        $request->validate([
            'deadlines' => 'required|array',
            'deadlines.*.sequence' => 'required|integer|min:1|max:6',
            'deadlines.*.start_date' => 'nullable|date',
            'deadlines.*.end_date' => 'nullable|date',
        ]);

        foreach ($request->deadlines as $d) {
            $startDate = !empty($d['start_date']) ? $d['start_date'] : null;
            $endDate = !empty($d['end_date']) ? $d['end_date'] : null;

            GradingDeadline::updateOrCreate(
                ['school_id' => $schoolId, 'sequence' => (int) $d['sequence']],
                [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]
            );
        }

        return back()->with('success', 'Les délais de saisie par séquence ont été enregistrés.');
    }

    /**
     * Demande de dérogation formulée par un enseignant
     */
    public function requestExtension(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:matieres,id',
            'sequence' => 'required|integer|min:1|max:6',
            'reason' => 'required|string|max:500',
        ]);

        GradeExtensionRequest::create([
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'classe_id' => $request->classe_id,
            'subject_id' => $request->subject_id,
            'sequence' => $request->sequence,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return back()->with('success', "Votre demande de dérogation a été transmise à la Direction.");
    }

    /**
     * Réponse du Proviseur à une demande de dérogation
     */
    public function respondToExtension(Request $request, GradeExtensionRequest $extension)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        if ($extension->school_id !== $request->user()->school_id) {
            abort(403, "Non autorisé.");
        }

        $extension->update(['status' => $request->status]);

        $decision = $request->status === 'approved' ? 'approuvée' : 'rejetée';
        return back()->with('success', "La demande de dérogation a été {$decision}.");
    }
}
