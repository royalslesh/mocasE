<?php

namespace App\Http\Controllers;

use App\Models\Matiere;
use App\Models\Classe;
use App\Models\Note;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubjectController extends Controller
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

        return Inertia::render('Subjects/Index', [
            'subjects' => Matiere::where('school_id', $schoolId)->with('classes')->get(),
            'classes' => Classe::where('school_id', $schoolId)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);

        $request->validate([
            'nom' => 'required|string|max:191',
            'coef_default' => 'nullable|integer|min:1',
            'groupe' => 'nullable|string|max:100',
            'selected_classes' => 'nullable|array',
            'selected_classes.*.id' => 'required_with:selected_classes|exists:classes,id',
            'selected_classes.*.coefficient' => 'required_with:selected_classes|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $schoolId) {
            $subject = Matiere::create([
                'nom' => $request->nom,
                'coef' => $request->coef_default ?? 1,
                'school_id' => $schoolId,
            ]);

            if ($request->selected_classes) {
                foreach ($request->selected_classes as $classData) {
                    $subject->classes()->attach($classData['id'], [
                        'coefficient' => $classData['coefficient']
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Matière enregistrée avec succès.');
        });
    }

    public function update(Request $request, Matiere $subject)
    {
        $request->validate([
            'nom' => 'required|string|max:191',
            'coef_default' => 'nullable|integer|min:1',
            'groupe' => 'nullable|string|max:100',
            'selected_classes' => 'nullable|array',
            'selected_classes.*.id' => 'required_with:selected_classes|exists:classes,id',
            'selected_classes.*.coefficient' => 'required_with:selected_classes|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $subject) {
            $subject->update([
                'nom' => $request->nom,
                'coef' => $request->coef_default ?? 1,
            ]);

            $syncData = [];
            if ($request->selected_classes) {
                foreach ($request->selected_classes as $classData) {
                    $syncData[$classData['id']] = ['coefficient' => $classData['coefficient']];
                }
            }

            // Trouver les classes dissociées et supprimer les affectations enseignants
            $currentClasseIds = $subject->classes()->pluck('classes.id')->toArray();
            $newClasseIds = array_map('intval', array_keys($syncData));
            $detachedIds = array_diff($currentClasseIds, $newClasseIds);

            if (!empty($detachedIds)) {
                // Supprimer les affectations enseignants pour les classes dissociées
                // Les notes sont CONSERVÉES (ne pas les supprimer)
                TeacherAssignment::where('subject_id', $subject->id)
                    ->whereIn('classe_id', $detachedIds)
                    ->delete();
            }

            $subject->classes()->sync($syncData);

            return redirect()->back()->with('success', 'Matière mise à jour avec succès.');
        });
    }

    public function destroy(Matiere $subject)
    {
        try {
            DB::transaction(function () use ($subject) {
                $subjectId = $subject->id;

                // 1. Détacher les classes associées (matiere_classe)
                $subject->classes()->detach();

                // 2. Supprimer les notes enregistrées pour cette matière
                Note::where('matiere_id', $subjectId)->delete();

                // 3. Supprimer les trimestres associés
                DB::table('trimestre')->where('matiere_id', $subjectId)->delete();

                // 4. Supprimer les affectations des professeurs pour cette matière
                TeacherAssignment::where('subject_id', $subjectId)->delete();

                // 5. Supprimer de l'emploi du temps
                DB::table('timetables')->where('matiere_id', $subjectId)->delete();

                // 6. Supprimer les demandes d'extension de saisie
                DB::table('grade_extension_requests')->where('subject_id', $subjectId)->delete();

                // 7. Nettoyer les éventuelles anciennes liaisons enseignants
                if (\Illuminate\Support\Facades\Schema::hasTable('enseignants')) {
                    DB::table('enseignants')->where('matiere_id', $subjectId)->update(['matiere_id' => 0]);
                }

                // 8. Supprimer la matière
                $subject->delete();
            });

            return redirect()->back()->with('success', "Matière {$subject->nom} et toutes ses données associées ont été supprimées avec succès.");
        } catch (\Throwable $e) {
            Log::error("Erreur suppression matière {$subject->id}: " . $e->getMessage());
            return redirect()->back()->with('error', "Impossible de supprimer la matière : " . $e->getMessage());
        }
    }
}
