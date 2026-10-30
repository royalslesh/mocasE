<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Level;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Eleve;
use App\Models\DisciplineRecord;
use App\Models\TeacherAssignment;
use App\Models\GradingDeadline;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClasseController extends Controller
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
        $user = $request->user();

        $classesQuery = Classe::where('school_id', $schoolId);
        $levelsQuery = Level::where('school_id', $schoolId);

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $levelsQuery->where('censeur_id', $user->id);
            $classesQuery->whereIn('level_id', $managedLevelIds);
        }

        return Inertia::render('Classes/Index', [
            'classes' => $classesQuery->with(['level.censeur', 'filiere', 'matieres', 'professeurPrincipal'])->get(),
            'levels' => $levelsQuery->with('censeur')->orderBy('order')->get(),
            'filieres' => Filiere::where('school_id', $schoolId)->get(),
            'teachers' => \App\Models\User::where('school_id', $schoolId)->whereIn('role', ['enseignant', 'censeur', 'vice_principal', 'proviseur'])->select('id', 'name', 'role')->get(),
        ]);
    }

    private function generateAutoIncrementedClassName($schoolId, $levelId, $baseNom, $section)
    {
        $baseNom = trim($baseNom);

        // Si l'utilisateur a spécifié un suffixe explicite, respecter sa saisie
        if ($section === 'anglophone') {
            if (preg_match('/ [A-Z]$/i', $baseNom)) {
                return strtoupper($baseNom);
            }
        } else {
            if (preg_match('/\d+$/', $baseNom)) {
                return strtoupper($baseNom);
            }
        }

        $upperBase = strtoupper($baseNom);

        // Récupérer toutes les classes existantes pour cette école et ce niveau ayant cette base
        $existingClasses = Classe::where('school_id', $schoolId)
            ->where('level_id', $levelId)
            ->where(function ($q) use ($upperBase) {
                $q->where('nom', $upperBase)
                  ->orWhere('nom', 'LIKE', $upperBase . ' %');
            })
            ->get();

        // 1. S'il n'y a aucune classe : c'est la seule et première -> PAS de numéro, PAS de lettre !
        if ($existingClasses->isEmpty()) {
            return $upperBase;
        }

        // 2. Si une seule classe existait
        if ($existingClasses->count() === 1) {
            $first = $existingClasses->first();
            $firstNom = strtoupper(trim($first->nom));

            // Si la première classe s'appelait exactement la base (ex: "SIXIEME" ou "FORM 1") sans suffixe
            if ($firstNom === $upperBase) {
                if ($section === 'anglophone') {
                    // La 1ère devient "FORM 1 A", la nouvelle devient "FORM 1 B"
                    $first->update(['nom' => $upperBase . ' A']);
                    return $upperBase . ' B';
                } else {
                    // La 1ère devient "SIXIEME 1", la nouvelle devient "SIXIEME 2"
                    $first->update(['nom' => $upperBase . ' 1']);
                    return $upperBase . ' 2';
                }
            }
        }

        // 3. S'il y a déjà plusieurs classes ou si des suffixes existent déjà
        if ($section === 'anglophone') {
            $maxChar = 'A';
            foreach ($existingClasses as $c) {
                if (preg_match('/ ([A-Z])$/i', trim($c->nom), $matches)) {
                    $letter = strtoupper($matches[1]);
                    if ($letter >= $maxChar) {
                        $maxChar = $letter;
                    }
                }
            }
            $nextLetter = chr(ord($maxChar) + 1);
            return $upperBase . ' ' . $nextLetter;
        } else {
            $maxNum = 1;
            foreach ($existingClasses as $c) {
                if (preg_match('/ (\d+)$/', trim($c->nom), $matches)) {
                    $num = (int) $matches[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
            $nextNum = $maxNum + 1;
            return $upperBase . ' ' . $nextNum;
        }
    }

    /**
     * Assigner automatiquement les matières par défaut à une classe nouvellement créée.
     */
    private function assignDefaultSubjects(Classe $classe, int $levelOrder, string $section, ?string $serie, ?string $lv2)
    {
        // Déterminer la clé de section dans la config (francophone, anglophone, bilingue)
        $configSection = in_array($section, ['bilingue', 'anglophone']) ? $section : 'francophone';
        $defaults = config("subjects_defaults.{$configSection}");

        if (!$defaults || !isset($defaults[$levelOrder])) {
            return; // Pas de défauts pour ce niveau/section
        }

        $levelDefaults = $defaults[$levelOrder];

        // Déterminer quelle variante utiliser
        if ($serie && isset($levelDefaults[$serie])) {
            // Niveau avec séries (5, 6, 7) : utiliser la série spécifique
            $subjects = $levelDefaults[$serie];
        } elseif (isset($levelDefaults['default'])) {
            // Niveau sans séries : utiliser les défauts
            $subjects = $levelDefaults['default'];
        } else {
            return;
        }

        $schoolId = $classe->school_id;

        foreach ($subjects as $subjectData) {
            $subjectName = $subjectData['nom'];
            $coefficient = $subjectData['coef'];

            // Remplacer le placeholder LV2 par le vrai nom de langue
            if ($subjectName === 'LV2') {
                if ($lv2) {
                    $subjectName = $lv2; // Ex: "Espagnol", "Allemand"
                } else {
                    continue; // Pas de LV2 sélectionnée, on skip
                }
            }

            // Chercher ou créer la matière pour cette école
            $matiere = Matiere::firstOrCreate(
                ['nom' => $subjectName, 'school_id' => $schoolId],
                ['coef' => $coefficient, 'attribut' => 0, 'categori' => 0]
            );

            // Créer l'entrée dans la table pivot matiere_classe
            $classe->matieres()->syncWithoutDetaching([
                $matiere->id => ['coefficient' => $coefficient]
            ]);
        }
    }

    public function store(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);

        $request->validate([
            'nom' => 'required|string|max:255',
            'section' => 'nullable|string|in:francophone,anglophone,bilingue',
            'level_id' => [
                'required',
                Rule::exists('levels', 'id')->where(function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId);
                }),
            ],
            'filiere_id' => 'nullable|exists:filieres,id',
            'code' => 'nullable|string|max:50',
            'serie' => 'nullable|string|in:A4,C,D',
            'lv2' => 'nullable|string|max:100',
            'principal_teacher_id' => 'nullable|exists:users,id',
            'annee_academique' => 'nullable|string|max:20',
        ]);

        $level = Level::findOrFail($request->level_id);
        $filiere = $request->filiere_id ? Filiere::find($request->filiere_id) : null;
        $section = $request->input('section', 'francophone');

        // Validation: Un censeur DOIT être assigné au niveau
        if (!$level->censeur_id) {
            return back()->with('error', "Impossible de créer une classe pour ce niveau car aucun censeur n'y est encore assigné.");
        }

        // Auto-incrémentation du nom de la classe (ex: SIXIEME 1, FORM 1 A)
        $finalNom = $this->generateAutoIncrementedClassName($schoolId, $level->id, $request->nom, $section);

        return DB::transaction(function () use ($request, $schoolId, $level, $section, $finalNom) {
            // Hériter automatiquement des autorisations de saisie de notes déjà actives dans l'établissement
            $activeAuths = [];
            for ($s = 1; $s <= 6; $s++) {
                $isOpen = Classe::where('school_id', $schoolId)->where("seq{$s}_auth", true)->exists();
                $activeAuths["seq{$s}_auth"] = $isOpen;
            }

            // Si aucune classe n'a de séquence ouverte, vérifier s'il existe une période de saisie active (GradingDeadline)
            if (!in_array(true, $activeAuths, true)) {
                $today = now()->toDateString();
                $activeDeadline = GradingDeadline::where('school_id', $schoolId)
                    ->where('start_date', '<=', $today)
                    ->where('end_date', '>=', $today)
                    ->first();
                if ($activeDeadline && $activeDeadline->sequence >= 1 && $activeDeadline->sequence <= 6) {
                    $activeAuths["seq{$activeDeadline->sequence}_auth"] = true;
                }
            }

            $classeData = array_merge([
                'nom' => $finalNom,
                'section' => $section,
                'level_id' => $request->level_id,
                'censeur_id' => $level->censeur_id,
                'filiere_id' => $request->filiere_id,
                'school_id' => $schoolId,
                'code' => $request->code,
                'principal_teacher_id' => $request->principal_teacher_id,
                'annee_academique' => $request->annee_academique ?? (date('Y') . '-' . (date('Y') + 1)),
            ], $activeAuths);

            $classe = Classe::create($classeData);

            // Mapper le code LV2 vers un nom lisible
            $lv2Map = [
                'ESPAGNOLE' => 'Espagnol',
                'ALLEMANDE' => 'Allemand',
                'ITALIENNE' => 'Italien',
                'CHINOISE' => 'Chinois',
                'ARABE' => 'Arabe',
            ];
            $lv2Name = isset($lv2Map[$request->lv2]) ? $lv2Map[$request->lv2] : $request->lv2;

            // Assigner les matières par défaut si demandé par l'utilisateur
            if ($request->boolean('auto_subjects', true)) {
                $this->assignDefaultSubjects($classe, $level->order, $section, $request->serie, $lv2Name);
                return redirect()->back()->with('success', "Classe {$finalNom} créée avec succès. Les matières par défaut ont été assignées et les autorisations de saisie synchronisées.");
            }

            return redirect()->back()->with('success', "Classe {$finalNom} créée avec succès (salle vierge).");
        });
    }

    public function toggleSequenceAuth(Request $request, Classe $classe)
    {
        $user = $request->user();
        if (!in_array($user->role, ['proviseur', 'vice_principal', 'super_admin']) && ($user->role !== 'censeur' || $classe->level?->censeur_id !== $user->id)) {
            return back()->with('error', "Vous n'êtes pas autorisé à modifier les autorisations de cette classe.");
        }

        $request->validate([
            'sequence' => 'required|integer|min:1|max:6',
        ]);

        $targetSeq = (int) $request->sequence;
        $targetField = "seq{$targetSeq}_auth";
        $currentlyOpen = (bool) $classe->$targetField;

        // Règle stricte : 1 seule séquence débloquée à la fois
        // Si elle est déjà ouverte, on la ferme (tout devient verrouillé)
        if ($currentlyOpen) {
            $classe->update([$targetField => false]);
            return back()->with('success', "Séquence {$targetSeq} verrouillée pour la classe {$classe->nom}.");
        }

        // Sinon, on ouvre UNIQUEMENT la séquence choisie et on ferme STRICTEMENT toutes les autres
        $updates = [];
        for ($s = 1; $s <= 6; $s++) {
            $updates["seq{$s}_auth"] = ($s === $targetSeq);
        }

        $classe->update($updates);

        return back()->with('success', "Séquence {$targetSeq} ouverte exclusivement pour la classe {$classe->nom} (les autres séquences sont verrouillées).");
    }

    /**
     * Déverrouillage exclusif d'une séquence pour TOUTES les classes de l'école (Proviseur uniquement)
     */
    public function toggleAllClassesSequence(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['proviseur', 'vice_principal', 'super_admin'])) {
            return back()->with('error', "Action réservée à la Direction (Proviseur / Vice-Principal).");
        }

        $request->validate([
            'sequence' => 'required|integer|min:1|max:6',
        ]);

        $schoolId = $this->getActiveSchoolId($request);
        $targetSeq = (int) $request->sequence;

        // Vérifier si la séquence est déjà ouverte sur la première classe pour déterminer l'action
        $firstClass = Classe::where('school_id', $schoolId)->first();
        $isAlreadyOpen = $firstClass ? (bool) $firstClass->{"seq{$targetSeq}_auth"} : false;

        $updates = [];
        for ($s = 1; $s <= 6; $s++) {
            // Si déjà ouverte, on verrouille tout. Sinon, seule la séquence cible est ouverte
            $updates["seq{$s}_auth"] = $isAlreadyOpen ? false : ($s === $targetSeq);
        }

        Classe::where('school_id', $schoolId)->update($updates);

        $msg = $isAlreadyOpen 
            ? "Toutes les séquences ont été verrouillées pour l'ensemble des classes de l'établissement."
            : "Séquence {$targetSeq} ouverte exclusivement pour l'ensemble de l'établissement (Séquences 1 à 6 mutuellement exclusives).";

        return back()->with('success', $msg);
    }


    public function destroy(Classe $classe)
    {
        try {
            DB::transaction(function () use ($classe) {
                $classeId = $classe->id;

                // 1. Supprimer les notes associées
                Note::where('classe_id', $classeId)->delete();

                // 2. Supprimer les enregistrements trimestriels
                DB::table('trimestre')->where('classe_id', $classeId)->delete();

                // 3. Supprimer les emplois du temps
                DB::table('timetables')->where('classe_id', $classeId)->delete();

                // 4. Supprimer les demandes de prolongation
                DB::table('grade_extension_requests')->where('classe_id', $classeId)->delete();

                // 5. Supprimer les affectations des professeurs
                TeacherAssignment::where('classe_id', $classeId)->delete();

                // 6. Supprimer de la table pivot enseignant_classes si existante
                if (\Illuminate\Support\Facades\Schema::hasTable('enseignant_classes')) {
                    DB::table('enseignant_classes')->where('classe_id', $classeId)->delete();
                }

                // 7. Détacher toutes les matières liées
                $classe->matieres()->detach();

                // 8. Supprimer en cascade les élèves de cette classe avec leur discipline et notes
                $eleves = Eleve::where('classe_id', $classeId)->get();
                foreach ($eleves as $eleve) {
                    DisciplineRecord::where('eleve_id', $eleve->id)->delete();
                    Note::where('eleve_id', $eleve->id)->delete();
                    DB::table('trimestre')->where('eleve_id', $eleve->id)->delete();
                    $eleve->delete();
                }

                // 9. Supprimer la classe elle-même
                $classe->delete();
            });

            return redirect()->back()->with('success', "Classe {$classe->nom} et toutes ses données associées ont été supprimées avec succès.");
        } catch (\Throwable $e) {
            Log::error("Erreur suppression classe {$classe->id}: " . $e->getMessage());
            return redirect()->back()->with('error', "Impossible de supprimer la classe : " . $e->getMessage());
        }
    }

    public function update(Request $request, Classe $classe)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'principal_teacher_id' => 'nullable|exists:users,id',
            'annee_academique' => 'nullable|string|max:20',
        ]);

        $classe->update($request->only('nom', 'code', 'principal_teacher_id', 'annee_academique'));
        return redirect()->back()->with('success', 'Classe mise à jour avec succès.');
    }
}