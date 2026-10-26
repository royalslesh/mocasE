<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\DisciplineRecord;
use App\Models\Eleve;
use App\Models\School;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    private function getSchoolId(): int
    {
        $user = Auth::user();
        if ($user->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $user->school_id;
    }

    /**
     * Interface de scan & saisie rapide d'appel pour le Surveillant Général.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();

        $classes = Classe::where('school_id', $schoolId)
            ->withCount('eleves')
            ->orderBy('nom')
            ->get();

        $selectedClasseId = $request->query('classe_id', $classes->first()?->id);
        $selectedDate = $request->query('date', now()->format('Y-m-d'));

        $selectedClasse = null;
        $slots = collect();

        if ($selectedClasseId) {
            $selectedClasse = Classe::with(['eleves' => function ($q) {
                $q->orderBy('nom')->orderBy('prenom');
            }])->where('school_id', $schoolId)->find($selectedClasseId);

            if ($selectedClasse) {
                $carbonDate = Carbon::parse($selectedDate);
                $dayNames = [
                    1 => 'lundi',
                    2 => 'mardi',
                    3 => 'mercredi',
                    4 => 'jeudi',
                    5 => 'vendredi',
                    6 => 'samedi',
                    7 => 'dimanche',
                ];
                $jour = $dayNames[$carbonDate->dayOfWeekIso] ?? 'lundi';

                $slots = Timetable::where('classe_id', $selectedClasse->id)
                    ->where('jour', $jour)
                    ->with(['matiere', 'teacher'])
                    ->orderBy('order')
                    ->orderBy('heure_debut')
                    ->get();

                if ($slots->isEmpty()) {
                    $slots = collect([
                        (object) ['order' => 1, 'heure_debut' => '07:30', 'heure_fin' => '08:30', 'matiere' => (object) ['nom' => 'Période 1']],
                        (object) ['order' => 2, 'heure_debut' => '08:30', 'heure_fin' => '09:30', 'matiere' => (object) ['nom' => 'Période 2']],
                        (object) ['order' => 3, 'heure_debut' => '09:30', 'heure_fin' => '10:30', 'matiere' => (object) ['nom' => 'Période 3']],
                        (object) ['order' => 4, 'heure_debut' => '10:45', 'heure_fin' => '11:45', 'matiere' => (object) ['nom' => 'Période 4']],
                        (object) ['order' => 5, 'heure_debut' => '11:45', 'heure_fin' => '12:45', 'matiere' => (object) ['nom' => 'Période 5']],
                        (object) ['order' => 6, 'heure_debut' => '13:15', 'heure_fin' => '14:15', 'matiere' => (object) ['nom' => 'Période 6']],
                        (object) ['order' => 7, 'heure_debut' => '14:15', 'heure_fin' => '15:15', 'matiere' => (object) ['nom' => 'Période 7']],
                    ]);
                }
            }
        }

        // Récupérer les absences déjà saisies pour ce jour
        $existingRecords = DisciplineRecord::where('school_id', $schoolId)
            ->whereDate('date_incident', $selectedDate)
            ->where('type', 'absence')
            ->whereIn('eleve_id', $selectedClasse?->eleves->pluck('id') ?? [])
            ->get()
            ->keyBy('eleve_id');

        return Inertia::render('Attendance/Scan', [
            'classes'          => $classes,
            'selectedClasse'   => $selectedClasse,
            'selectedDate'     => $selectedDate,
            'slots'            => $slots,
            'existingRecords'  => $existingRecords,
            'userRole'         => $user->role,
        ]);
    }

    /**
     * Enregistre en masse les présences / absences constatées (via scan ou saisie manuelle).
     */
    public function storeBatch(Request $request)
    {
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'date'      => 'required|date',
            'sequence'  => 'nullable|integer|min:1|max:6',
            'students'  => 'required|array',
            'students.*.eleve_id' => 'required|exists:eleves,id',
            'students.*.hours_absent' => 'required|integer|min:0|max:10',
            'students.*.motif' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $schoolId = $this->getSchoolId();
        $classe = Classe::where('school_id', $schoolId)->findOrFail($validated['classe_id']);
        $sequence = $validated['sequence'] ?? 1;

        DB::transaction(function () use ($validated, $schoolId, $user, $sequence) {
            foreach ($validated['students'] as $item) {
                $eleveId = $item['eleve_id'];
                $hoursAbsent = (int) $item['hours_absent'];
                $motif = $item['motif'] ?? 'Absence constatée lors de l\'appel journalier';

                // Supprimer l'enregistrement précédent de ce jour pour cet élève si présent
                DisciplineRecord::where('school_id', $schoolId)
                    ->where('eleve_id', $eleveId)
                    ->whereDate('date_incident', $validated['date'])
                    ->where('type', 'absence')
                    ->delete();

                // Si l'élève a des heures d'absence, créer le nouvel enregistrement
                if ($hoursAbsent > 0) {
                    DisciplineRecord::create([
                        'school_id'     => $schoolId,
                        'eleve_id'      => $eleveId,
                        'user_id'       => $user->id,
                        'type'          => 'absence',
                        'valeur'        => $hoursAbsent,
                        'motif'         => $motif,
                        'date_incident' => $validated['date'],
                        'sequence'      => $sequence,
                    ]);
                }
            }
        });

        return redirect()->back()->with('success', 'Feuille d\'appel enregistrée avec succès. Les absences ont été intégrées aux dossiers disciplinaires.');
    }
}
