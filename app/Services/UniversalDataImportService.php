<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Level;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UniversalDataImportService
{
    protected ExcelReaderService $excelReader;

    public function __construct(ExcelReaderService $excelReader)
    {
        $this->excelReader = $excelReader;
    }

    /**
     * Dictionnaire universel des correspondances de colonnes (Synonymes & Alias multilingues)
     */
    protected array $fieldDictionary = [
        'matricule' => [
            'matricule', 'mat', 'id_eleve', 'student_id', 'code', 'num_mat', 'matricule_eleve', 'registration_no', 'reg_no'
        ],
        'nom' => [
            'nom', 'noms', 'lastname', 'last_name', 'surname', 'family_name', 'nom_eleve', 'nom_de_famille'
        ],
        'prenom' => [
            'prenom', 'prenoms', 'firstname', 'first_name', 'given_name', 'prenom_eleve'
        ],
        'nom_complet' => [
            'nom_complet', 'full_name', 'fullname', 'noms_et_prenoms', 'nom_prenom', 'eleve', 'student', 'nom_et_prenom'
        ],
        'sexe' => [
            'sexe', 'gender', 'genre', 'sex'
        ],
        'date_naissance' => [
            'date_naissance', 'date_naiss', 'date_de_naissance', 'birthdate', 'birth_date', 'dob', 'birthday', 'ne_le', 'nee_le'
        ],
        'lieu_naissance' => [
            'lieu_naissance', 'lieu_naiss', 'lieu_de_naissance', 'birthplace', 'birth_place', 'a', 'ne_a'
        ],
        'classe' => [
            'classe', 'classe_nom', 'class', 'classroom', 'grade', 'niveau', 'classe_actuelle', 'salle'
        ],
        'parent_phone' => [
            'parent_phone', 'telephone', 'telephone_parent', 'tel', 'phone', 'contact', 'mobile', 'tel_parent', 'contact_parent', 'cel'
        ],
        'parent_name' => [
            'parent_name', 'nom_parent', 'tuteur', 'nom_tuteur', 'parent', 'guardian', 'father_name', 'mother_name'
        ],
        'adresse' => [
            'adresse', 'address', 'residence', 'quartier', 'ville', 'domicile', 'location'
        ],
        'statut' => [
            'statut', 'status', 'redoublant', 'is_redoublant', 'repeater', 'doublant'
        ]
    ];

    /**
     * Analyse un fichier (Excel, CSV ou SQL) et retourne une structure unifiée
     */
    public function analyzeFile(string $filePath, string $extension): array
    {
        $extension = strtolower($extension);

        if ($extension === 'sql') {
            return $this->analyzeSqlFile($filePath);
        }

        return $this->analyzeSpreadsheetFile($filePath, $extension);
    }

    /**
     * Analyse un fichier SQL (Dump MySQL ou PostgreSQL)
     */
    protected function analyzeSqlFile(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \Exception("Impossible de lire le fichier SQL.");
        }

        $tables = [];
        // Regex pour capturer les tables et les INSERT INTO `table` VALUES (...)
        preg_match_all('/INSERT\s+INTO\s+[`"]?([a-zA-Z0-9_]+)[`"]?\s*(?:\(([^)]+)\))?\s+VALUES\s*([^;]+);/i', $content, $matches, PREG_SET_ORDER);

        $detectedRows = [];
        $detectedType = 'unknown';

        foreach ($matches as $match) {
            $tableName = strtolower($match[1]);
            $rawColumns = !empty($match[2]) ? array_map('trim', explode(',', str_replace(['`', '"'], '', $match[2]))) : [];
            $rawValuesBlock = $match[3];

            // Identifier le type d'entité
            if (str_contains($tableName, 'eleve') || str_contains($tableName, 'student') || str_contains($tableName, 'apprenant')) {
                $detectedType = 'students';
            }

            // Parser les tuples de valeurs: (val1, val2), (val3, val4)
            preg_match_all('/\((.*?)\)(?:,|$)/s', $rawValuesBlock, $tupleMatches);

            foreach ($tupleMatches[1] as $tuple) {
                $values = str_getcsv($tuple, ',', "'");
                $values = array_map(function ($val) {
                    $val = trim($val);
                    if ($val === 'NULL' || $val === 'null') return '';
                    return trim($val, "'\"");
                }, $values);

                if (!empty($rawColumns) && count($rawColumns) === count($values)) {
                    $rowAssoc = array_combine($rawColumns, $values);
                } else {
                    $rowAssoc = $values;
                }
                $detectedRows[] = $rowAssoc;
            }
        }

        if (empty($detectedRows)) {
            throw new \Exception("Aucune donnée exploitable (instruction INSERT INTO) trouvée dans ce fichier SQL.");
        }

        // Déterminer les colonnes à partir du premier enregistrement
        $firstRow = $detectedRows[0];
        $headers = is_array($firstRow) && !is_numeric(key($firstRow)) ? array_keys($firstRow) : array_keys($firstRow);

        $columnMapping = $this->autoMapColumns($headers);

        return [
            'type' => $detectedType !== 'unknown' ? $detectedType : 'students',
            'format' => 'sql',
            'total_rows' => count($detectedRows),
            'headers' => $headers,
            'mapping' => $columnMapping,
            'preview_rows' => array_slice($detectedRows, 0, 5),
            'raw_data' => $detectedRows,
        ];
    }

    /**
     * Analyse un fichier Excel ou CSV
     */
    protected function analyzeSpreadsheetFile(string $filePath, string $extension): array
    {
        $rawRows = $this->excelReader->parseFile($filePath, $extension);
        if (empty($rawRows)) {
            throw new \Exception("Le fichier est vide.");
        }

        $headerRow = $rawRows[0];
        $headers = array_map(function ($col) {
            return trim((string)$col);
        }, $headerRow);

        $columnMapping = $this->autoMapColumns($headers);
        $dataRows = array_slice($rawRows, 1);

        // Convertir les lignes en tableaux associatifs avec les headers
        $formattedRows = [];
        foreach ($dataRows as $row) {
            $assoc = [];
            foreach ($headers as $idx => $h) {
                $assoc[$h] = isset($row[$idx]) ? trim((string)$row[$idx]) : '';
            }
            // Ignorer les lignes totalement vides
            if (!empty(array_filter($assoc))) {
                $formattedRows[] = $assoc;
            }
        }

        return [
            'type' => 'students',
            'format' => $extension,
            'total_rows' => count($formattedRows),
            'headers' => $headers,
            'mapping' => $columnMapping,
            'preview_rows' => array_slice($formattedRows, 0, 5),
            'raw_data' => $formattedRows,
        ];
    }

    /**
     * Algorithme de reconnaissance automatique des colonnes par similarité & alias
     */
    public function autoMapColumns(array $headers): array
    {
        $mapping = [];

        foreach ($headers as $index => $header) {
            $norm = strtolower(trim((string)$header));
            $normClean = preg_replace('/[^a-z0-9]/', '', $norm);

            $matchedField = null;
            $bestScore = 0;

            foreach ($this->fieldDictionary as $targetField => $synonyms) {
                foreach ($synonyms as $syn) {
                    $synClean = preg_replace('/[^a-z0-9]/', '', $syn);

                    if ($normClean === $synClean) {
                        $matchedField = $targetField;
                        $bestScore = 100;
                        break 2;
                    }

                    if (str_contains($normClean, $synClean) || str_contains($synClean, $normClean)) {
                        $score = 80;
                        if ($score > $bestScore) {
                            $bestScore = $score;
                            $matchedField = $targetField;
                        }
                    }
                }
            }

            if ($matchedField && !isset($mapping[$matchedField])) {
                $mapping[$matchedField] = is_string($header) ? $header : $index;
            }
        }

        return $mapping;
    }

    /**
     * Exécute l'importation réelle des données reconnues dans l'école
     */
    public function executeImport(int $schoolId, array $rows, array $mapping, ?int $defaultClasseId = null): array
    {
        $insertedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errors = [];

        // Cache des classes de l'école pour recherche ultra-rapide
        $classesCache = Classe::where('school_id', $schoolId)->get()->keyBy(function ($item) {
            return strtolower(trim($item->nom));
        });

        // Classe par défaut si fournie
        $defaultClasse = $defaultClasseId ? Classe::where('school_id', $schoolId)->find($defaultClasseId) : null;

        DB::beginTransaction();
        try {
            foreach ($rows as $idx => $row) {
                $rowNum = $idx + 2;

                // 1. Extraction Nom / Prénom
                $nom = '';
                $prenom = '';

                if (isset($mapping['nom_complet']) && !empty($row[$mapping['nom_complet']])) {
                    $parts = preg_split('/\s+/', trim($row[$mapping['nom_complet']]), 2);
                    $nom = strtoupper($parts[0] ?? '');
                    $prenom = $parts[1] ?? '';
                } else {
                    $nom = isset($mapping['nom']) && isset($row[$mapping['nom']]) ? strtoupper(trim($row[$mapping['nom']])) : '';
                    $prenom = isset($mapping['prenom']) && isset($row[$mapping['prenom']]) ? trim($row[$mapping['prenom']]) : '';
                }

                if (empty($nom)) {
                    $skippedCount++;
                    continue;
                }

                // 2. Extraction Sexe
                $rawSexe = isset($mapping['sexe']) && isset($row[$mapping['sexe']]) ? strtoupper(trim($row[$mapping['sexe']])) : 'M';
                $sexe = (str_starts_with($rawSexe, 'F') || str_contains($rawSexe, 'FEM') || str_contains($rawSexe, 'FIL')) ? 'F' : 'M';

                // 3. Extraction Date et Lieu de naissance
                $rawDate = isset($mapping['date_naissance']) && isset($row[$mapping['date_naissance']]) ? trim($row[$mapping['date_naissance']]) : '';
                $dateNaissance = $this->parseDate($rawDate);
                $lieuNaissance = isset($mapping['lieu_naissance']) && isset($row[$mapping['lieu_naissance']]) && !empty($row[$mapping['lieu_naissance']])
                    ? trim($row[$mapping['lieu_naissance']])
                    : 'Non renseigné';

                // 4. Détection ou assignation de la Classe
                $targetClasse = $defaultClasse;
                if (isset($mapping['classe']) && !empty($row[$mapping['classe']])) {
                    $classeName = trim($row[$mapping['classe']]);
                    $normClasse = strtolower($classeName);

                    if (isset($classesCache[$normClasse])) {
                        $targetClasse = $classesCache[$normClasse];
                    } else {
                        // Création automatique de la classe si elle n'existe pas encore !
                        $targetClasse = Classe::create([
                            'nom' => $classeName,
                            'school_id' => $schoolId,
                            'section' => 'Francophone',
                        ]);
                        $classesCache[$normClasse] = $targetClasse;
                    }
                }

                if (!$targetClasse) {
                    // Si aucune classe n'est trouvée ni précisée, créer une classe d'accueil
                    $defaultName = 'Classe Générale';
                    if (!isset($classesCache[strtolower($defaultName)])) {
                        $targetClasse = Classe::create([
                            'nom' => $defaultName,
                            'school_id' => $schoolId,
                        ]);
                        $classesCache[strtolower($defaultName)] = $targetClasse;
                    } else {
                        $targetClasse = $classesCache[strtolower($defaultName)];
                    }
                }

                // 5. Matricule
                $rawMatricule = isset($mapping['matricule']) && isset($row[$mapping['matricule']]) ? strtoupper(trim($row[$mapping['matricule']])) : '';
                $matricule = !empty($rawMatricule) ? $rawMatricule : $this->generateMatricule($schoolId);

                // 6. Informations Parents & Adresse
                $parentPhone = isset($mapping['parent_phone']) && isset($row[$mapping['parent_phone']]) ? trim($row[$mapping['parent_phone']]) : 'Non renseigné';
                $parentName = isset($mapping['parent_name']) && isset($row[$mapping['parent_name']]) ? trim($row[$mapping['parent_name']]) : null;
                $adresse = isset($mapping['adresse']) && isset($row[$mapping['adresse']]) ? trim($row[$mapping['adresse']]) : null;

                // 7. Statut & Redoublant
                $rawStatut = isset($mapping['statut']) && isset($row[$mapping['statut']]) ? strtolower(trim($row[$mapping['statut']])) : 'nouveau';
                $isRedoublant = (str_contains($rawStatut, 'redoub') || $rawStatut === '1' || $rawStatut === 'r') ? 1 : 0;
                $statut = $isRedoublant ? 'redoublant' : 'nouveau';

                // Vérification doublon élève par matricule ou nom/prénom dans l'école
                $existingEleve = Eleve::where('school_id', $schoolId)
                    ->where(function ($q) use ($matricule, $nom, $prenom) {
                        $q->where('MATRICULE', $matricule)
                          ->orWhere(function ($q2) use ($nom, $prenom) {
                              $q2->where('nom', $nom)->where('prenom', $prenom);
                          });
                    })->first();

                if ($existingEleve) {
                    $existingEleve->update([
                        'sexe' => $sexe,
                        'date_naissance' => $dateNaissance,
                        'lieu_naissance' => $lieuNaissance,
                        'parent_phone' => !empty($parentPhone) && $parentPhone !== 'Non renseigné' ? $parentPhone : $existingEleve->parent_phone,
                        'parent_name' => $parentName ?: $existingEleve->parent_name,
                        'adresse' => $adresse ?: $existingEleve->adresse,
                        'classe_id' => $targetClasse->id,
                        'classe' => $targetClasse->nom,
                        'statut' => $statut,
                        'is_redoublant' => $isRedoublant,
                    ]);
                    $updatedCount++;
                } else {
                    Eleve::create([
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'sexe' => $sexe,
                        'date_naissance' => $dateNaissance,
                        'lieu_naissance' => $lieuNaissance,
                        'parent_phone' => $parentPhone,
                        'parent_name' => $parentName,
                        'adresse' => $adresse,
                        'statut' => $statut,
                        'is_redoublant' => $isRedoublant,
                        'classe_id' => $targetClasse->id,
                        'classe' => $targetClasse->nom,
                        'school_id' => $schoolId,
                        'MATRICULE' => $matricule,
                    ]);
                    $insertedCount++;
                }
            }

            DB::commit();

            return [
                'success' => true,
                'inserted' => $insertedCount,
                'updated' => $updatedCount,
                'skipped' => $skippedCount,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function parseDate(?string $raw): string
    {
        if (empty($raw)) return '2010-01-01';

        if (is_numeric($raw) && (float)$raw > 10000 && (float)$raw < 60000) {
            return date('Y-m-d', (int)((((float)$raw) - 25569) * 86400));
        }

        $formats = ['d/m/Y', 'Y-m-d', 'd-m-Y', 'd.m.Y', 'm/d/Y', 'Y/m/d'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $raw);
                if ($dt && $dt->year >= 1970 && $dt->year <= date('Y')) {
                    return $dt->toDateString();
                }
            } catch (\Throwable $e) {}
        }

        return '2010-01-01';
    }

    protected function generateMatricule(int $schoolId): string
    {
        $year = date('Y');
        $prefix = 'MC-' . str_pad((string)$schoolId, 3, '0', STR_PAD_LEFT) . '-' . $year . '-';

        $lastMatricule = Eleve::where('school_id', $schoolId)
            ->where('MATRICULE', 'LIKE', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(MATRICULE, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
            ->value('MATRICULE');

        $nextNumber = $lastMatricule ? ((int)substr($lastMatricule, strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string)$nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
