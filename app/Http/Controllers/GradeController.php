<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Note;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Models\Classe;
use App\Models\TeacherAssignment;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogger;

class GradeController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user()->load('school');

        // Sécurité : Rôles autorisés uniquement
        if (!in_array($user->role, ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'])) {
            abort(403, "Accès refusé : vous n'avez pas l'autorisation d'accéder au module des notes.");
        }

        $schoolId = $user->school_id;

        // Charger les classes de l'école avec leurs matières (relation pivot matiere_classe) et leurs élèves
        if ($user->role === 'enseignant') {
            // Pour un enseignant, récupérer toutes ses affectations
            $assignments = TeacherAssignment::where('user_id', $user->id)
                ->where('school_id', $schoolId)
                ->with(['classe.matieres', 'subject'])
                ->get();

            $teacherClasses = collect();
            $teacherSubjectMap = [];

            foreach ($assignments as $a) {
                if (!$a->subject) continue;

                if ($a->classe_id && $a->classe) {
                    $teacherClasses->push($a->classe);
                    $classeMatiere = $a->classe->matieres ? $a->classe->matieres->firstWhere('id', $a->subject_id) : null;
                    $coef = ($classeMatiere && $classeMatiere->pivot && $classeMatiere->pivot->coefficient)
                        ? (float) $classeMatiere->pivot->coefficient
                        : (float) ($a->subject->coef ?? 1.0);

                    $teacherSubjectMap[$a->classe_id][$a->subject->id] = [
                        'id' => $a->subject->id,
                        'nom' => $a->subject->nom,
                        'coefficient' => $coef,
                    ];
                } elseif (!$a->classe_id) {
                    // Affectation générale à la matière pour toutes les classes de l'école
                    $schoolClasses = Classe::where('school_id', $schoolId)
                        ->whereHas('matieres', fn($q) => $q->where('matieres.id', $a->subject_id))
                        ->with('matieres')
                        ->get();

                    if ($schoolClasses->isEmpty()) {
                        $schoolClasses = Classe::where('school_id', $schoolId)->with('matieres')->get();
                    }

                    foreach ($schoolClasses as $sc) {
                        $teacherClasses->push($sc);
                        $classeMatiere = $sc->matieres ? $sc->matieres->firstWhere('id', $a->subject_id) : null;
                        $coef = ($classeMatiere && $classeMatiere->pivot && $classeMatiere->pivot->coefficient)
                            ? (float) $classeMatiere->pivot->coefficient
                            : (float) ($a->subject->coef ?? 1.0);

                        $teacherSubjectMap[$sc->id][$a->subject->id] = [
                            'id' => $a->subject->id,
                            'nom' => $a->subject->nom,
                            'coefficient' => $coef,
                        ];
                    }
                }
            }

            $classes = $teacherClasses->unique('id')->values();
            // Transformer les associations en tableaux indexés
            foreach ($teacherSubjectMap as $cid => $subs) {
                $teacherSubjectMap[$cid] = array_values($subs);
            }
        } else {
            // Proviseur, Censeur, Super Admin : toutes les classes de leur périmètre
            $classesQuery = Classe::where('school_id', $schoolId)->with(['matieres', 'eleves']);

            if ($user->role === 'censeur') {
                $managedLevelIds = \App\Models\Level::where('censeur_id', $user->id)->pluck('id');
                $classesQuery->whereIn('level_id', $managedLevelIds);
            }

            $classes = $classesQuery->get();
            $teacherSubjectMap = null;
        }

        // Formater les données des classes pour le frontend avec leurs matières spécifiques
        $formattedClasses = $classes->filter()->map(function ($classe) use ($user, $teacherSubjectMap) {
            if (!$classe) return null;

            // Si enseignant, prendre uniquement les matières qui lui sont assignées dans cette classe
            if ($user->role === 'enseignant') {
                $matieres = $teacherSubjectMap[$classe->id] ?? [];
            } else {
                // Sinon prendre toutes les matières rattachées à la classe via matiere_classe
                $matieres = $classe->matieres ? $classe->matieres->map(function ($m) {
                    return [
                        'id' => $m->id,
                        'nom' => $m->nom,
                        'coefficient' => $m->pivot ? (float) $m->pivot->coefficient : 1.0,
                    ];
                }) : collect();
            }

            return [
                'id' => $classe->id,
                'nom' => $classe->nom,
                'section' => $classe->section,
                'seq1_auth' => (bool) $classe->seq1_auth,
                'seq2_auth' => (bool) $classe->seq2_auth,
                'seq3_auth' => (bool) $classe->seq3_auth,
                'seq4_auth' => (bool) $classe->seq4_auth,
                'seq5_auth' => (bool) $classe->seq5_auth,
                'seq6_auth' => (bool) $classe->seq6_auth,
                'matieres' => is_array($matieres) ? array_values($matieres) : $matieres->values(),
                'eleves' => $classe->eleves()->orderBy('nom')->get(['id', 'nom', 'prenom', 'MATRICULE', 'sexe', 'photo_path']),
            ];
        })->filter()->values();

        // Charger les notes déjà saisies (pour pré-remplissage)
        $classIds = $formattedClasses->pluck('id')->filter()->all();
        $existingNotes = count($classIds) > 0
            ? Note::whereIn('classe_id', $classIds)->get(['id', 'eleve_id', 'matiere_id', 'sequence', 'note'])
            : collect();

        $school = $user->school;

        $deadlines = \App\Models\GradingDeadline::where('school_id', $schoolId)->get();

        $extensionsQuery = \App\Models\GradeExtensionRequest::where('school_id', $schoolId);
        if ($user->role === 'enseignant') {
            $extensionsQuery->where('user_id', $user->id);
        }
        $extensions = $extensionsQuery->get();

        return Inertia::render('Grades/Create', [
            'classes' => $formattedClasses,
            'existingNotes' => $existingNotes,
            'isSubmissionOpen' => $school ? (bool) $school->is_grades_submission_open : true,
            'userRole' => $user->role,
            'deadlines' => $deadlines,
            'extensions' => $extensions,
        ]);
    }

    /**
     * Vérificateur centralisé d'ouverture de la saisie des notes
     */
    private function isGradeEntryOpen($school, Classe $classe, int $sequence, $user, int $subjectId): array
    {
        // Super Admin et Proviseur ont un passe-droit permanent
        if (in_array($user->role, ['super_admin', 'proviseur'])) {
            return ['allowed' => true];
        }

        $schoolId = $school ? $school->id : $user->school_id;

        // 1. Fermeture globale de l'établissement par la Direction
        if ($school && !$school->is_grades_submission_open) {
            return [
                'allowed' => false,
                'reason' => "La saisie des notes a été suspendue à l'échelle de l'établissement par la direction.",
                'is_deadline' => false,
            ];
        }

        // 2. Dérogation individuelle approuvée pour cet enseignant
        $hasExtension = \App\Models\GradeExtensionRequest::where('school_id', $schoolId)
            ->where('user_id', $user->id)
            ->where('classe_id', $classe->id)
            ->where('subject_id', $subjectId)
            ->where('sequence', $sequence)
            ->where('status', 'approved')
            ->exists();

        if ($hasExtension) {
            return ['allowed' => true];
        }

        // 3. Délais officiels de la Séquence (GradingDeadline)
        $deadline = \App\Models\GradingDeadline::where('school_id', $schoolId)->where('sequence', $sequence)->first();

        if ($deadline && ($deadline->start_date || $deadline->end_date)) {
            $now = now();
            $isBefore = $deadline->start_date && $now->lt($deadline->start_date->copy()->startOfDay());
            $isAfter  = $deadline->end_date && $now->gt($deadline->end_date->copy()->endOfDay());

            if ($isBefore) {
                $dateStr = $deadline->start_date->format('d/m/Y');
                return [
                    'allowed' => false,
                    'reason' => "La période de saisie pour la Séquence {$sequence} n'est pas encore ouverte (début prévu le {$dateStr}).",
                    'is_deadline' => true,
                ];
            }

            if ($isAfter) {
                $dateStr = $deadline->end_date->format('d/m/Y');
                return [
                    'allowed' => false,
                    'reason' => "Le délai officiel de saisie pour la Séquence {$sequence} est expiré depuis le {$dateStr}. Veuillez soumettre une demande de dérogation au Proviseur.",
                    'is_deadline' => true,
                ];
            }

            // Dans la fenêtre du délai officiel : OUVERT !
            return ['allowed' => true];
        }

        // 4. Si aucun délai n'est configuré pour cette séquence, vérification de l'autorisation par classe
        $authField = "seq{$sequence}_auth";
        $hasClasseAuth = (bool) $classe->$authField;

        // Si aucune séquence n'est explicitement verrouillée/déverrouillée et aucun délai, autoriser la Séquence 1 par défaut
        $hasAnySeqAuth = (bool) ($classe->seq1_auth || $classe->seq2_auth || $classe->seq3_auth || $classe->seq4_auth || $classe->seq5_auth || $classe->seq6_auth);
        $hasAnyDeadlines = \App\Models\GradingDeadline::where('school_id', $schoolId)->whereNotNull('end_date')->exists();

        if (!$hasClasseAuth) {
            if (!$hasAnySeqAuth && !$hasAnyDeadlines && $sequence === 1) {
                return ['allowed' => true];
            }

            return [
                'allowed' => false,
                'reason' => "La saisie des notes pour la Séquence {$sequence} dans la classe {$classe->nom} n'est pas encore ouverte par le Censeur.",
                'is_deadline' => false,
            ];
        }

        return ['allowed' => true];
    }

    public function store(Request $request)
    {
        // Normaliser les scores (virgules en points, chaînes vides en null)
        if ($request->has('notes') && is_array($request->notes)) {
            $cleaned = [];
            foreach ($request->notes as $n) {
                $raw = $n['score'] ?? null;
                if ($raw === '' || $raw === null) {
                    $val = null;
                } else {
                    $str = str_replace(',', '.', trim((string) $raw));
                    $val = is_numeric($str) ? (float) $str : $str;
                }
                $cleaned[] = [
                    'student_id' => $n['student_id'] ?? null,
                    'score' => $val,
                ];
            }
            $request->merge(['notes' => $cleaned]);
        }

        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'sequence' => 'required|integer|min:1|max:6',
            'notes' => 'required|array',
            'notes.*.student_id' => 'required|exists:eleves,id',
            'notes.*.score' => 'nullable|numeric|between:0,20',
        ]);

        $user = $request->user()->load('school');
        if (!in_array($user->role, ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'])) {
            abort(403, "Sécurité : Rôle non autorisé à saisir des notes.");
        }

        $classe = Classe::findOrFail($request->classe_id);
        $sequence = (int) $request->sequence;
        $school = $user->school;
        $schoolId = $school ? $school->id : $user->school_id;

        // Isolation établissement
        if ($user->role !== 'super_admin' && $classe->school_id !== $schoolId) {
            return back()->with('error', "Sécurité : Cette classe n'appartient pas à votre établissement.");
        }

        // Vérification d'affectation pour l'enseignant
        if ($user->role === 'enseignant') {
            $hasAssignment = TeacherAssignment::where('user_id', $user->id)
                ->where('subject_id', $request->matiere_id)
                ->where(function ($q) use ($request) {
                    $q->where('classe_id', $request->classe_id)
                      ->orWhereNull('classe_id');
                })
                ->exists();

            if (!$hasAssignment) {
                return back()->with('error', "Sécurité : Vous n'êtes pas l'enseignant attribué à cette matière dans cette classe.");
            }
        }

        // Vérification des autorisations et délais
        $statusCheck = $this->isGradeEntryOpen($school, $classe, $sequence, $user, (int) $request->matiere_id);
        if (!$statusCheck['allowed']) {
            return back()->with('error', $statusCheck['reason']);
        }

        // Vérification que tous les élèves appartiennent bien à cette classe
        $validStudentIds = Eleve::where('school_id', $schoolId)->where('classe_id', $classe->id)->pluck('id')->toArray();
        foreach ($request->notes as $n) {
            if (!in_array((int) $n['student_id'], $validStudentIds)) {
                return back()->with('error', "Sécurité : Tentative d'enregistrement de note pour un élève non inscrit dans cette classe.");
            }
        }

        $tri = (int) ceil($sequence / 2);

        return DB::transaction(function () use ($request, $tri, $sequence, $user, $school, $classe, $schoolId) {
            $savedCount = 0;
            foreach ($request->notes as $noteData) {
                // Accepter uniquement les notes valides renseignées
                if (isset($noteData['score']) && $noteData['score'] !== '' && $noteData['score'] !== null) {
                    Note::updateOrCreate(
                        [
                            'eleve_id' => $noteData['student_id'],
                            'matiere_id' => $request->matiere_id,
                            'sequence' => $sequence,
                        ],
                        [
                            'note' => (float) $noteData['score'],
                            'classe_id' => $request->classe_id,
                            'tri' => $tri,
                            'date' => now()->toDateString(),
                            'enseignant_id' => $user->id,
                        ]
                    );

                    $this->updateStudentRankings($noteData['student_id'], $tri);
                    $savedCount++;
                }
            }

            if ($user && $user->role === 'enseignant' && $school) {
                try {
                    app(\App\Services\MocasNotificationService::class)
                        ->checkMissingGradesForTeacher($user, $school, (int) $sequence);
                } catch (\Throwable $e) {}
            }

            if ($savedCount > 0) {
                $matiereObj = Matiere::find($request->matiere_id);
                AuditLogger::log(
                    action: 'notes_enregistrees',
                    category: 'notes',
                    description: "Enregistrement de {$savedCount} note(s) pour la classe {$classe->nom} en {$matiereObj?->nom} (Séquence {$sequence})",
                    targetLabel: "{$classe->nom} - {$matiereObj?->nom} (Seq {$sequence})",
                    targetType: 'Classe',
                    targetId: $classe->id,
                    newValues: [
                        'classe'    => $classe->nom,
                        'matiere'   => $matiereObj?->nom,
                        'sequence'  => $sequence,
                        'nb_notes'  => $savedCount,
                    ],
                    schoolId: $schoolId
                );
            }

            return redirect()->back()->with('success', "Succès : {$savedCount} note(s) enregistrée(s) avec succès pour la Séquence {$sequence} !");
        });
    }

    /**
     * Sauvegarde automatique d'une note unique en arrière-plan (AJAX / instantané)
     */
    public function storeSingle(Request $request)
    {
        // Normaliser le score avant validation
        if ($request->has('score')) {
            $raw = $request->input('score');
            if ($raw === '' || $raw === null) {
                $request->merge(['score' => null]);
            } else {
                $str = str_replace(',', '.', trim((string) $raw));
                $request->merge(['score' => is_numeric($str) ? (float) $str : $str]);
            }
        }

        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'sequence' => 'required|integer|min:1|max:6',
            'student_id' => 'required|exists:eleves,id',
            'score' => 'nullable|numeric|between:0,20',
        ]);

        $user = $request->user()->load('school');
        if (!in_array($user->role, ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'])) {
            return response()->json(['error' => "Sécurité : Rôle non autorisé."], 403);
        }

        $classe = Classe::findOrFail($validated['classe_id']);
        $sequence = (int) $validated['sequence'];
        $school = $user->school;
        $schoolId = $school ? $school->id : $user->school_id;

        // Isolation établissement
        if ($user->role !== 'super_admin' && $classe->school_id !== $schoolId) {
            return response()->json(['error' => "Sécurité : Classe non autorisée."], 403);
        }

        $student = Eleve::where('id', $validated['student_id'])
            ->where('school_id', $schoolId)
            ->where('classe_id', $classe->id)
            ->first();
        if (!$student) {
            return response()->json(['error' => "Sécurité : Cet élève n'appartient pas à cette classe."], 403);
        }

        // Vérification d'affectation pour l'enseignant
        if ($user->role === 'enseignant') {
            $hasAssignment = TeacherAssignment::where('user_id', $user->id)
                ->where('subject_id', $validated['matiere_id'])
                ->where(function ($q) use ($validated) {
                    $q->where('classe_id', $validated['classe_id'])
                      ->orWhereNull('classe_id');
                })
                ->exists();

            if (!$hasAssignment) {
                return response()->json(['error' => "Sécurité : Vous n'êtes pas l'enseignant attribué à cette matière."], 403);
            }
        }

        // Vérification des autorisations et délais
        $statusCheck = $this->isGradeEntryOpen($school, $classe, $sequence, $user, (int) $validated['matiere_id']);
        if (!$statusCheck['allowed']) {
            return response()->json(['error' => $statusCheck['reason']], 403);
        }

        $tri = (int) ceil($sequence / 2);

        if ($validated['score'] === null || $validated['score'] === '') {
            Note::where('eleve_id', $validated['student_id'])
                ->where('matiere_id', $validated['matiere_id'])
                ->where('sequence', $sequence)
                ->delete();
            $this->updateStudentRankings($validated['student_id'], $tri);
            return response()->json(['status' => 'deleted', 'student_id' => $validated['student_id']]);
        }

        Note::updateOrCreate(
            [
                'eleve_id' => $validated['student_id'],
                'matiere_id' => $validated['matiere_id'],
                'sequence' => $sequence,
            ],
            [
                'note' => (float) $validated['score'],
                'classe_id' => $validated['classe_id'],
                'tri' => $tri,
                'date' => now()->toDateString(),
                'enseignant_id' => $user->id,
            ]
        );

        $this->updateStudentRankings($validated['student_id'], $tri);

        if ($user && $user->role === 'enseignant' && $school) {
            try {
                app(\App\Services\MocasNotificationService::class)
                    ->checkMissingGradesForTeacher($user, $school, (int) $sequence);
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'status' => 'saved',
            'student_id' => $validated['student_id'],
            'score' => (float) $validated['score'],
        ]);
    }

    protected function updateStudentRankings($student_id, $tri)
    {
        $student = Eleve::find($student_id);
        if (!$student) return;

        // Récupérer les moyennes pondérées par coefficients
        $notes = Note::where('eleve_id', $student_id)
            ->where('tri', $tri)
            ->get();

        $totalPoints = 0;
        $totalCoefs = 0;

        foreach ($notes as $note) {
            $pivot = DB::table('matiere_classe')
                ->where('matiere_id', $note->matiere_id)
                ->where('classe_id', $note->classe_id)
                ->first();

            $coef = $pivot ? (float) $pivot->coefficient : 1.0;
            $totalPoints += ($note->note * $coef);
            $totalCoefs += $coef;
        }

        $average = $totalCoefs > 0 ? $totalPoints / $totalCoefs : 0;

        $moyField = "moy{$tri}";
        $student->{$moyField} = round($average, 2);
        $student->save();

        // Mettre à jour les rangs de la classe entière pour ce trimestre
        $students = Eleve::where('classe_id', $student->classe_id)
            ->orderByDesc($moyField)
            ->get();

        $rankField = "rang{$tri}";
        foreach ($students as $index => $s) {
            $s->{$rankField} = $index + 1;
            $s->save();
        }
    }
}
