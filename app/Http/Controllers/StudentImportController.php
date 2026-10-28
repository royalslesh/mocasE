<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Level;
use App\Services\ExcelReaderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentImportController extends Controller
{
    protected ExcelReaderService $reader;

    public function __construct(ExcelReaderService $reader)
    {
        $this->reader = $reader;
    }

    private function getActiveSchoolId(Request $request): int
    {
        if ($request->user()->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $request->user()->school_id;
    }

    /**
     * Affichage du formulaire d'importation par classe
     */
    public function showImport(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);
        $user = $request->user();

        $classesQuery = Classe::where('school_id', $schoolId)->with('level');

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            $classesQuery->whereIn('level_id', $managedLevelIds);
        }

        $classes = $classesQuery->orderBy('nom')->get();

        return Inertia::render('Students/Import', [
            'classes' => $classes,
            'preselectedClassId' => $request->query('classe_id'),
        ]);
    }

    /**
     * Téléchargement du modèle de fichier compatible Excel (CSV UTF-8 avec séparateur point-virgule)
     */
    public function downloadTemplate()
    {
        $headers = [
            'MATRICULE',
            'NOM',
            'PRENOM',
            'SEXE',
            'DATE_NAISSANCE',
            'LIEU_NAISSANCE',
            'TELEPHONE_PARENT',
            'NOM_PARENT',
            'ADRESSE',
            'STATUT',
        ];

        $rows = [
            ['', 'DUPONT', 'Marie', 'F', '15/03/2012', 'Yaoundé', '699000001', 'Paul Dupont', 'Bastos', 'nouveau'],
            ['', 'MBARGA', 'Jean', 'M', '22/07/2011', 'Douala', '677000002', 'Marie Mbarga', 'Akwa', 'nouveau'],
            ['', 'BELLO', '', 'M', '', '', '', '', '', 'nouveau'],
        ];

        $filename = 'modele_import_eleves.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 pour ouverture directe et propre dans Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($handle, $row, ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Traitement de l'importation par classe
     */
    public function processImport(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);
        $user = $request->user();

        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'file' => 'required|file|max:10240', // 10MB
        ]);

        $classe = Classe::where('school_id', $schoolId)->findOrFail($request->classe_id);

        if ($user->role === 'censeur') {
            $managedLevelIds = Level::where('censeur_id', $user->id)->pluck('id');
            if (!$managedLevelIds->contains($classe->level_id)) {
                return back()->with('error', "Sécurité : Vous n'avez pas l'autorisation de gérer cette classe.");
            }
        }

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        try {
            $rawRows = $this->reader->parseFile($file->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()->with('error', "Impossible de lire le fichier : " . $e->getMessage());
        }

        if (empty($rawRows)) {
            return back()->with('error', "Le fichier importé est vide ou illisible.");
        }

        // Identifier les colonnes
        $headerRow = $rawRows[0];
        $columnMap = $this->mapHeaders($headerRow);

        $hasHeader = !empty(array_filter($columnMap));
        $dataRows = $hasHeader ? array_slice($rawRows, 1) : $rawRows;

        if (empty($dataRows)) {
            return back()->with('error', "Le fichier ne contient aucune donnée d'élèves.");
        }

        $insertedCount = 0;
        $skippedCount = 0;
        $warnings = [];

        DB::transaction(function () use (
            $dataRows,
            $columnMap,
            $classe,
            $schoolId,
            &$insertedCount,
            &$skippedCount,
            &$warnings
        ) {
            foreach ($dataRows as $index => $row) {
                $lineNum = $index + 2;

                // Extraire selon la map ou les index par défaut
                $nom = strtoupper(trim((string) $this->extractCell($row, $columnMap, 'nom', 1)));

                // Si pas de nom sur cette ligne, ignorer
                if (empty($nom)) {
                    $skippedCount++;
                    continue;
                }

                $prenom = trim((string) $this->extractCell($row, $columnMap, 'prenom', 2));
                $rawSexe = strtoupper(trim((string) $this->extractCell($row, $columnMap, 'sexe', 3)));
                $sexe = 'M';
                if ($rawSexe === 'F' || str_starts_with($rawSexe, 'FEM') || str_starts_with($rawSexe, 'FIL')) {
                    $sexe = 'F';
                }

                $rawDate = trim((string) $this->extractCell($row, $columnMap, 'date_naissance', 4));
                $dateNaissance = $this->parseBirthDate($rawDate);

                $rawLieu = trim((string) $this->extractCell($row, $columnMap, 'lieu_naissance', 5));
                $lieuNaissance = !empty($rawLieu) ? $rawLieu : 'Non renseigné';

                $rawPhone = trim((string) $this->extractCell($row, $columnMap, 'parent_phone', 6));
                $parentPhone = !empty($rawPhone) ? $rawPhone : 'Non renseigné';

                $parentName = trim((string) $this->extractCell($row, $columnMap, 'parent_name', 7));
                $adresse = trim((string) $this->extractCell($row, $columnMap, 'adresse', 8));

                $rawStatut = strtolower(trim((string) $this->extractCell($row, $columnMap, 'statut', 9)));
                $isRedoublant = 0;
                $statut = 'nouveau';
                if (str_contains($rawStatut, 'redoubl') || $rawStatut === 'r') {
                    $statut = 'redoublant';
                    $isRedoublant = 1;
                }

                // Traitement du matricule
                $rawMatricule = strtoupper(trim((string) $this->extractCell($row, $columnMap, 'matricule', 0)));
                $matricule = $rawMatricule;

                if (empty($matricule)) {
                    $matricule = $this->generateMatricule($schoolId);
                } else {
                    // Si le matricule existe déjà dans l'école, on en génère un nouveau pour éviter le blocage
                    $exists = Eleve::where('school_id', $schoolId)->where('MATRICULE', $matricule)->exists();
                    if ($exists) {
                        $matricule = $this->generateMatricule($schoolId);
                        $warnings[] = "Ligne {$lineNum} ({$nom}) : Matricule {$rawMatricule} déjà existant. Nouveau matricule assigné : {$matricule}.";
                    }
                }

                Eleve::create([
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'sexe' => $sexe,
                    'date_naissance' => $dateNaissance,
                    'lieu_naissance' => $lieuNaissance,
                    'parent_phone' => $parentPhone,
                    'parent_name' => !empty($parentName) ? $parentName : null,
                    'adresse' => !empty($adresse) ? $adresse : null,
                    'statut' => $statut,
                    'is_redoublant' => $isRedoublant,
                    'classe_id' => $classe->id,
                    'classe' => $classe->nom,
                    'section' => $classe->section ?? 'Francophone',
                    'school_id' => $schoolId,
                    'MATRICULE' => $matricule,
                ]);

                $insertedCount++;
            }
        });

        $message = "Succès : {$insertedCount} élève(s) ont été inscrits dans la classe « {$classe->nom} » !";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} ligne(s) vide(s) ignorée(s))";
        }

        return redirect()->route('students.index', ['classe_id' => $classe->id])
            ->with('success', $message)
            ->with('import_warnings', $warnings);
    }

    private function extractCell(array $row, array $map, string $key, int $fallbackIndex): string
    {
        if (isset($map[$key]) && isset($row[$map[$key]])) {
            return (string) $row[$map[$key]];
        }
        return isset($row[$fallbackIndex]) ? (string) $row[$fallbackIndex] : '';
    }

    private function mapHeaders(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $colName) {
            $norm = strtolower(trim((string) $colName));
            $norm = str_replace([' ', '_', '-', '.', '’', '\''], '', $norm);

            if (str_contains($norm, 'matricule') || $norm === 'mat') {
                $map['matricule'] = $index;
            } elseif ($norm === 'nom' || str_contains($norm, 'lastname') || str_contains($norm, 'surname')) {
                $map['nom'] = $index;
            } elseif (str_contains($norm, 'prenom') || str_contains($norm, 'firstname')) {
                $map['prenom'] = $index;
            } elseif (str_contains($norm, 'sexe') || str_contains($norm, 'gender') || str_contains($norm, 'genre')) {
                $map['sexe'] = $index;
            } elseif (str_contains($norm, 'naissance') && (str_contains($norm, 'date') || str_contains($norm, 'ne'))) {
                $map['date_naissance'] = $index;
            } elseif (str_contains($norm, 'date') || str_contains($norm, 'birthday') || str_contains($norm, 'dob')) {
                $map['date_naissance'] = $index;
            } elseif (str_contains($norm, 'lieu') || str_contains($norm, 'place')) {
                $map['lieu_naissance'] = $index;
            } elseif (str_contains($norm, 'tel') || str_contains($norm, 'phone') || str_contains($norm, 'contact')) {
                $map['parent_phone'] = $index;
            } elseif (str_contains($norm, 'parent') || str_contains($norm, 'tuteur')) {
                $map['parent_name'] = $index;
            } elseif (str_contains($norm, 'adresse') || str_contains($norm, 'residence') || str_contains($norm, 'quartier')) {
                $map['adresse'] = $index;
            } elseif (str_contains($norm, 'statut') || str_contains($norm, 'status') || str_contains($norm, 'redoublant')) {
                $map['statut'] = $index;
            }
        }
        return $map;
    }

    private function parseBirthDate(?string $raw): ?string
    {
        if (empty($raw)) {
            return '2010-01-01'; // Valeur par défaut sûre
        }

        // Si format Excel numeric serial (ex: 41250)
        if (is_numeric($raw) && (float) $raw > 10000 && (float) $raw < 60000) {
            // Excel day count starting from 1899-12-30
            $unixTime = ((float) $raw - 25569) * 86400;
            return date('Y-m-d', (int) $unixTime);
        }

        // Formats de date courants
        $formats = ['d/m/Y', 'Y-m-d', 'd-m-Y', 'd.m.Y', 'm/d/Y'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $raw);
                if ($dt && $dt->year >= 1970 && $dt->year <= date('Y')) {
                    return $dt->toDateString();
                }
            } catch (\Throwable $e) {
                // Continue trying
            }
        }

        return '2010-01-01';
    }

    private function generateMatricule(int $schoolId): string
    {
        $year = date('Y');
        $prefix = 'MC-' . str_pad((string) $schoolId, 3, '0', STR_PAD_LEFT) . '-' . $year . '-';

        $lastMatricule = Eleve::where('school_id', $schoolId)
            ->where('MATRICULE', 'LIKE', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(MATRICULE, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
            ->value('MATRICULE');

        if ($lastMatricule) {
            $lastNumber = (int) substr($lastMatricule, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
