<?php

namespace App\Services;

use Carbon\Carbon;

class DocumentExcelExporter
{
    /**
     * Construit la feuille Excel d'un bulletin individuel (Séquentiel ou Trimestriel).
     */
    public static function buildStudentBulletinSheet(array $data, mixed $student, ?string $sheetName = null): array
    {
        $isTrim = (bool) ($data['is_trimestriel'] ?? false);
        $colCount = $isTrim ? 8 : 7;

        $studentObj = is_object($student) ? $student : (object) ($student ?? []);
        $studentNom = (string) ($studentObj->nom ?? '');
        $studentPrenom = (string) ($studentObj->prenom ?? '');
        $matricule = (string) ($studentObj->MATRICULE ?? ($studentObj->matricule ?? '—'));
        $sexe = ($studentObj->sexe ?? 'M') === 'F' ? 'F' : 'M';
        $lieu = (string) ($studentObj->lieu_naissance ?? '—');
        $adresse = (string) ($studentObj->adresse ?? ($studentObj->parent_phone ?? '—'));

        $dateNaiss = '—';
        if (!empty($studentObj->date_naissance)) {
            try {
                $dateNaiss = Carbon::parse($studentObj->date_naissance)->format('d/m/Y');
            } catch (\Throwable $e) {
                $dateNaiss = (string) $studentObj->date_naissance;
            }
        }

        $classeNom = (string) ($data['classe_info']['nom'] ?? '—');
        $classeSection = $data['classe_info']['section'] ?? null;
        $classeLabel = $classeSection ? "{$classeNom} ({$classeSection})" : $classeNom;
        $annee = $data['classe_info']['annee_academique'] ?? ($data['school']['academic_year'] ?? null);
        $profName = (string) ($data['prof_principal']['name'] ?? 'Non assigné');

        if ($isTrim) {
            $trimNum = (int) ($data['trimestre'] ?? 1);
            $seq1 = ($trimNum * 2) - 1;
            $seq2 = $trimNum * 2;
            $trimLabels = [1 => 'PREMIER', 2 => 'DEUXIÈME', 3 => 'TROISIÈME'];
            $docTitle = 'BULLETIN DE NOTES DU ' . ($trimLabels[$trimNum] ?? "TRIMESTRE {$trimNum}") . ' TRIMESTRE';
        } else {
            $seqNum = (int) ($data['sequence'] ?? 1);
            $docTitle = "BULLETIN DE NOTES DE LA SÉQUENCE {$seqNum}";
        }

        $header = ExcelExportService::buildOfficialHeaderRows($data['school'] ?? null, $docTitle, $colCount, $annee);
        $rows = $header['rows'];
        $merges = $header['merges'];

        // Identité élève
        $rows[] = [
            ExcelExportService::cell('Nom(s) et prénom(s) :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell(mb_strtoupper($studentNom, 'UTF-8') . ' ' . $studentPrenom, ExcelExportService::STYLE_CELL),
            ExcelExportService::cell('Matricule :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell($matricule, ExcelExportService::STYLE_CELL_CENTER),
            ExcelExportService::cell('Classe :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell($classeLabel, ExcelExportService::STYLE_CELL_CENTER),
            ExcelExportService::cell('Effectif : ' . ($data['effectif_total'] ?? '—'), ExcelExportService::STYLE_CELL_CENTER),
        ];
        $rows[] = [
            ExcelExportService::cell('Sexe / Naissance :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell("{$sexe} | Né(e) le {$dateNaiss} à {$lieu}", ExcelExportService::STYLE_CELL),
            ExcelExportService::cell('Adresse parents :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell($adresse, ExcelExportService::STYLE_CELL),
            ExcelExportService::cell('Prof. Principal :', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell($profName, ExcelExportService::STYLE_CELL),
            ExcelExportService::cell('', ExcelExportService::STYLE_CELL),
        ];
        $rows[] = [ExcelExportService::cell('', ExcelExportService::STYLE_DEFAULT)];

        // En-têtes tableau de notes
        if ($isTrim) {
            $rows[] = [
                ExcelExportService::cell('Matières', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell("Séq {$seq1} /20", ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell("Séq {$seq2} /20", ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Moy Trim /20', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Coef', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Note × Coef', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Appréciation', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Enseignant', ExcelExportService::STYLE_HEADER),
            ];
        } else {
            $rows[] = [
                ExcelExportService::cell('Matières', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Note /20', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Coef', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Note × Coef', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Moyenne', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Appréciation', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('Enseignant', ExcelExportService::STYLE_HEADER),
            ];
        }

        $groupes = !empty($data['groupes']) ? $data['groupes'] : [
            1 => [
                'nom'             => 'Matières',
                'matieres'        => $data['notes'] ?? [],
                'total_coef'      => $data['total_coef'] ?? 0,
                'total_note_coef' => $data['total_note_coef'] ?? 0,
                'moyenne'         => $data['moyenne_eleve'] ?? null,
            ],
        ];

        $lastCol = ExcelExportService::columnLetter($colCount);

        foreach ($groupes as $grp) {
            $grpName = mb_strtoupper((string) ($grp['nom'] ?? 'Groupe'), 'UTF-8');
            $grpRow = array_fill(0, $colCount, ExcelExportService::cell('', ExcelExportService::STYLE_GROUP));
            $grpRow[0] = ExcelExportService::cell($grpName, ExcelExportService::STYLE_GROUP);
            $rNum = count($rows) + 1;
            $merges[] = "A{$rNum}:{$lastCol}{$rNum}";
            $rows[] = $grpRow;

            foreach (($grp['matieres'] ?? []) as $mat) {
                $note = $mat['note'] ?? null;
                $coef = $mat['coef'] ?? 1;
                $noteCoef = $mat['note_coef'] ?? ($note !== null ? round($note * $coef, 2) : null);
                $noteStyle = $note === null ? ExcelExportService::STYLE_CELL_CENTER : ($note < 10 ? ExcelExportService::STYLE_BAD : ExcelExportService::STYLE_CELL_DECIMAL);

                if ($isTrim) {
                    $s1 = $mat['note_seq1'] ?? null;
                    $s2 = $mat['note_seq2'] ?? null;
                    $rows[] = [
                        ExcelExportService::cell($mat['nom'] ?? '—', ExcelExportService::STYLE_CELL),
                        $s1 !== null ? ExcelExportService::cell((float) $s1, ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        $s2 !== null ? ExcelExportService::cell((float) $s2, ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        $note !== null ? ExcelExportService::cell((float) $note, $noteStyle, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell((float) $coef, ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
                        $noteCoef !== null ? ExcelExportService::cell((float) $noteCoef, ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell($mat['appreciation'] ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell($mat['enseignant_nom'] ?? '—', ExcelExportService::STYLE_CELL),
                    ];
                } else {
                    $rows[] = [
                        ExcelExportService::cell($mat['nom'] ?? '—', ExcelExportService::STYLE_CELL),
                        $note !== null ? ExcelExportService::cell((float) $note, $noteStyle, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell((float) $coef, ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
                        $noteCoef !== null ? ExcelExportService::cell((float) $noteCoef, ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        $note !== null ? ExcelExportService::cell((float) $note, $noteStyle, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell($mat['appreciation'] ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                        ExcelExportService::cell($mat['enseignant_nom'] ?? '—', ExcelExportService::STYLE_CELL),
                    ];
                }
            }

            // Sous-total du groupe
            $gMoy = $grp['moyenne'] ?? null;
            if ($isTrim) {
                $rows[] = [
                    ExcelExportService::cell('Sous-total ' . ($grp['nom'] ?? ''), ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                    $gMoy !== null ? ExcelExportService::cell((float) $gMoy, ExcelExportService::STYLE_TOTAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell((float) ($grp['total_coef'] ?? 0), ExcelExportService::STYLE_TOTAL, 'n'),
                    ExcelExportService::cell((float) ($grp['total_note_coef'] ?? 0), ExcelExportService::STYLE_TOTAL, 'n'),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                ];
            } else {
                $rows[] = [
                    ExcelExportService::cell('Sous-total ' . ($grp['nom'] ?? ''), ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell((float) ($grp['total_coef'] ?? 0), ExcelExportService::STYLE_TOTAL, 'n'),
                    ExcelExportService::cell((float) ($grp['total_note_coef'] ?? 0), ExcelExportService::STYLE_TOTAL, 'n'),
                    $gMoy !== null ? ExcelExportService::cell((float) $gMoy, ExcelExportService::STYLE_TOTAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                    ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
                ];
            }
        }

        // Total général
        $moyEleve = $data['moyenne_eleve'] ?? null;
        if ($isTrim) {
            $rows[] = [
                ExcelExportService::cell('TOTAL GÉNÉRAL', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('', ExcelExportService::STYLE_HEADER),
                $moyEleve !== null ? ExcelExportService::cell((float) $moyEleve, ExcelExportService::STYLE_HEADER, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell((float) ($data['total_coef'] ?? 0), ExcelExportService::STYLE_HEADER, 'n'),
                ExcelExportService::cell((float) ($data['total_note_coef'] ?? 0), ExcelExportService::STYLE_HEADER, 'n'),
                ExcelExportService::cell($data['mention'] ?? '—', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('', ExcelExportService::STYLE_HEADER),
            ];
        } else {
            $rows[] = [
                ExcelExportService::cell('TOTAL GÉNÉRAL', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell((float) ($data['total_coef'] ?? 0), ExcelExportService::STYLE_HEADER, 'n'),
                ExcelExportService::cell((float) ($data['total_note_coef'] ?? 0), ExcelExportService::STYLE_HEADER, 'n'),
                $moyEleve !== null ? ExcelExportService::cell((float) $moyEleve, ExcelExportService::STYLE_HEADER, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell($data['mention'] ?? '—', ExcelExportService::STYLE_HEADER),
                ExcelExportService::cell('', ExcelExportService::STYLE_HEADER),
            ];
        }

        $rows[] = [ExcelExportService::cell('', ExcelExportService::STYLE_DEFAULT)];

        // Bilan & Classement
        $rows[] = [
            ExcelExportService::cell('Moyenne Élève', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Rang', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Moy. 1er', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Moy. Dernier', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Moy. Classe', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Taux Réussite (%)', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell("Tableau d'Honneur", ExcelExportService::STYLE_GROUP),
        ];
        $rows[] = [
            $moyEleve !== null ? ExcelExportService::cell((float) $moyEleve, $moyEleve >= 10 ? ExcelExportService::STYLE_GOOD : ExcelExportService::STYLE_BAD, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
            ExcelExportService::cell($data['rang'] !== null ? ($data['rang'] . ' / ' . ($data['effectif_total'] ?? '—')) : '—', ExcelExportService::STYLE_CELL_CENTER),
            isset($data['moyenne_premier']) && $data['moyenne_premier'] !== null ? ExcelExportService::cell((float) $data['moyenne_premier'], ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
            isset($data['moyenne_dernier']) && $data['moyenne_dernier'] !== null ? ExcelExportService::cell((float) $data['moyenne_dernier'], ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
            isset($data['moyenne_classe']) && $data['moyenne_classe'] !== null ? ExcelExportService::cell((float) $data['moyenne_classe'], ExcelExportService::STYLE_CELL_DECIMAL, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
            ExcelExportService::cell((float) ($data['taux_reussite'] ?? 0), ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
            ExcelExportService::cell($data['tableau_honneur'] ?? 'NON', ExcelExportService::STYLE_CELL_CENTER),
        ];

        $rows[] = [ExcelExportService::cell('', ExcelExportService::STYLE_DEFAULT)];

        // Discipline
        $disc = $data['discipline'] ?? [];
        $rows[] = [
            ExcelExportService::cell('Absences (h)', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Retards', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Avertissements', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Blâmes', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Exclusions (j)', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Conduite', ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell('Mention', ExcelExportService::STYLE_GROUP),
        ];
        $rows[] = [
            ExcelExportService::cell((int) ($disc['absences'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
            ExcelExportService::cell((int) ($disc['retards'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
            ExcelExportService::cell((int) ($disc['avertissements'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
            ExcelExportService::cell((int) ($disc['blames'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
            ExcelExportService::cell((int) ($disc['exclusions'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
            ExcelExportService::cell($disc['conduite'] ?? 'Bonne', ExcelExportService::STYLE_CELL_CENTER),
            ExcelExportService::cell($data['mention'] ?? '—', ExcelExportService::STYLE_CELL_CENTER),
        ];

        return [
            'name'   => $sheetName ?: trim("{$studentNom} {$studentPrenom}") ?: 'Bulletin',
            'rows'   => $rows,
            'merges' => $merges,
            'widths' => [1 => 30, 2 => 14, 3 => 14, 4 => 14, 5 => 14, 6 => 20, 7 => 22, 8 => 22],
        ];
    }

    /**
     * Classeur multi-feuilles pour tous les bulletins d'une classe (1 récap + 1 feuille par élève).
     */
    public static function buildClassBulletinsWorkbook(array $reports, mixed $classe, mixed $school, bool $isTrimestre, int $periode): array
    {
        $periodeLabel = $isTrimestre ? "Trimestre {$periode}" : "Séquence {$periode}";
        $docTitle = "RÉCAPITULATIF DES BULLETINS — {$classe->nom} — {$periodeLabel}";

        $headers = ['Rang', 'Matricule', 'Nom', 'Prénom', 'Sexe', 'Total Coef', 'Total Points', 'Moyenne /20', 'Mention', "Tableau d'Honneur", 'Absences (h)', 'Conduite'];
        $header = ExcelExportService::buildOfficialHeaderRows($school, $docTitle, count($headers), $classe->annee_academique ?? null);
        $rows = $header['rows'];
        $merges = $header['merges'];

        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        $sortedReports = collect($reports)->sortBy(fn($r) => $r['rang'] ?? 99999)->values();
        $studentSheets = [];

        foreach ($sortedReports as $rep) {
            $st = is_object($rep['student'] ?? null) ? $rep['student'] : (object) ($rep['student'] ?? []);
            $moy = $rep['moyenne_eleve'] ?? null;
            $disc = $rep['discipline'] ?? [];

            $rows[] = [
                $rep['rang'] !== null ? ExcelExportService::cell((int) $rep['rang'], ExcelExportService::STYLE_CELL_INT, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell($st->MATRICULE ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell(mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($st->prenom ?? ''), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell(($st->sexe ?? 'M') === 'F' ? 'F' : 'M', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((float) ($rep['total_coef'] ?? 0), ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
                ExcelExportService::cell((float) ($rep['total_note_coef'] ?? 0), ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
                $moy !== null ? ExcelExportService::cell((float) $moy, $moy >= 10 ? ExcelExportService::STYLE_GOOD : ExcelExportService::STYLE_BAD, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell($rep['mention'] ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell($rep['tableau_honneur'] ?? 'NON', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((int) ($disc['absences'] ?? 0), ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell($disc['conduite'] ?? 'Bonne', ExcelExportService::STYLE_CELL_CENTER),
            ];

            $prefix = $rep['rang'] !== null ? ($rep['rang'] . ' ') : '';
            $studentSheets[] = self::buildStudentBulletinSheet($rep, $st, $prefix . ($st->nom ?? 'Eleve'));
        }

        $summarySheet = [
            'name'   => 'Récapitulatif Classe',
            'rows'   => $rows,
            'merges' => $merges,
            'widths' => [1 => 8, 2 => 18, 3 => 22, 4 => 22, 5 => 8, 6 => 12, 7 => 14, 8 => 14, 9 => 16, 10 => 18, 11 => 14, 12 => 14],
        ];

        return array_merge([$summarySheet], $studentSheets);
    }

    /**
     * Procès-Verbal de Délibération (PV) en Excel.
     */
    public static function buildPvDeliberationSheets(array $viewData): array
    {
        $classe = $viewData['classe'];
        $school = $viewData['school'];
        $matieres = collect($viewData['matieres'] ?? []);
        $lignes = $viewData['lignes'] ?? [];
        $stats = $viewData['stats'] ?? [];
        $titrePeriode = (string) ($viewData['titre_periode'] ?? '');

        $headers = ['Rang', 'Matricule', 'Nom & Prénom', 'Sexe'];
        foreach ($matieres as $m) {
            $headers[] = ($m['code'] ?: $m['nom']) . ' (c.' . $m['coef'] . ')';
        }
        $headers = array_merge($headers, ['Total Coef', 'Total Points', 'Moyenne /20', 'Mention', 'Décision']);

        $docTitle = "PROCÈS-VERBAL DE DÉLIBÉRATION — CLASSE {$classe->nom} — {$titrePeriode}";
        $header = ExcelExportService::buildOfficialHeaderRows($school, $docTitle, count($headers), $classe->annee_academique ?? null);
        $rows = $header['rows'];
        $merges = $header['merges'];

        $profName = $viewData['prof_principal']?->name ?? 'Non assigné';
        $rows[] = [
            ExcelExportService::cell("Professeur Principal : {$profName}", ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell("Effectif : " . ($stats['effectif_total'] ?? 0), ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell("Moy. Classe : " . ($stats['moyenne_classe'] ?? 0) . "/20", ExcelExportService::STYLE_GROUP),
            ExcelExportService::cell("Taux Réussite : " . ($stats['taux_reussite'] ?? 0) . "%", ExcelExportService::STYLE_GROUP),
        ];
        $rows[] = [ExcelExportService::cell('', ExcelExportService::STYLE_DEFAULT)];

        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        foreach ($lignes as $row) {
            $el = $row['eleve'];
            $moy = $row['moyenne'];
            $r = [
                $row['rang'] !== null ? ExcelExportService::cell((int) $row['rang'], ExcelExportService::STYLE_CELL_INT, 'n') : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell($el->MATRICULE ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell(mb_strtoupper((string) $el->nom, 'UTF-8') . ' ' . $el->prenom, ExcelExportService::STYLE_CELL),
                ExcelExportService::cell(($el->sexe ?? 'M') === 'F' ? 'F' : 'M', ExcelExportService::STYLE_CELL_CENTER),
            ];

            foreach ($matieres as $m) {
                $note = $row['notes'][$m['id']]['note'] ?? null;
                $r[] = $note !== null
                    ? ExcelExportService::cell((float) $note, $note < 10 ? ExcelExportService::STYLE_BAD : ExcelExportService::STYLE_CELL_DECIMAL, 'n')
                    : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER);
            }

            $r[] = ExcelExportService::cell((float) ($row['total_coef'] ?? 0), ExcelExportService::STYLE_CELL_DECIMAL, 'n');
            $r[] = ExcelExportService::cell((float) ($row['total_points'] ?? 0), ExcelExportService::STYLE_CELL_DECIMAL, 'n');
            $r[] = $moy !== null
                ? ExcelExportService::cell((float) $moy, $moy >= 10 ? ExcelExportService::STYLE_GOOD : ExcelExportService::STYLE_BAD, 'n')
                : ExcelExportService::cell('—', ExcelExportService::STYLE_CELL_CENTER);
            $r[] = ExcelExportService::cell($row['mention'] ?? '—', ExcelExportService::STYLE_CELL_CENTER);
            $r[] = ExcelExportService::cell($row['decision'] ?? '—', ExcelExportService::STYLE_CELL_CENTER);

            $rows[] = $r;
        }

        return [[
            'name'   => 'PV Délibération',
            'rows'   => $rows,
            'merges' => $merges,
        ]];
    }

    /**
     * Liste nominative des élèves (avec feuille globale + feuilles par classe si plusieurs classes).
     */
    public static function buildStudentListSheets(iterable $classes, mixed $school, string $filtre = 'tous'): array
    {
        $filterLabel = match ($filtre) {
            'redoublants' => 'ÉLÈVES REDOUBLANTS UNIQUEMENT',
            'nouveaux'    => 'NOUVEAUX INSCRITS UNIQUEMENT',
            default       => 'TOUS LES ÉLÈVES INSCRITS',
        };

        $headers = ['N°', 'Matricule', 'Nom', 'Prénom', 'Sexe', 'Date de Naissance', 'Lieu de Naissance', 'Classe', 'Statut'];
        $header = ExcelExportService::buildOfficialHeaderRows($school, "LISTE NOMINATIVE DES ÉLÈVES — {$filterLabel}", count($headers));

        $globalRows = $header['rows'];
        $globalMerges = $header['merges'];
        $globalRows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        $sheets = [];
        $idx = 1;
        $classesCollection = collect($classes);

        foreach ($classesCollection as $classe) {
            $eleves = collect($classe->eleves ?? [])->sortBy('nom')->values();
            if ($eleves->isEmpty()) {
                continue;
            }

            $classHeader = ExcelExportService::buildOfficialHeaderRows($school, "LISTE DES ÉLÈVES — {$classe->nom}", count($headers));
            $classRows = $classHeader['rows'];
            $classRows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

            foreach ($eleves as $cIdx => $eleve) {
                $dob = $eleve->date_naissance ? Carbon::parse($eleve->date_naissance)->format('d/m/Y') : '—';
                $statut = $eleve->redoublant ? 'Redoublant' : 'Nouveau';
                $statutStyle = $eleve->redoublant ? ExcelExportService::STYLE_BAD : ExcelExportService::STYLE_GOOD;

                $makeRow = fn(int $num) => [
                    ExcelExportService::cell($num, ExcelExportService::STYLE_CELL_INT, 'n'),
                    ExcelExportService::cell($eleve->MATRICULE ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell(mb_strtoupper((string) ($eleve->nom ?? ''), 'UTF-8'), ExcelExportService::STYLE_CELL),
                    ExcelExportService::cell((string) ($eleve->prenom ?? ''), ExcelExportService::STYLE_CELL),
                    ExcelExportService::cell($eleve->sexe ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell($dob, ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell((string) ($eleve->lieu_naissance ?? '—'), ExcelExportService::STYLE_CELL),
                    ExcelExportService::cell($classe->nom, ExcelExportService::STYLE_CELL_CENTER),
                    ExcelExportService::cell($statut, $statutStyle),
                ];

                $globalRows[] = $makeRow($idx++);
                $classRows[] = $makeRow($cIdx + 1);
            }

            if ($classesCollection->count() > 1) {
                $sheets[] = [
                    'name'   => $classe->nom,
                    'rows'   => $classRows,
                    'merges' => $classHeader['merges'],
                ];
            }
        }

        array_unshift($sheets, [
            'name'   => $classesCollection->count() === 1 ? ($classesCollection->first()->nom ?? 'Élèves') : 'Toutes les Classes',
            'rows'   => $globalRows,
            'merges' => $globalMerges,
            'widths' => [1 => 7, 2 => 18, 3 => 22, 4 => 22, 5 => 8, 6 => 16, 7 => 18, 8 => 14, 9 => 14],
        ]);

        return $sheets;
    }

    /**
     * Répertoire officiel du personnel en Excel.
     */
    public static function buildStaffListSheets(iterable $staff, mixed $school): array
    {
        $headers = ['N°', 'Nom & Prénom', 'Fonction / Rôle', 'Email', 'Matières & Classes', 'Statut'];
        $header = ExcelExportService::buildOfficialHeaderRows($school, 'RÉPERTOIRE OFFICIEL DU PERSONNEL', count($headers));
        $rows = $header['rows'];
        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        $roleLabels = [
            'censeur'        => 'Censeur',
            'enseignant'     => 'Enseignant',
            'surveillant'    => 'Surveillant Général',
            'comptable'      => 'Comptable / Économe',
            'vice_principal' => 'Vice-Principal',
        ];

        foreach (collect($staff)->values() as $i => $member) {
            $assignments = '';
            if ($member->role === 'enseignant' && method_exists($member, 'relationLoaded') && $member->relationLoaded('teacherAssignments')) {
                $assignments = $member->teacherAssignments->map(function ($a) {
                    $sub = $a->subject?->nom ?? '';
                    $cls = $a->classe?->nom ?? '';
                    return trim("{$sub}" . ($cls ? " ({$cls})" : ''));
                })->filter()->implode(', ');
            }

            $rows[] = [
                ExcelExportService::cell($i + 1, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell((string) $member->name, ExcelExportService::STYLE_CELL),
                ExcelExportService::cell($roleLabels[$member->role] ?? $member->role, ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((string) ($member->email ?? '—'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell($assignments ?: '—', ExcelExportService::STYLE_CELL),
                ExcelExportService::cell(($member->is_active ?? true) ? 'Actif' : 'Inactif', ExcelExportService::STYLE_CELL_CENTER),
            ];
        }

        return [[
            'name'   => 'Personnel',
            'rows'   => $rows,
            'merges' => $header['merges'],
            'widths' => [1 => 7, 2 => 26, 3 => 20, 4 => 28, 5 => 36, 6 => 12],
        ]];
    }

    /**
     * Feuille d'appel journalière en Excel.
     */
    public static function buildDailyAttendanceSheets(mixed $school, mixed $classe, Carbon $date, string $jour, iterable $slots): array
    {
        $headers = ['N°', 'Matricule', 'Nom & Prénom', 'Sexe'];
        foreach ($slots as $slot) {
            $mat = $slot->matiere->nom ?? 'Cours';
            $headers[] = "{$slot->heure_debut}-{$slot->heure_fin} ({$mat})";
        }
        $headers[] = 'Observations';

        $docTitle = "FEUILLE D'APPEL JOURNALIÈRE — {$classe->nom} — {$jour} " . $date->format('d/m/Y');
        $header = ExcelExportService::buildOfficialHeaderRows($school, $docTitle, count($headers), $classe->annee_academique ?? null);
        $rows = $header['rows'];
        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        $eleves = collect($classe->eleves ?? [])->sortBy('nom')->values();
        foreach ($eleves as $i => $eleve) {
            $r = [
                ExcelExportService::cell($i + 1, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell($eleve->MATRICULE ?? '—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell(mb_strtoupper((string) $eleve->nom, 'UTF-8') . ' ' . $eleve->prenom, ExcelExportService::STYLE_CELL),
                ExcelExportService::cell(($eleve->sexe ?? 'M') === 'F' ? 'F' : 'M', ExcelExportService::STYLE_CELL_CENTER),
            ];
            foreach ($slots as $_) {
                $r[] = ExcelExportService::cell('', ExcelExportService::STYLE_CELL_CENTER);
            }
            $r[] = ExcelExportService::cell('', ExcelExportService::STYLE_CELL);
            $rows[] = $r;
        }

        return [[
            'name'   => "Appel {$classe->nom}",
            'rows'   => $rows,
            'merges' => $header['merges'],
        ]];
    }

    /**
     * État financier & recouvrement en Excel.
     */
    public static function buildEtatFinancierSheets(mixed $school, iterable $eleves, mixed $classe, string $statut): array
    {
        $statutLabels = [
            'tous'         => 'Tous les élèves',
            'non_acquitte' => 'Non acquittés',
            'avance'       => 'Paiement partiel (Avance)',
            'solde'        => 'Soldés (100% réglé)',
        ];
        $classeLabel = $classe ? $classe->nom : 'Toutes les classes';
        $docTitle = "ÉTAT FINANCIER & RECOUVREMENT — {$classeLabel} (" . ($statutLabels[$statut] ?? $statut) . ')';

        $headers = ['N°', 'Matricule', 'Nom', 'Prénom', 'Classe', 'Total Exigible (FCFA)', 'Total Payé (FCFA)', 'Reste à Payer (FCFA)', 'Statut'];
        $header = ExcelExportService::buildOfficialHeaderRows($school, $docTitle, count($headers));
        $rows = $header['rows'];
        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        $totalExigible = 0;
        $totalPaye = 0;
        $totalReste = 0;

        foreach (collect($eleves)->values() as $i => $e) {
            $exig = (int) ($e->total_exigible ?? 0);
            $paye = (int) ($e->total_paye ?? 0);
            $reste = (int) ($e->reste_a_payer ?? max(0, $exig - $paye));

            $totalExigible += $exig;
            $totalPaye += $paye;
            $totalReste += $reste;

            if ($paye > 0 && $reste === 0) {
                $stLabel = 'Soldé';
                $stStyle = ExcelExportService::STYLE_GOOD;
            } elseif ($paye > 0) {
                $stLabel = 'Avance';
                $stStyle = ExcelExportService::STYLE_GROUP;
            } else {
                $stLabel = 'Non Acquitté';
                $stStyle = ExcelExportService::STYLE_BAD;
            }

            $rows[] = [
                ExcelExportService::cell($i + 1, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell((string) ($e->matricule ?? '—'), ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell(mb_strtoupper((string) ($e->nom ?? ''), 'UTF-8'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($e->prenom ?? ''), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($e->classe ?? '—'), ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell($exig, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell($paye, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell($reste, ExcelExportService::STYLE_CELL_INT, 'n'),
                ExcelExportService::cell($stLabel, $stStyle),
            ];
        }

        $rows[] = [
            ExcelExportService::cell('TOTAUX', ExcelExportService::STYLE_TOTAL),
            ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
            ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
            ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
            ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
            ExcelExportService::cell($totalExigible, ExcelExportService::STYLE_TOTAL, 'n'),
            ExcelExportService::cell($totalPaye, ExcelExportService::STYLE_TOTAL, 'n'),
            ExcelExportService::cell($totalReste, ExcelExportService::STYLE_TOTAL, 'n'),
            ExcelExportService::cell('', ExcelExportService::STYLE_TOTAL),
        ];

        return [[
            'name'   => 'État Financier',
            'rows'   => $rows,
            'merges' => $header['merges'],
            'widths' => [1 => 7, 2 => 18, 3 => 20, 4 => 20, 5 => 14, 6 => 20, 7 => 20, 8 => 20, 9 => 15],
        ]];
    }

    /**
     * Journal d'audit & non-répudiation en Excel.
     */
    public static function buildAuditLogsSheets(mixed $school, iterable $logs): array
    {
        $headers = ['Date & Heure', 'Auteur', 'Rôle', 'Catégorie', 'Action', 'Cible', 'Description', 'Adresse IP'];
        $header = ExcelExportService::buildOfficialHeaderRows($school, "JOURNAL D'AUDIT ET DE NON-RÉPUDIATION", count($headers));
        $rows = $header['rows'];
        $rows[] = array_map(fn($h) => ExcelExportService::cell($h, ExcelExportService::STYLE_HEADER), $headers);

        foreach ($logs as $log) {
            $rows[] = [
                ExcelExportService::cell($log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '—', ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((string) ($log->user_name ?? ($log->user?->name ?? 'Système')), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($log->user_role ?? ($log->user?->role ?? '—')), ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((string) ($log->category ?? '—'), ExcelExportService::STYLE_CELL_CENTER),
                ExcelExportService::cell((string) ($log->action ?? '—'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($log->target_label ?? '—'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($log->description ?? '—'), ExcelExportService::STYLE_CELL),
                ExcelExportService::cell((string) ($log->ip_address ?? '—'), ExcelExportService::STYLE_CELL_CENTER),
            ];
        }

        return [[
            'name'   => "Journal d'Audit",
            'rows'   => $rows,
            'merges' => $header['merges'],
            'widths' => [1 => 20, 2 => 22, 3 => 15, 4 => 14, 5 => 22, 6 => 24, 7 => 44, 8 => 16],
        ]];
    }
}
