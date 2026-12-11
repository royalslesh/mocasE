<?php

namespace Tests\Unit;

use App\Services\DocumentLangService;
use Tests\TestCase;

class DocumentLangServiceTest extends TestCase
{
    public function test_detects_anglophone_section_and_class_names(): void
    {
        $this->assertTrue(DocumentLangService::isEnglish('anglophone'));
        $this->assertTrue(DocumentLangService::isEnglish(null, (object) ['nom' => 'Form 2 A', 'section' => null]));
        $this->assertTrue(DocumentLangService::isEnglish(null, (object) ['nom' => 'Class 5', 'section' => null]));
        $this->assertFalse(DocumentLangService::isEnglish('francophone', (object) ['nom' => '3ème A', 'section' => 'francophone']));
    }

    public function test_anglophone_bulletin_and_honor_roll_render_in_english(): void
    {
        $school = (object) [
            'name'        => 'Complexe Scolaire Bilingue Eric et Nathan',
            'region'      => 'ADAMAOUA',
            'departement' => 'VINA',
            'city'        => 'Ngaoundéré',
            'head_title'  => 'Proviseur',
            'theme_color' => 'emerald',
        ];

        $student = (object) [
            'id'        => 10,
            'nom'       => 'John',
            'prenom'    => 'Doe',
            'sexe'      => 'M',
            'MATRICULE' => '26EN001',
            'section'   => 'anglophone',
        ];

        $bulletinHtml = view('pdf.bulletin', [
            'student'         => $student,
            'school'          => $school,
            'sequence'        => 1,
            'classe_info'     => ['nom' => 'Form 1', 'section' => 'anglophone', 'annee_academique' => '2026-2027'],
            'notes'           => [['nom' => 'Mathematics', 'note' => 16.5, 'coef' => 4, 'appreciation' => 'Acquis', 'enseignant_nom' => 'Mr. Smith']],
            'total_coef'      => 4,
            'total_note_coef' => 66,
            'moyenne_eleve'   => 16.5,
            'rang'            => 1,
            'effectif_total'  => 30,
            'mention'         => 'Très Bien',
            'tableau_honneur' => 'OUI',
            'discipline'      => ['absences_justifiees' => 0, 'absences' => 0, 'avertissements' => 0, 'blames' => 0, 'conduite' => 'Bonne'],
        ])->render();

        $this->assertStringContainsString('SEQUENCE 1 REPORT CARD', $bulletinHtml);
        $this->assertStringContainsString('Full Name :', $bulletinHtml);
        $this->assertStringContainsString('Acquired', $bulletinHtml);
        $this->assertStringContainsString('1st', $bulletinHtml);
        $this->assertStringContainsString('The Principal', $bulletinHtml);

        $honorHtml = view('pdf.tableau_honneur', [
            'school' => $school,
            'single' => [
                'student'      => $student,
                'moyenne'      => 17.5,
                'rang'         => 1,
                'total_eleves' => 30,
                'classe'       => (object) ['nom' => 'Form 1', 'section' => 'anglophone'],
                'term_label'   => 'Sequence 1',
            ],
        ])->render();

        $this->assertStringContainsString('HONOR ROLL', $honorHtml);
        $this->assertStringContainsString('1ST IN CLASS — GOLD LAUREATE', $honorHtml);
        $this->assertStringContainsString('Average', $honorHtml);
        $this->assertStringContainsString('The Class Master', $honorHtml);
    }
}
