<?php

namespace Tests\Unit;

use App\Services\DocumentExcelExporter;
use App\Services\ExcelExportService;
use App\Services\ExcelReaderService;
use Carbon\Carbon;
use Tests\TestCase;
use ZipArchive;

class ExcelExportServiceTest extends TestCase
{
    private function sampleSchool(): array
    {
        return [
            'name'          => 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN',
            'region'        => 'ADAMAOUA',
            'departement'   => 'VINA',
            'city'          => 'Ngaoundéré',
            'contacts'      => '690383200 / 676267819',
            'academic_year' => '2026-2027',
            'code'          => '2JJ2GBSD114073124',
        ];
    }

    public function test_generates_valid_multi_sheet_xlsx_readable_by_excel_reader(): void
    {
        $exporter = new ExcelExportService();
        $reader = new ExcelReaderService();

        $path = $exporter->generateXlsx([
            [
                'name' => 'Feuille:Un/Test*PlusDe31CaracteresIci',
                'rows' => [
                    [
                        ExcelExportService::cell('Nom', ExcelExportService::STYLE_HEADER),
                        ExcelExportService::cell('Note', ExcelExportService::STYLE_HEADER),
                    ],
                    [
                        ExcelExportService::cell('ABDOUL Moussa', ExcelExportService::STYLE_CELL),
                        ExcelExportService::cell(15.5, ExcelExportService::STYLE_CELL_DECIMAL, 'n'),
                    ],
                ],
            ],
            [
                'name' => 'Feuille:Un/Test*PlusDe31CaracteresIci',
                'rows' => [
                    [ExcelExportService::cell('Deuxième onglet', ExcelExportService::STYLE_TITLE)],
                ],
            ],
        ]);

        try {
            $this->assertFileExists($path);

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
            $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
            $this->assertNotFalse($zip->locateName('xl/styles.xml'));
            $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
            $this->assertNotFalse($zip->locateName('xl/worksheets/sheet2.xml'));
            $zip->close();

            $parsed = $reader->parseXlsx($path);
            $this->assertSame(['Nom', 'Note'], $parsed[0]);
            $this->assertSame(['ABDOUL Moussa', '15.5'], $parsed[1]);
        } finally {
            @unlink($path);
        }
    }

    public function test_all_document_builders_produce_valid_xlsx_workbooks(): void
    {
        $school = $this->sampleSchool();
        $exporter = new ExcelExportService();
        $reader = new ExcelReaderService();

        $student = (object) [
            'nom'            => 'ABDOUL',
            'prenom'         => 'Moussa',
            'MATRICULE'      => 'EL-2026-001',
            'sexe'           => 'M',
            'date_naissance' => '2012-05-14',
            'lieu_naissance' => 'Ngaoundéré',
            'adresse'        => '690000000',
            'redoublant'     => false,
        ];

        $seqReport = [
            'sequence'        => 1,
            'is_trimestriel'  => false,
            'school'          => $school,
            'classe_info'     => ['nom' => '5è', 'section' => 'FR', 'annee_academique' => '2026-2027'],
            'prof_principal'  => ['name' => 'M. NGUIEBE'],
            'effectif_total'  => 45,
            'rang'            => 3,
            'moyenne_eleve'   => 14.5,
            'moyenne_premier' => 16.2,
            'moyenne_dernier' => 7.4,
            'moyenne_classe'  => 11.8,
            'taux_reussite'   => 78.0,
            'mention'         => 'Bien',
            'tableau_honneur' => 'OUI',
            'total_coef'      => 4,
            'total_note_coef' => 58,
            'groupes'         => [
                1 => [
                    'nom'             => 'Premier groupe',
                    'total_coef'      => 4,
                    'total_note_coef' => 58,
                    'moyenne'         => 14.5,
                    'matieres'        => [
                        [
                            'nom'            => 'Mathématiques',
                            'note'           => 14.5,
                            'coef'           => 4,
                            'note_coef'      => 58,
                            'appreciation'   => 'En cours d\'acquisition',
                            'enseignant_nom' => 'M. KAMGA',
                        ],
                    ],
                ],
            ],
            'discipline'      => ['absences' => 2, 'retards' => 1, 'avertissements' => 0, 'blames' => 0, 'exclusions' => 0, 'conduite' => 'Bonne'],
            'student'         => $student,
        ];

        $trimReport = array_merge($seqReport, [
            'is_trimestriel' => true,
            'trimestre'      => 1,
        ]);
        $trimReport['groupes'][1]['matieres'][0]['note_seq1'] = 14.0;
        $trimReport['groupes'][1]['matieres'][0]['note_seq2'] = 15.0;

        $classe = (object) [
            'nom'              => '5è',
            'section'          => 'FR',
            'annee_academique' => '2026-2027',
            'eleves'           => collect([$student]),
        ];

        $workbooks = [
            'bulletin_seq'   => [DocumentExcelExporter::buildStudentBulletinSheet($seqReport, $student)],
            'bulletin_trim'  => [DocumentExcelExporter::buildStudentBulletinSheet($trimReport, $student)],
            'class_bulletin' => DocumentExcelExporter::buildClassBulletinsWorkbook([$seqReport], $classe, $school, false, 1),
            'pv_delib'       => DocumentExcelExporter::buildPvDeliberationSheets([
                'classe'         => $classe,
                'school'         => $school,
                'matieres'       => [['id' => 1, 'nom' => 'Mathématiques', 'code' => 'MATH', 'coef' => 4]],
                'lignes'         => [[
                    'rang'         => 1,
                    'eleve'        => $student,
                    'notes'        => [1 => ['note' => 14.5, 'point' => 58]],
                    'total_coef'   => 4,
                    'total_points' => 58,
                    'moyenne'      => 14.5,
                    'mention'      => 'Bien',
                    'decision'     => "Tableau d'Honneur",
                ]],
                'stats'          => ['effectif_total' => 1, 'moyenne_classe' => 14.5, 'taux_reussite' => 100],
                'titre_periode'  => 'SÉQUENCE 1',
                'prof_principal' => (object) ['name' => 'M. NGUIEBE'],
            ]),
            'students'       => DocumentExcelExporter::buildStudentListSheets(collect([$classe]), $school, 'tous'),
            'staff'          => DocumentExcelExporter::buildStaffListSheets(collect([(object) [
                'name'      => 'M. KAMGA',
                'role'      => 'enseignant',
                'email'     => 'kamga@school.cm',
                'is_active' => true,
            ]]), $school),
            'attendance'     => DocumentExcelExporter::buildDailyAttendanceSheets($school, $classe, Carbon::parse('2026-12-01'), 'Mardi', collect([
                (object) ['heure_debut' => '07:30', 'heure_fin' => '08:30', 'matiere' => (object) ['nom' => 'Maths']],
            ])),
            'etat_financier' => DocumentExcelExporter::buildEtatFinancierSheets($school, collect([(object) [
                'matricule'      => 'EL-2026-001',
                'nom'            => 'ABDOUL',
                'prenom'         => 'Moussa',
                'classe'         => '5è',
                'total_exigible' => 100000,
                'total_paye'     => 60000,
                'reste_a_payer'  => 40000,
            ]]), $classe, 'tous'),
            'audit'          => DocumentExcelExporter::buildAuditLogsSheets($school, collect([(object) [
                'created_at'   => Carbon::parse('2026-12-01 09:00:00'),
                'user_name'    => 'Proviseur',
                'user_role'    => 'proviseur',
                'category'     => 'notes',
                'action'       => 'grade.update',
                'target_label' => 'EL-2026-001',
                'description'  => 'Modification note',
                'ip_address'   => '127.0.0.1',
            ]])),
        ];

        foreach ($workbooks as $label => $sheets) {
            $path = $exporter->generateXlsx($sheets);
            try {
                $rows = $reader->parseXlsx($path);
                $this->assertNotEmpty($rows, "Workbook {$label} should have parsed rows");
                $flattened = json_encode($rows, JSON_UNESCAPED_UNICODE);
                $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $flattened, "Workbook {$label} must include bilingual header");
                $this->assertStringContainsString('2JJ2GBSD114073124', $flattened, "Workbook {$label} must include school matricule");
            } finally {
                @unlink($path);
            }
        }
    }
}
