<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Level;
use App\Models\User;
use App\Models\School;
use App\Services\DocumentExcelExporter;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExportController extends Controller
{
    /**
     * Détermine le school_id actif selon le rôle
     */
    private function getSchoolId(): int
    {
        $user = Auth::user();
        if ($user->role === 'super_admin' && session('active_school_id')) {
            return session('active_school_id');
        }
        return $user->school_id;
    }

    /**
     * Centre de téléchargement & exports (UI Inertia)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();

        $classesQuery = Classe::where('school_id', $schoolId)->withCount('eleves');
        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $classesQuery->whereIn('level_id', $managedLevelIds);
        }
        $classes = $classesQuery->orderBy('nom')->get();

        return \Inertia\Inertia::render('Proviseur/Exports/Index', [
            'classes' => $classes,
            'userRole' => $user->role,
        ]);
    }

    /**
     * Export liste des élèves d'une classe en HTML imprimable / PDF
     * Accessible : proviseur (tout), censeur (son niveau uniquement)
     */
    public function studentList(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();
        $school = School::find($schoolId);

        $classeId = $request->query('classe_id');
        $filtre = $request->query('filtre', 'tous'); // tous | redoublants | nouveaux

        // Vérification accès censeur : seulement son niveau
        $query = Classe::where('school_id', $schoolId)->with(['eleves', 'level']);

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $query->whereIn('level_id', $managedLevelIds);
        }

        if ($classeId) {
            $query->where('id', $classeId);
        }

        $classes = $query->get();

        // Filtrer les élèves selon le filtre demandé
        $classes->each(function ($classe) use ($filtre) {
            if ($filtre === 'redoublants') {
                $classe->eleves = $classe->eleves->where('redoublant', true)->values();
            } elseif ($filtre === 'nouveaux') {
                $classe->eleves = $classe->eleves->where('redoublant', false)->values();
            }
        });

        if ($request->query('format') === 'excel' || $request->routeIs('exports.students.excel')) {
            $sheets = DocumentExcelExporter::buildStudentListSheets($classes, $school, $filtre);
            return app(ExcelExportService::class)->download('liste_eleves_' . date('Y-m-d') . '.xlsx', $sheets);
        }

        // Générer HTML → retourner en vue imprimable
        return view('exports.student-list', [
            'classes' => $classes,
            'school'  => $school,
            'filtre'  => $filtre,
            'user'    => $user,
        ]);
    }

    /**
     * Export liste du personnel
     * Proviseur : tout le personnel | Censeur : ses enseignants uniquement
     */
    public function staffList(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();
        $school = School::find($schoolId);

        $query = User::where('school_id', $schoolId)
                     ->whereNotIn('role', ['super_admin', 'proviseur', 'eleve'])
                     ->with('teacherAssignments.subject', 'teacherAssignments.classe');

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            // Censeur ne voit que les enseignants affectés à des classes de son niveau
            $query->where('role', 'enseignant')
                  ->whereHas('teacherAssignments.classe', function ($q) use ($managedLevelIds) {
                      $q->whereIn('level_id', $managedLevelIds);
                  });
        }

        $staff = $query->orderBy('role')->orderBy('name')->get();

        if ($request->query('format') === 'excel' || $request->routeIs('exports.staff.excel')) {
            $sheets = DocumentExcelExporter::buildStaffListSheets($staff, $school);
            return app(ExcelExportService::class)->download('liste_personnel_' . date('Y-m-d') . '.xlsx', $sheets);
        }

        return view('exports.staff-list', [
            'staff'  => $staff,
            'school' => $school,
            'user'   => $user,
        ]);
    }

    /**
     * Export / Planche de cartes d'identité scolaires (Badges élèves)
     * Accessible : proviseur (toute l'école), censeur (ses niveaux uniquement)
     */
    public function idCards(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();
        $school = School::find($schoolId);

        $classeId = $request->query('classe_id');
        $studentId = $request->query('student_id');

        $query = \App\Models\Eleve::whereHas('classe', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->with('classe.level');

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $query->whereHas('classe', function ($q) use ($managedLevelIds) {
                $q->whereIn('level_id', $managedLevelIds);
            });
        }

        if ($studentId) {
            $query->where('id', $studentId);
        } elseif ($classeId) {
            $query->where('classe_id', $classeId);
        }

        $students = $query->orderBy('classe_id')->orderBy('nom')->get();

        $viewData = [
            'students' => $students,
            'school'   => $school,
            'user'     => $user,
            'classeId' => $classeId,
        ];

        if ($request->query('format') === 'pdf' && app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('exports.id-cards', $viewData);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->download('cartes_scolaires_' . date('Y-m-d') . '.pdf');
        }

        return view('exports.id-cards', $viewData);
    }

    /**
     * Export CSV/Excel liste des élèves (Secrétariat)
     * Colonnes : N°, Matricule, Nom, Prénom, Sexe, Date de Naissance, Lieu de Naissance, Classe, Statut
     */
    public function studentListCsv(Request $request)
    {
        $user     = Auth::user();
        $schoolId = $this->getSchoolId();
        $classeId = $request->query('classe_id');
        $filtre   = $request->query('filtre', 'tous');

        $query = \App\Models\Eleve::whereHas('classe', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->with('classe');

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $query->whereHas('classe', function ($q) use ($managedLevelIds) {
                $q->whereIn('level_id', $managedLevelIds);
            });
        }

        if ($classeId) {
            $query->where('classe_id', $classeId);
        }

        if ($filtre === 'redoublants') {
            $query->where('redoublant', true);
        } elseif ($filtre === 'nouveaux') {
            $query->where('redoublant', false);
        }

        $eleves   = $query->orderBy('classe_id')->orderBy('nom')->get();
        $filename = 'eleves_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($eleves) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 pour compatibilité Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['N°', 'Matricule', 'Nom', 'Prénom', 'Sexe', 'Date de Naissance', 'Lieu de Naissance', 'Classe', 'Statut'], ';');
            foreach ($eleves as $i => $eleve) {
                fputcsv($handle, [
                    $i + 1,
                    $eleve->MATRICULE ?? '',
                    strtoupper($eleve->nom ?? ''),
                    $eleve->prenom ?? '',
                    $eleve->sexe ?? '',
                    $eleve->date_naissance ? \Carbon\Carbon::parse($eleve->date_naissance)->format('d/m/Y') : '',
                    $eleve->lieu_naissance ?? '',
                    $eleve->classe ? $eleve->classe->nom : '',
                    $eleve->redoublant ? 'Redoublant' : 'Nouveau',
                ], ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Génération du Procès-Verbal (PV) de Délibération officiel d'une classe
     * Supporte n'importe quelle séquence (1 à 6) ou trimestre (1 à 3)
     */
    public function pvDeliberation(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->getSchoolId();

        $classeId = $request->query('classe_id');
        if (!$classeId) {
            abort(400, "Veuillez spécifier une classe pour le Procès-Verbal.");
        }

        $classe = Classe::with(['school', 'professeurPrincipal', 'level'])->findOrFail($classeId);

        // Isolement et permissions
        if ($classe->school_id !== $schoolId && $user->role !== 'super_admin') {
            abort(403, "Accès refusé à cet établissement.");
        }
        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            if (!$managedLevelIds->contains($classe->level_id)) {
                abort(403, "Vous n'êtes pas autorisé à délibérer pour cette classe.");
            }
        }

        $type = $request->query('type', 'sequence');
        $isTrimestre = ($type === 'trimestre');
        $periode = (int) ($request->query('periode', $request->query('seq', 1)));

        if ($isTrimestre) {
            $trimestre = max(1, min(3, $periode));
            $seq1 = ($trimestre * 2) - 1;
            $seq2 = $trimestre * 2;
            $titrePeriode = "TRIMESTRE " . $trimestre . " (Séquences {$seq1} & {$seq2})";
        } else {
            $sequence = max(1, min(6, $periode));
            $titrePeriode = "SÉQUENCE " . $sequence;
        }

        // Matières de la classe avec coefficients
        $matieres = $classe->matieres()->orderBy('groupe')->orderBy('nom')->get();

        // Élèves de la classe
        $eleves = \App\Models\Eleve::where('classe_id', $classeId)->orderBy('nom')->get();

        // Enseignants attribués par matière
        $teacherAssignments = \App\Models\TeacherAssignment::where('classe_id', $classeId)
            ->with('teacher')
            ->get()
            ->keyBy('subject_id');

        $matieresFormatees = $matieres->map(function ($m) use ($teacherAssignments) {
            $coef = $m->pivot->coefficient ?? $m->coef ?? 1;
            $t = $teacherAssignments->get($m->id)?->teacher;
            return [
                'id'         => $m->id,
                'nom'        => $m->nom,
                'code'       => $m->code ?? mb_substr($m->nom, 0, 5),
                'coef'       => $coef,
                'enseignant' => $t ? $t->name : '—',
            ];
        });

        $totalCoeffClass = $matieresFormatees->sum('coef');

        // Calcul des résultats de chaque élève
        $tableauDeliberation = [];

        foreach ($eleves as $eleve) {
            $notesEleve = [];
            $totalPoints = 0;
            $totalCoefEleve = 0;

            if ($isTrimestre) {
                $nSq1 = \App\Models\Note::where('eleve_id', $eleve->id)->where('sequence', $seq1)->where('classe_id', $classeId)->get()->keyBy('matiere_id');
                $nSq2 = \App\Models\Note::where('eleve_id', $eleve->id)->where('sequence', $seq2)->where('classe_id', $classeId)->get()->keyBy('matiere_id');

                foreach ($matieresFormatees as $mf) {
                    $mId = $mf['id'];
                    $v1 = isset($nSq1[$mId]) ? floatval($nSq1[$mId]->note) : null;
                    $v2 = isset($nSq2[$mId]) ? floatval($nSq2[$mId]->note) : null;
                    $moyMat = null;
                    if ($v1 !== null && $v2 !== null) $moyMat = round(($v1 + $v2) / 2, 2);
                    elseif ($v1 !== null) $moyMat = $v1;
                    elseif ($v2 !== null) $moyMat = $v2;

                    $c = $mf['coef'];
                    $pt = $moyMat !== null ? round($moyMat * $c, 2) : null;
                    if ($moyMat !== null) {
                        $totalPoints += $pt;
                        $totalCoefEleve += $c;
                    }
                    $notesEleve[$mId] = [
                        'note' => $moyMat,
                        'point' => $pt,
                    ];
                }
            } else {
                $nSeq = \App\Models\Note::where('eleve_id', $eleve->id)->where('sequence', $sequence)->where('classe_id', $classeId)->get()->keyBy('matiere_id');

                foreach ($matieresFormatees as $mf) {
                    $mId = $mf['id'];
                    $val = isset($nSeq[$mId]) && $nSeq[$mId]->note !== null ? floatval($nSeq[$mId]->note) : null;
                    $c = $mf['coef'];
                    $pt = $val !== null ? round($val * $c, 2) : null;
                    if ($val !== null) {
                        $totalPoints += $pt;
                        $totalCoefEleve += $c;
                    }
                    $notesEleve[$mId] = [
                        'note' => $val,
                        'point' => $pt,
                    ];
                }
            }

            $moyenne = $totalCoefEleve > 0 ? round($totalPoints / $totalCoefEleve, 2) : null;

            // Mention & décision du conseil
            $mention = '—';
            $decision = 'Échoué';
            if ($moyenne !== null) {
                if ($moyenne >= 16) { $mention = 'Très Bien'; $decision = 'Tableau d\'Honneur'; }
                elseif ($moyenne >= 14) { $mention = 'Bien'; $decision = 'Tableau d\'Honneur'; }
                elseif ($moyenne >= 12) { $mention = 'Assez Bien'; $decision = 'Tableau d\'Honneur'; }
                elseif ($moyenne >= 10) { $mention = 'Passable'; $decision = 'Admis(e)'; }
                elseif ($moyenne >= 8)  { $mention = 'Insuffisant'; $decision = 'Avertissement'; }
                else { $mention = 'Médiocre'; $decision = 'Blâme'; }
            }

            $tableauDeliberation[] = [
                'eleve'        => $eleve,
                'notes'        => $notesEleve,
                'total_coef'   => $totalCoefEleve,
                'total_points' => $totalPoints,
                'moyenne'      => $moyenne,
                'mention'      => $mention,
                'decision'     => $decision,
            ];
        }

        // Classement par moyenne décroissante
        usort($tableauDeliberation, function ($a, $b) {
            $ma = $a['moyenne'] ?? -1;
            $mb = $b['moyenne'] ?? -1;
            if ($ma == $mb) return 0;
            return ($ma > $mb) ? -1 : 1;
        });

        // Attribution des rangs
        foreach ($tableauDeliberation as $idx => &$row) {
            $row['rang'] = ($row['moyenne'] !== null) ? ($idx + 1) : null;
        }
        unset($row);

        // Statistiques globales de la délibération
        $moyennesNonNulles = array_filter(array_column($tableauDeliberation, 'moyenne'), fn($m) => $m !== null);
        $effectifTotal = count($eleves);
        $effectifClasses = count($moyennesNonNulles);
        $moyenneGeneraleClasse = count($moyennesNonNulles) > 0 ? round(array_sum($moyennesNonNulles) / count($moyennesNonNulles), 2) : 0;
        $plusForteMoyenne = count($moyennesNonNulles) > 0 ? max($moyennesNonNulles) : null;
        $plusFaibleMoyenne = count($moyennesNonNulles) > 0 ? min($moyennesNonNulles) : null;
        $admisCount = count(array_filter($moyennesNonNulles, fn($m) => $m >= 10));
        $tauxReussite = $effectifClasses > 0 ? round(($admisCount / $effectifClasses) * 100, 1) : 0;

        $viewData = [
            'classe'                => $classe,
            'school'                => $classe->school ?? School::find($schoolId),
            'matieres'              => $matieresFormatees,
            'total_coef'            => $totalCoeffClass,
            'lignes'                => $tableauDeliberation,
            'is_trimestre'          => $isTrimestre,
            'titre_periode'         => $titrePeriode,
            'periode_num'           => $periode,
            'stats'                 => [
                'effectif_total'   => $effectifTotal,
                'effectif_classes' => $effectifClasses,
                'moyenne_classe'   => $moyenneGeneraleClasse,
                'forte_moyenne'    => $plusForteMoyenne,
                'faible_moyenne'   => $plusFaibleMoyenne,
                'admis_count'      => $admisCount,
                'echoues_count'    => $effectifClasses - $admisCount,
                'taux_reussite'    => $tauxReussite,
            ],
            'prof_principal'        => $classe->professeurPrincipal,
        ];

        if ($request->query('format') === 'excel') {
            $sheets = DocumentExcelExporter::buildPvDeliberationSheets($viewData);
            $filename = 'PV_' . str_replace([' ', "'"], '_', strtolower($classe->nom)) . '_' . ($isTrimestre ? 'Trim' : 'Seq') . $periode . '.xlsx';
            return app(ExcelExportService::class)->download($filename, $sheets);
        }

        if ($request->query('format') === 'pdf' && app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.pv_deliberation', $viewData);
            $pdf->setPaper('A4', 'landscape');
            $filename = 'PV_' . str_replace([' ', "'"], '_', strtolower($classe->nom)) . '_' . ($isTrimestre ? 'Trim' : 'Seq') . $periode . '.pdf';
            return $pdf->download($filename);
        }

        return view('pdf.pv_deliberation', $viewData);
    }
}
