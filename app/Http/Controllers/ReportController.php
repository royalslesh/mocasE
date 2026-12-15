<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Note;
use App\Models\School;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\DocumentExcelExporter;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * Détermine si une matière appartient au Premier groupe ou au Deuxième groupe
     * selon les normes pédagogiques officielles du Cameroun.
     */
    public function determineSubjectGroup($matiere): int
    {
        $nomLower = strtolower($matiere->nom ?? '');
        $attrLower = strtolower($matiere->attribut ?? '');
        $grpLower = strtolower($matiere->groupe ?? '');

        if ($matiere->groupe) {
            if (str_contains($grpLower, '1') || str_contains($grpLower, 'premier') || str_contains($grpLower, 'fondam') || str_contains($grpLower, 'scient')) {
                return 1;
            }
            if (str_contains($grpLower, '2') || str_contains($grpLower, 'deuxieme') || str_contains($grpLower, 'deuxième') || str_contains($grpLower, 'transvers') || str_contains($grpLower, 'litt')) {
                return 2;
            }
        }

        // Standard national camerounais (APC)
        if (
            str_contains($nomLower, 'math') ||
            str_contains($nomLower, 'scien') ||
            str_contains($nomLower, 'physiq') ||
            str_contains($nomLower, 'chim') ||
            str_contains($nomLower, 'svt') ||
            str_contains($nomLower, 'biolog') ||
            str_contains($nomLower, 'francais') ||
            str_contains($nomLower, 'français') ||
            str_contains($nomLower, 'expression ecrite') ||
            str_contains($nomLower, 'expression écrite') ||
            str_contains($nomLower, 'etude de texte') ||
            str_contains($nomLower, 'étude de texte') ||
            str_contains($nomLower, 'anglais') ||
            str_contains($nomLower, 'english') ||
            str_contains($nomLower, 'litterature') ||
            str_contains($nomLower, 'littérature') ||
            str_contains($attrLower, 'fondam')
        ) {
            return 1;
        }

        return 2;
    }

    /**
     * Appréciation officielle APC (Approche Par Compétences)
     * 18-20: Expert | 15-17: Acquis | 11-14: En cours d'acquisition | 0-10: Non Acquis
     */
    public function getApcAppreciation(?float $note): string
    {
        if ($note === null) return '—';
        if ($note >= 18) return 'Expert';
        if ($note >= 15) return 'Acquis';
        if ($note >= 11) return 'En cours d\'acquisition';
        return 'Non Acquis';
    }

    /**
     * Mention globale de l'élève
     */
    public function getGeneralMention(?float $moyenne): string
    {
        if ($moyenne === null) return '—';
        if ($moyenne >= 16) return 'Très Bien';
        if ($moyenne >= 14) return 'Bien';
        if ($moyenne >= 12) return 'Assez Bien';
        if ($moyenne >= 10) return 'Passable';
        if ($moyenne >= 8) return 'Insuffisant';
        return 'Médiocre';
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Données séquentielles : notes + stats + profs + groupes
    // ─────────────────────────────────────────────────────────────────────────
    public function buildReportData(Eleve $student, int $sequence): array
    {
        $classeId = $student->classe_id;
        $schoolId = $student->school_id;

        // Notes de l'élève pour cette séquence
        $notesEleve = Note::with('matiere')
            ->where('eleve_id', $student->id)
            ->where('sequence', $sequence)
            ->where('classe_id', $classeId)
            ->get();

        // Matières de la classe avec ordre personnalisé et groupe
        $classe = Classe::with(['professeurPrincipal', 'school', 'level'])->find($classeId);
        $matieres = $classe ? $classe->matieres()
            ->orderBy('matiere_classe.ordre', 'asc')
            ->orderBy('matieres.nom', 'asc')
            ->get() : collect();

        // Groupes personnalisés configurés pour la classe par le Proviseur/Censeur
        $customGroups = \App\Models\SubjectGroup::where('classe_id', $classeId)
            ->orderBy('ordre', 'asc')
            ->get()
            ->keyBy('id');

        // Enseignants attribués par matière
        $teacherAssignments = TeacherAssignment::where('classe_id', $classeId)
            ->with('teacher')
            ->get()
            ->keyBy('subject_id');

        // Construction du tableau des notes avec coefficient et groupe dynamique
        $notesFormatees = $matieres->map(function ($matiere) use ($notesEleve, $teacherAssignments, $customGroups) {
            $note = $notesEleve->firstWhere('matiere_id', $matiere->id);
            $coef = $matiere->pivot->coefficient ?? $matiere->coef ?? 1;
            $noteVal = $note ? floatval($note->note) : null;
            $noteCoef = $noteVal !== null ? round($noteVal * $coef, 2) : null;

            // Déterminer le groupe : personnalisé si existant, sinon heuristique de repli
            $pivotGroupId = $matiere->pivot->subject_group_id ?? null;
            if ($customGroups->isNotEmpty() && $pivotGroupId && $customGroups->has($pivotGroupId)) {
                $grpObj = $customGroups->get($pivotGroupId);
                $groupeId = $grpObj->id;
                $groupeNom = $grpObj->nom;
                $groupeOrdre = $grpObj->ordre;
            } elseif ($customGroups->isNotEmpty()) {
                // Matière sans groupe dans une classe ayant des groupes configurés
                $groupeId = 999;
                $groupeNom = 'Autres matières';
                $groupeOrdre = 999;
            } else {
                $gNum = $this->determineSubjectGroup($matiere);
                $groupeId = $gNum;
                $groupeNom = $gNum === 1 ? 'Premier groupe' : 'Deuxième groupe';
                $groupeOrdre = $gNum;
            }

            $teacher = $teacherAssignments->get($matiere->id)?->teacher;

            return [
                'matiere_id'     => $matiere->id,
                'nom'            => $matiere->nom,
                'attribut'       => $matiere->attribut ?? '',
                'coef'           => $coef,
                'note'           => $noteVal,
                'note_coef'      => $noteCoef,
                'appreciation'   => $this->getApcAppreciation($noteVal),
                'critique'       => $noteVal !== null && $noteVal < 10,
                'groupe_id'      => $groupeId,
                'groupe'         => $groupeNom,
                'groupe_ordre'   => $groupeOrdre,
                'ordre'          => $matiere->pivot->ordre ?? 0,
                'enseignant_nom' => $teacher ? $teacher->name : '—',
                'categori'       => $matiere->categori ?? 'Général',
            ];
        });

        // Moyenne pondérée de l'élève
        $totalCoef = $notesFormatees->whereNotNull('note')->sum('coef');
        $totalNoteCoef = $notesFormatees->whereNotNull('note_coef')->sum('note_coef');
        $moyenneEleve = $totalCoef > 0 ? round($totalNoteCoef / $totalCoef, 2) : null;

        // Groupes structurés avec sous-totaux, ordonnés par l'ordre défini
        $groupes = [];
        $notesParGroupe = $notesFormatees->groupBy('groupe_id')->sortBy(function ($mats) {
            return $mats->first()['groupe_ordre'] ?? 999;
        });

        foreach ($notesParGroupe as $gId => $mats) {
            $gCoef = $mats->whereNotNull('note')->sum('coef');
            $gPoints = $mats->whereNotNull('note_coef')->sum('note_coef');
            $gMoy = $gCoef > 0 ? round($gPoints / $gCoef, 2) : null;
            $firstMat = $mats->first();
            $groupes[$gId] = [
                'id'              => $gId,
                'nom'             => $firstMat['groupe'] ?? 'Groupe',
                'matieres'        => $mats->sortBy('ordre')->values(),
                'total_coef'      => $gCoef,
                'total_note_coef' => $gPoints,
                'moyenne'         => $gMoy,
            ];
        }

        // Stats de la classe pour la séquence
        $classmates = Eleve::where('classe_id', $classeId)->where('school_id', $schoolId)->get();
        $moyennesClasse = [];

        foreach ($classmates as $cm) {
            $cmNotes = Note::where('eleve_id', $cm->id)
                ->where('sequence', $sequence)
                ->where('classe_id', $classeId)
                ->get();

            $cmTotalCoef = 0;
            $cmTotalNote = 0;
            foreach ($matieres as $m) {
                $n = $cmNotes->firstWhere('matiere_id', $m->id);
                $coef = $m->pivot->coefficient ?? $m->coef ?? 1;
                if ($n && $n->note !== null) {
                    $cmTotalCoef += $coef;
                    $cmTotalNote += floatval($n->note) * $coef;
                }
            }
            if ($cmTotalCoef > 0) {
                $moyennesClasse[$cm->id] = round($cmTotalNote / $cmTotalCoef, 2);
            }
        }

        arsort($moyennesClasse);
        $rang = array_search($student->id, array_keys($moyennesClasse));
        $rang = $rang !== false ? $rang + 1 : null;

        $moyenneValues  = array_values($moyennesClasse);
        $moyennePremier = count($moyenneValues) > 0 ? $moyenneValues[0] : null;
        $moyenneDernier = count($moyenneValues) > 0 ? end($moyenneValues) : null;
        $moyenneClasse  = count($moyenneValues) > 0 ? round(array_sum($moyenneValues) / count($moyenneValues), 2) : null;
        $effectifTotal  = count($classmates);
        $nbReussi       = count(array_filter($moyenneValues, fn($m) => $m >= 10));
        $tauxReussite   = $effectifTotal > 0 ? round($nbReussi / $effectifTotal * 100, 1) : 0;

        // Discipline
        $disciplineRecords = \App\Models\DisciplineRecord::where('eleve_id', $student->id)
            ->where('sequence', $sequence)
            ->get();

        $heuresAbsence = (int) $disciplineRecords->where('type', 'absence')->sum('valeur');
        $nombreRetards = (int) ($disciplineRecords->where('type', 'retard')->sum('valeur') ?: $disciplineRecords->where('type', 'retard')->count());
        $avertissements = $disciplineRecords->where('type', 'avertissement')->count();
        $blames = $disciplineRecords->where('type', 'blame')->count();
        $exclusionsJours = (int) $disciplineRecords->where('type', 'exclusion')->sum('valeur');

        $conduite = 'Bonne';
        if ($exclusionsJours > 0 || $blames > 0) {
            $conduite = 'Mauvaise';
        } elseif ($avertissements > 0 || $heuresAbsence > 10) {
            $conduite = 'Passable';
        } elseif ($heuresAbsence === 0 && $nombreRetards === 0) {
            $conduite = 'Exemplaire';
        }

        $disciplineData = [
            'absences'       => $heuresAbsence,
            'retards'        => $nombreRetards,
            'avertissements' => $avertissements,
            'blames'         => $blames,
            'exclusions'     => $exclusionsJours,
            'conduite'       => $conduite,
            'records'        => $disciplineRecords->map(fn($r) => [
                'type'          => $r->type,
                'valeur'        => $r->valeur,
                'motif'         => $r->motif,
                'date_incident' => $r->date_incident ? $r->date_incident->format('d/m/Y') : null,
            ])->values(),
        ];

        $school = School::find($schoolId);
        $mention = $this->getGeneralMention($moyenneEleve);
        $tableauHonneur = ($moyenneEleve !== null && $moyenneEleve >= 12 && $blames === 0 && $exclusionsJours === 0) ? 'OUI' : 'NON';

        return [
            'sequence'           => $sequence,
            'trimestre'          => (int) ceil($sequence / 2),
            'notes'              => $notesFormatees->values(),
            'groupes'            => $groupes,
            'total_coef'         => $totalCoef,
            'total_note_coef'    => $totalNoteCoef,
            'matieres_critiques' => $notesFormatees->where('critique', true)->values(),
            'discipline'         => $disciplineData,
            'moyenne_eleve'      => $moyenneEleve,
            'mention'            => $mention,
            'tableau_honneur'    => $tableauHonneur,
            'rang'               => $rang,
            'effectif_total'     => $effectifTotal,
            'moyenne_classe'     => $moyenneClasse,
            'moyenne_premier'    => $moyennePremier,
            'moyenne_dernier'    => $moyenneDernier,
            'taux_reussite'      => $tauxReussite,
            'prof_principal'     => $classe?->professeurPrincipal ? [
                'id'   => $classe->professeurPrincipal->id,
                'name' => $classe->professeurPrincipal->name,
            ] : null,
            'classe_info' => [
                'id'               => $classe?->id,
                'nom'              => $classe?->nom,
                'annee_academique' => $classe?->annee_academique ?? ($school?->academic_year ?? (date('Y') . '-' . (date('Y') + 1))),
                'section'          => $classe?->section,
            ],
            'school' => $school ? [
                'name'          => $school->name,
                'code'          => $school->code,
                'head_title'    => $school->head_title,
                'city'          => $school->city,
                'region'        => $school->region,
                'departement'   => $school->departement,
                'contacts'      => $school->contacts,
                'logo_path'     => $school->logo_path,
                'academic_year' => $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1)),
                'theme_color'   => $school->theme_color ?? 'emerald',
            ] : null,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Données trimestrielles : 2 évaluations (séquences) par matière + bilan
    // ─────────────────────────────────────────────────────────────────────────
    public function buildTrimData(Eleve $student, int $trimestre): array
    {
        $seq1 = ($trimestre * 2) - 1;
        $seq2 = $trimestre * 2;
        $classeId = $student->classe_id;
        $schoolId = $student->school_id;

        $d1 = $this->buildReportData($student, $seq1);
        $d2 = $this->buildReportData($student, $seq2);

        // Fusion des notes des deux évaluations
        $notesSq1 = collect($d1['notes'])->keyBy('matiere_id');
        $notesSq2 = collect($d2['notes'])->keyBy('matiere_id');

        $notesCombinees = $notesSq1->map(function ($n1, $id) use ($notesSq2) {
            $n2 = $notesSq2->get($id);
            $val1 = $n1['note'];
            $val2 = $n2 ? $n2['note'] : null;

            $moyMat = null;
            if ($val1 !== null && $val2 !== null) {
                $moyMat = round(($val1 + $val2) / 2, 2);
            } elseif ($val1 !== null) {
                $moyMat = $val1;
            } elseif ($val2 !== null) {
                $moyMat = $val2;
            }

            $coef = $n1['coef'];
            $noteCoef = $moyMat !== null ? round($moyMat * $coef, 2) : null;
            $app = $this->getApcAppreciation($moyMat);

            return array_merge($n1, [
                'note_seq1'      => $val1,
                'note_seq2'      => $val2,
                'note'           => $moyMat,
                'note_coef'      => $noteCoef,
                'appreciation'   => $app,
                'critique'       => $moyMat !== null && $moyMat < 10,
            ]);
        });

        // Totaux généraux pour le trimestre
        $totalCoef = $notesCombinees->whereNotNull('note')->sum('coef');
        $totalNoteCoef = $notesCombinees->whereNotNull('note_coef')->sum('note_coef');
        $moyTri = $totalCoef > 0 ? round($totalNoteCoef / $totalCoef, 2) : null;

        // Groupes trimestriels avec sous-totaux, ordonnés par l'ordre défini
        $groupesTrim = [];
        $notesTrimParGroupe = $notesCombinees->groupBy('groupe_id')->sortBy(function ($mats) {
            return $mats->first()['groupe_ordre'] ?? 999;
        });

        foreach ($notesTrimParGroupe as $gId => $mats) {
            $gCoef = $mats->whereNotNull('note')->sum('coef');
            $gPoints = $mats->whereNotNull('note_coef')->sum('note_coef');
            $gMoy = $gCoef > 0 ? round($gPoints / $gCoef, 2) : null;
            $firstMat = $mats->first();
            $groupesTrim[$gId] = [
                'id'              => $gId,
                'nom'             => $firstMat['groupe'] ?? 'Groupe',
                'matieres'        => $mats->sortBy('ordre')->values(),
                'total_coef'      => $gCoef,
                'total_note_coef' => $gPoints,
                'moyenne'         => $gMoy,
            ];
        }

        // Statistiques trimestrielles de toute la classe (pour le rang et les bornes)
        $classmates = Eleve::where('classe_id', $classeId)->where('school_id', $schoolId)->get();
        $moyennesTrimClasse = [];

        foreach ($classmates as $cm) {
            $cmNotesSq1 = Note::where('eleve_id', $cm->id)->where('sequence', $seq1)->where('classe_id', $classeId)->get();
            $cmNotesSq2 = Note::where('eleve_id', $cm->id)->where('sequence', $seq2)->where('classe_id', $classeId)->get();

            $cmTotalCoef = 0;
            $cmTotalPoints = 0;
            foreach ($notesCombinees as $m) {
                $mId = $m['matiere_id'];
                $c = $m['coef'];
                $n1 = $cmNotesSq1->firstWhere('matiere_id', $mId);
                $n2 = $cmNotesSq2->firstWhere('matiere_id', $mId);
                $v1 = $n1 && $n1->note !== null ? floatval($n1->note) : null;
                $v2 = $n2 && $n2->note !== null ? floatval($n2->note) : null;

                $moy = null;
                if ($v1 !== null && $v2 !== null) $moy = ($v1 + $v2) / 2;
                elseif ($v1 !== null) $moy = $v1;
                elseif ($v2 !== null) $moy = $v2;

                if ($moy !== null) {
                    $cmTotalCoef += $c;
                    $cmTotalPoints += $moy * $c;
                }
            }
            if ($cmTotalCoef > 0) {
                $moyennesTrimClasse[$cm->id] = round($cmTotalPoints / $cmTotalCoef, 2);
            }
        }

        arsort($moyennesTrimClasse);
        $rangTrim = array_search($student->id, array_keys($moyennesTrimClasse));
        $rangTrim = $rangTrim !== false ? $rangTrim + 1 : null;

        $trimMoyValues = array_values($moyennesTrimClasse);
        $moyPremierTrim = count($trimMoyValues) > 0 ? $trimMoyValues[0] : null;
        $moyDernierTrim = count($trimMoyValues) > 0 ? end($trimMoyValues) : null;
        $moyClasseTrim = count($trimMoyValues) > 0 ? round(array_sum($trimMoyValues) / count($trimMoyValues), 2) : null;
        $effectifTotal = count($classmates);
        $nbReussiTrim = count(array_filter($trimMoyValues, fn($m) => $m >= 10));
        $tauxReussiteTrim = $effectifTotal > 0 ? round($nbReussiTrim / $effectifTotal * 100, 1) : 0;

        // Discipline trimestrielle cumulée
        $trimDisciplineRecords = \App\Models\DisciplineRecord::where('eleve_id', $student->id)
            ->whereIn('sequence', [$seq1, $seq2])
            ->get();

        $heuresAbsenceTri = (int) $trimDisciplineRecords->where('type', 'absence')->sum('valeur');
        $nombreRetardsTri = (int) ($trimDisciplineRecords->where('type', 'retard')->sum('valeur') ?: $trimDisciplineRecords->where('type', 'retard')->count());
        $avertissementsTri = $trimDisciplineRecords->where('type', 'avertissement')->count();
        $blamesTri = $trimDisciplineRecords->where('type', 'blame')->count();
        $exclusionsJoursTri = (int) $trimDisciplineRecords->where('type', 'exclusion')->sum('valeur');

        $conduiteTri = 'Bonne';
        if ($exclusionsJoursTri > 0 || $blamesTri > 0) {
            $conduiteTri = 'Mauvaise';
        } elseif ($avertissementsTri > 0 || $heuresAbsenceTri > 20) {
            $conduiteTri = 'Passable';
        } elseif ($heuresAbsenceTri === 0 && $nombreRetardsTri === 0) {
            $conduiteTri = 'Exemplaire';
        }

        $trimDisciplineData = [
            'absences'       => $heuresAbsenceTri,
            'retards'        => $nombreRetardsTri,
            'avertissements' => $avertissementsTri,
            'blames'         => $blamesTri,
            'exclusions'     => $exclusionsJoursTri,
            'conduite'       => $conduiteTri,
        ];

        $mention = $this->getGeneralMention($moyTri);
        $tableauHonneur = ($moyTri !== null && $moyTri >= 12 && $blamesTri === 0 && $exclusionsJoursTri === 0) ? 'OUI' : 'NON';

        return array_merge($d1, [
            'trimestre'          => $trimestre,
            'sequence'           => null,
            'eval1_nom'          => 'EVAL ' . $seq1,
            'eval2_nom'          => 'EVAL ' . $seq2,
            'eval1_moyenne'      => $d1['moyenne_eleve'],
            'eval2_moyenne'      => $d2['moyenne_eleve'],
            'notes'              => $notesCombinees->values(),
            'groupes'            => $groupesTrim,
            'total_coef'         => $totalCoef,
            'total_note_coef'    => $totalNoteCoef,
            'moyenne_eleve'      => $moyTri,
            'mention'            => $mention,
            'tableau_honneur'    => $tableauHonneur,
            'rang'               => $rangTrim,
            'effectif_total'     => $effectifTotal,
            'moyenne_classe'     => $moyClasseTrim,
            'moyenne_premier'    => $moyPremierTrim,
            'moyenne_dernier'    => $moyDernierTrim,
            'taux_reussite'      => $tauxReussiteTrim,
            'matieres_critiques' => $notesCombinees->where('critique', true)->values(),
            'discipline'         => $trimDisciplineData,
            'is_trimestriel'     => true,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAGE : Aperçu du bulletin (Inertia)
    // ─────────────────────────────────────────────────────────────────────────
    public function show(Request $request, $id)
    {
        $student = Eleve::with('classe')->findOrFail($id);
        $user = $request->user();

        $school = School::find($student->school_id);
        if ($school && !$school->is_report_cards_visible && !in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return Inertia::render('Reports/Show', [
                'student'      => $student,
                'is_published' => false,
                'message'      => 'Le calcul des moyennes et la préparation des bulletins sont en cours.',
            ]);
        }

        $sequence = max(1, min(6, (int) $request->query('seq', 1)));
        $trimestre = (int) ceil($sequence / 2);
        $isTrimestre = $request->query('mode') === 'trimestre';

        $seqData = $this->buildReportData($student, $sequence);
        $trimData = $this->buildTrimData($student, $trimestre);
        $data = $isTrimestre ? $trimData : $seqData;

        $availableSeqs = Note::where('eleve_id', $student->id)
            ->where('classe_id', $student->classe_id)
            ->select('sequence')
            ->distinct()
            ->orderBy('sequence')
            ->pluck('sequence')
            ->map(fn($s) => (int) $s)
            ->values();

        $isSigned = \App\Models\ReportCardSignature::where('student_id', $student->id)
            ->where('term', "Séquence {$sequence}")
            ->exists();

        $headerData = \App\Services\OfficialHeaderService::build(
            $school ?? ($seqData['school'] ?? null),
            $seqData['classe_info']['annee_academique'] ?? null
        );
        if (!empty($school?->logo_url)) {
            $headerData['logo_src'] = $school->logo_url;
        }

        return Inertia::render('Reports/Show', [
            'report'         => $data,
            'seq_data'       => $seqData,
            'trim_data'      => $trimData,
            'header_data'    => $headerData,
            'student'        => array_merge($student->toArray(), [
                'photo_url' => $student->photo_path
                    ? (str_starts_with($student->photo_path, 'http')
                        ? $student->photo_path
                        : asset('storage/' . $student->photo_path))
                    : null,
            ]),
            'is_published'   => true,
            'current_seq'    => $sequence,
            'currentSeq'     => $sequence,
            'currentTrim'    => $trimestre,
            'isTrimMode'     => $isTrimestre,
            'available_seqs' => $availableSeqs->isNotEmpty() ? $availableSeqs : collect([1, 2, 3, 4, 5, 6]),
            'is_signed'      => $isSigned,
            'can_sign'       => in_array($user->role, ['proviseur', 'super_admin'], true),
            'can_print'      => true,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PDF : Bulletin Séquentiel
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadPdf(Request $request, $id, $sequence)
    {
        $student = Eleve::with('classe')->findOrFail($id);
        $data = $this->buildReportData($student, (int) $sequence);

        $viewData = array_merge($data, ['student' => $student]);

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.bulletin', $viewData);
            $pdf->setPaper('A4', 'portrait');

            $filename = 'bulletin_' . str_replace(' ', '_', strtolower($student->nom))
                . '_seq' . $sequence . '.pdf';

            return $pdf->download($filename);
        }

        return view('pdf.bulletin', $viewData);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PDF : Bulletin Trimestriel
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadPdfTrimestre(Request $request, $id, $trimestre)
    {
        $student = Eleve::with('classe')->findOrFail($id);
        $data = $this->buildTrimData($student, (int) $trimestre);

        $viewData = array_merge($data, ['student' => $student]);

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.bulletin_trimestre', $viewData);
            $pdf->setPaper('A4', 'portrait');

            $filename = 'bulletin_' . str_replace(' ', '_', strtolower($student->nom))
                . '_tri' . $trimestre . '.pdf';

            return $pdf->download($filename);
        }

        return view('pdf.bulletin_trimestre', $viewData);
    }

    /**
     * Impression groupée de tous les bulletins d'une classe (1 bulletin par page A4)
     */
    public function classBulletins(Request $request, $classeId, $sequence = 1)
    {
        $payload = $this->buildClassBulletinsPayload($request, $classeId, $sequence);

        return view('pdf.class_bulletins', $payload);
    }

    /**
     * Export Excel (.xlsx) individuel d'un bulletin séquentiel
     */
    public function downloadExcel(Request $request, $id, $sequence)
    {
        $student = Eleve::with('classe')->findOrFail($id);
        $data = $this->buildReportData($student, (int) $sequence);
        $sheet = DocumentExcelExporter::buildStudentBulletinSheet($data, $student, "Bulletin Seq {$sequence}");
        $filename = 'bulletin_' . str_replace(' ', '_', strtolower($student->nom)) . '_seq' . (int) $sequence . '.xlsx';

        return app(ExcelExportService::class)->download($filename, [$sheet]);
    }

    /**
     * Export Excel (.xlsx) individuel d'un bulletin trimestriel
     */
    public function downloadExcelTrimestre(Request $request, $id, $trimestre)
    {
        $student = Eleve::with('classe')->findOrFail($id);
        $data = $this->buildTrimData($student, (int) $trimestre);
        $sheet = DocumentExcelExporter::buildStudentBulletinSheet($data, $student, "Bulletin Trim {$trimestre}");
        $filename = 'bulletin_' . str_replace(' ', '_', strtolower($student->nom)) . '_tri' . (int) $trimestre . '.xlsx';

        return app(ExcelExportService::class)->download($filename, [$sheet]);
    }

    /**
     * Export Excel (.xlsx) groupé de tous les bulletins d'une classe (récap + 1 feuille/élève)
     */
    public function classBulletinsExcel(Request $request, $classeId, $sequence = 1)
    {
        $payload = $this->buildClassBulletinsPayload($request, $classeId, $sequence);
        $periode = $payload['isTrimestre'] ? $payload['trimestre'] : $payload['sequence'];

        $sheets = DocumentExcelExporter::buildClassBulletinsWorkbook(
            $payload['reports'],
            $payload['classe'],
            $payload['school'],
            $payload['isTrimestre'],
            $periode
        );

        $tag = $payload['isTrimestre'] ? ('trim' . $payload['trimestre']) : ('seq' . $payload['sequence']);
        $filename = 'bulletins_' . str_replace([' ', "'"], '_', strtolower($payload['classe']->nom)) . '_' . $tag . '.xlsx';

        return app(ExcelExportService::class)->download($filename, $sheets);
    }

    private function buildClassBulletinsPayload(Request $request, $classeId, $sequence): array
    {
        $classe = Classe::with(['school', 'level'])->findOrFail($classeId);
        $school = $classe->school ?? School::find($classe->school_id);

        $students = Eleve::where('classe_id', $classeId)
            ->where('school_id', $classe->school_id)
            ->orderBy('nom')
            ->get();

        $reports = [];
        $isTrimestre = $request->query('mode') === 'trimestre';
        $trimestre = (int) ceil(((int) $sequence) / 2);

        foreach ($students as $student) {
            $rep = $isTrimestre
                ? $this->buildTrimData($student, $trimestre)
                : $this->buildReportData($student, (int) $sequence);
            $rep['student'] = $student;
            $reports[] = $rep;
        }

        return [
            'reports'     => $reports,
            'classe'      => $classe,
            'school'      => $school,
            'sequence'    => (int) $sequence,
            'trimestre'   => $trimestre,
            'isTrimestre' => $isTrimestre,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // TABLEAUX D'HONNEUR (Séquentiel, Trimestriel & Par Classe)
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadTableauHonneur(Request $request, $id, $sequence)
    {
        $student = Eleve::with('classe.professeurPrincipal')->findOrFail($id);
        $seq = max(1, min(6, (int) $sequence));
        $data = $this->buildReportData($student, $seq);

        if ($data['moyenne_eleve'] === null || $data['moyenne_eleve'] < 12) {
            return back()->with('error', "Cet élève n'est pas encore éligible au Tableau d'Honneur pour la Séquence {$seq}.");
        }

        $school = School::find($student->school_id);
        $viewData = [
            'school' => $school ?? $data['school'],
            'single' => [
                'student'      => $student,
                'moyenne'      => $data['moyenne_eleve'],
                'rang'         => $data['rang'],
                'total_eleves' => $data['effectif_total'],
                'classe'       => $student->classe,
                'term_label'   => "Séquence {$seq}",
            ],
        ];

        return $this->renderTableauHonneurResponse(
            $request,
            $viewData,
            'tableau_honneur_' . str_replace(' ', '_', strtolower($student->nom)) . "_seq{$seq}.pdf"
        );
    }

    public function downloadTableauHonneurTrimestre(Request $request, $id, $trimestre)
    {
        $student = Eleve::with('classe.professeurPrincipal')->findOrFail($id);
        $trim = max(1, min(3, (int) $trimestre));
        $data = $this->buildTrimData($student, $trim);

        if ($data['moyenne_eleve'] === null || $data['moyenne_eleve'] < 12) {
            return back()->with('error', "Cet élève n'est pas encore éligible au Tableau d'Honneur pour le Trimestre {$trim}.");
        }

        $trimLabels = [1 => '1er Trimestre', 2 => '2ème Trimestre', 3 => '3ème Trimestre'];
        $school = School::find($student->school_id);
        $viewData = [
            'school' => $school ?? $data['school'],
            'single' => [
                'student'      => $student,
                'moyenne'      => $data['moyenne_eleve'],
                'rang'         => $data['rang'],
                'total_eleves' => $data['effectif_total'],
                'classe'       => $student->classe,
                'term_label'   => $trimLabels[$trim] ?? "Trimestre {$trim}",
            ],
        ];

        return $this->renderTableauHonneurResponse(
            $request,
            $viewData,
            'tableau_honneur_' . str_replace(' ', '_', strtolower($student->nom)) . "_tri{$trim}.pdf"
        );
    }

    public function classTableauHonneur(Request $request, $classeId, $sequence = 1)
    {
        $payload = $this->buildClassBulletinsPayload($request, $classeId, $sequence);
        $isTrim = $payload['isTrimestre'];
        $termLabel = $isTrim
            ? ('Trimestre ' . $payload['trimestre'])
            : ('Séquence ' . $payload['sequence']);

        $honorees = collect($payload['reports'])
            ->filter(function ($rep) {
                $moy = $rep['moyenne_eleve'] ?? null;
                $disc = $rep['discipline'] ?? [];
                return $moy !== null && $moy >= 12 && ($disc['blames'] ?? 0) === 0 && ($disc['exclusions'] ?? 0) === 0;
            })
            ->sortBy(fn($rep) => $rep['rang'] ?? 99999)
            ->map(function ($rep) use ($payload, $termLabel) {
                return [
                    'student'      => $rep['student'],
                    'moyenne'      => $rep['moyenne_eleve'],
                    'rang'         => $rep['rang'],
                    'total_eleves' => $rep['effectif_total'],
                    'classe'       => $payload['classe'],
                    'term_label'   => $termLabel,
                ];
            })
            ->values();

        if ($request->query('format') === 'excel') {
            $headers = ['Rang', 'Matricule', 'Nom', 'Prénom', 'Classe', 'Moyenne /20', 'Distinction'];
            $header = ExcelExportService::buildOfficialHeaderRows(
                $payload['school'],
                "TABLEAU D'HONNEUR — {$payload['classe']->nom} — {$termLabel}",
                count($headers),
                $payload['classe']->annee_academique ?? null
            );
            $rows = $header['rows'];
            $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);
            foreach ($honorees as $item) {
                $st = $item['student'];
                $moy = (float) $item['moyenne'];
                $dist = $moy >= 18 ? "Prix d'Excellence" : ($moy >= 16 ? 'Félicitations' : ($moy >= 14 ? 'Encouragements' : "Tableau d'Honneur"));
                $rows[] = [
                    ExcelExportService::cell((int) ($item['rang'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
                    ExcelExportService::cell($st->MATRICULE ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell(mb_strtoupper((string) $st->nom, 'UTF-8'), ExcelExportService::STYLE_CELL),
                    ExcelExportService::cell((string) $st->prenom, ExcelExportService::STYLE_CELL),
                    ExcelExportService::cell($payload['classe']->nom, ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell($moy, ExcelExportService::STYLE_GOOD, 'n'),
                    ExcelExportService::cell($dist, ExcelExportService::STYLE_CELL_CENTER),
                ];
            }
            $tag = $isTrim ? ('tri' . $payload['trimestre']) : ('seq' . $payload['sequence']);
            return app(ExcelExportService::class)->download(
                'tableau_honneur_' . str_replace([' ', "'"], '_', strtolower($payload['classe']->nom)) . "_{$tag}.xlsx",
                [['name' => "Tableau d'Honneur", 'rows' => $rows, 'merges' => $header['merges']]]
            );
        }

        $viewData = [
            'school'   => $payload['school'],
            'honorees' => $honorees,
        ];

        $tag = $isTrim ? ('tri' . $payload['trimestre']) : ('seq' . $payload['sequence']);
        return $this->renderTableauHonneurResponse(
            $request,
            $viewData,
            'tableaux_honneur_' . str_replace([' ', "'"], '_', strtolower($payload['classe']->nom)) . "_{$tag}.pdf"
        );
    }

    private function renderTableauHonneurResponse(Request $request, array $viewData, string $filename)
    {
        if ($request->query('format') !== 'html' && app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.tableau_honneur', $viewData);
            $pdf->setPaper('A4', 'landscape');
            return $pdf->download($filename);
        }

        return view('pdf.tableau_honneur', $viewData);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Signature électronique du bulletin par le Proviseur
    // ─────────────────────────────────────────────────────────────────────────
    public function sign(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->role, ['proviseur', 'super_admin'])) {
            abort(403, 'Seul le proviseur peut signer les bulletins.');
        }

        $sequence = $request->input('sequence', 1);
        $term = "Séquence $sequence";

        \App\Models\ReportCardSignature::updateOrCreate(
            ['student_id' => $id, 'term' => $term],
            [
                'signed_by' => $user->id,
                'signed_at' => now(),
                'status'    => 'approved',
            ]
        );

        return back()->with('success', "Bulletin Séquence $sequence signé numériquement avec succès.");
    }
}
