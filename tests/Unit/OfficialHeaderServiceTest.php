<?php

namespace Tests\Unit;

use App\Services\OfficialHeaderService;
use Tests\TestCase;

class OfficialHeaderServiceTest extends TestCase
{
    public function test_formats_eric_et_nathan_exemplar_header_accurately(): void
    {
        $school = [
            'name'          => 'Complexe Scolaire Bilingue Eric et Nathan',
            'region'        => 'Adamaoua',
            'departement'   => 'Vina',
            'city'          => 'Ngaoundéré',
            'contacts'      => '690383200 / 676267819',
            'academic_year' => '2026-2027',
            'code'          => '2JJ2GBSD114073124',
        ];

        $header = OfficialHeaderService::build($school);

        $this->assertSame('COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN', $header['school_name_fr']);
        $this->assertSame('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $header['school_name_en']);
        $this->assertSame("DE L'ADAMAOUA", $header['region_fr']);
        $this->assertSame('ADAMAWA', $header['region_en']);
        $this->assertSame('DE LA VINA', $header['dept_fr']);
        $this->assertSame('VINA', $header['dept_en']);
        $this->assertSame('690383200 / 676267819', $header['contacts']);
        $this->assertSame('2026-2027', $header['academic_year']);
        $this->assertSame('2JJ2GBSD114073124', $header['code']);
    }

    public function test_normalizes_prefixed_region_and_department_inputs(): void
    {
        $school = (object) [
            'name'          => 'Lycée Bilingue de Yaoundé',
            'region'        => 'RÉGION DU CENTRE',
            'departement'   => 'DÉPARTEMENT DU MFOUNDI',
            'city'          => 'Yaoundé',
            'academic_year' => '2025-2026',
        ];

        $header = OfficialHeaderService::build($school);

        $this->assertSame('DU CENTRE', $header['region_fr']);
        $this->assertSame('CENTRE', $header['region_en']);
        $this->assertSame('DU MFOUNDI', $header['dept_fr']);
        $this->assertSame('MFOUNDI', $header['dept_en']);
        $this->assertSame('GOVERNMENT BILINGUAL HIGH SCHOOL YAOUNDÉ', $header['school_name_en']);
    }

    public function test_infers_region_and_department_from_city_when_missing(): void
    {
        $school = [
            'name' => 'Collège Bilingue Horizon',
            'city' => 'Ngaoundéré',
        ];

        $header = OfficialHeaderService::build($school, '2026-2027');

        $this->assertSame("DE L'ADAMAOUA", $header['region_fr']);
        $this->assertSame('ADAMAWA', $header['region_en']);
        $this->assertSame('DE LA VINA', $header['dept_fr']);
        $this->assertSame('VINA', $header['dept_en']);
        $this->assertSame('HORIZON BILINGUAL COLLEGE', $header['school_name_en']);
        $this->assertSame('2026-2027', $header['academic_year']);
    }

    public function test_bilingual_header_blade_renders_french_left_and_english_right(): void
    {
        $html = html_entity_decode(view('partials.bilingual-school-header', [
            'school' => [
                'name'          => 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN',
                'region'        => 'ADAMAOUA',
                'departement'   => 'VINA',
                'contacts'      => '690383200 / 676267819',
                'academic_year' => '2026-2027',
                'code'          => '2JJ2GBSD114073124',
            ],
        ])->render(), ENT_QUOTES, 'UTF-8');

        $frPos = strpos($html, 'RÉPUBLIQUE DU CAMEROUN');
        $enPos = strpos($html, 'REPUBLIC OF CAMEROON');

        $this->assertNotFalse($frPos);
        $this->assertNotFalse($enPos);
        $this->assertLessThan($enPos, $frPos, 'French column must appear on the left before the English column.');
        $this->assertStringContainsString("DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES<br>DE L'ADAMAOUA", $html);
        $this->assertStringContainsString('DÉLÉGATION DÉPARTEMENTALE DE LA VINA', $html);
        $this->assertStringContainsString('REGIONAL DELEGATION OF SECONDARY EDUCATION OF<br>ADAMAWA', $html);
        $this->assertStringContainsString('DIVISIONAL DELEGATION OF VINA', $html);
        $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $html);
        $this->assertStringContainsString('Matricule : 2JJ2GBSD114073124', $html);
    }

    public function test_auto_completes_eric_et_nathan_fields_and_fixes_typo(): void
    {
        $header = OfficialHeaderService::build([
            'name' => 'COMPLEXE SCOLQIRE BILINGUE ERIC ET NATHAN',
        ]);

        $this->assertSame('COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN', $header['school_name_fr']);
        $this->assertSame('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $header['school_name_en']);
        $this->assertSame("DE L'ADAMAOUA", $header['region_fr']);
        $this->assertSame('ADAMAWA', $header['region_en']);
        $this->assertSame('DE LA VINA', $header['dept_fr']);
        $this->assertSame('VINA', $header['dept_en']);
        $this->assertSame('2JJ2GBSD114073124', $header['code']);
        $this->assertSame('690383200 / 676267819', $header['contacts']);
    }

    public function test_bulletin_views_render_with_updated_header(): void
    {
        $baseData = [
            'student' => (object) [
                'nom' => 'ABDOUL',
                'prenom' => 'Moussa',
                'MATRICULE' => 'EL-2026-001',
                'sexe' => 'M',
                'date_naissance' => '2012-05-14',
                'lieu_naissance' => 'Ngaoundéré',
                'adresse' => '690000000',
            ],
            'school' => [
                'name'          => 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN',
                'region'        => 'ADAMAOUA',
                'departement'   => 'VINA',
                'contacts'      => '690383200 / 676267819',
                'academic_year' => '2026-2027',
                'code'          => '2JJ2GBSD114073124',
            ],
            'classe_info' => [
                'nom' => '5è',
                'section' => 'FR',
                'annee_academique' => '2026-2027',
            ],
            'notes' => [],
            'groupes' => [],
            'total_coef' => 0,
            'total_note_coef' => 0,
            'moyenne_eleve' => null,
            'moyenne_premier' => null,
            'moyenne_dernier' => null,
            'moyenne_classe' => null,
            'rang' => null,
            'effectif_total' => 0,
            'taux_reussite' => 0,
            'discipline' => ['absences' => 0, 'retards' => 0, 'avertissements' => 0, 'blames' => 0, 'exclusions' => 0, 'conduite' => 'Bonne'],
            'sequence' => 1,
            'trimestre' => 1,
        ];

        $seqHtml = view('pdf.bulletin', $baseData)->render();
        $trimHtml = view('pdf.bulletin_trimestre', $baseData)->render();

        $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $seqHtml);
        $this->assertStringContainsString('Matricule : 2JJ2GBSD114073124', $seqHtml);
        $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $trimHtml);
        $this->assertStringContainsString('Matricule : 2JJ2GBSD114073124', $trimHtml);

        $officialHeaderHtml = html_entity_decode(view('partials.official-header', [
            'school'        => $baseData['school'],
            'documentTitle' => 'LISTE OFFICIELLE',
        ])->render(), ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $officialHeaderHtml);
        $this->assertStringContainsString('Matricule : 2JJ2GBSD114073124', $officialHeaderHtml);

        $classBulletinsHtml = html_entity_decode(view('pdf.class_bulletins', [
            'reports'     => [$baseData],
            'classe'      => (object) ['nom' => '5è', 'section' => 'FR', 'annee_academique' => '2026-2027'],
            'school'      => (object) $baseData['school'],
            'sequence'    => 1,
            'trimestre'   => 1,
            'isTrimestre' => false,
        ])->render(), ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('ERIC AND NATHAN BILINGUAL SCHOOL COMPLEX', $classBulletinsHtml);
        $this->assertStringContainsString('Matricule : 2JJ2GBSD114073124', $classBulletinsHtml);
        $this->assertStringNotContainsString('Le P. Principal', $classBulletinsHtml);
    }

    public function test_id_cards_and_tableau_honneur_render_accurately_with_single_principal_signature(): void
    {
        $school = (object) [
            'name'          => 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN',
            'region'        => 'ADAMAOUA',
            'departement'   => 'VINA',
            'city'          => 'Ngaoundéré',
            'contacts'      => '690383200 / 676267819',
            'academic_year' => '2026-2027',
            'code'          => '2JJ2GBSD114073124',
            'head_title'    => 'Principal',
        ];

        $student = (object) [
            'nom'            => 'ABDOUL',
            'prenom'         => 'Moussa',
            'MATRICULE'      => 'EL-2026-001',
            'sexe'           => 'M',
            'date_naissance' => '2012-05-14',
            'lieu_naissance' => 'Ngaoundéré',
            'parent_phone'   => '699112233',
            'redoublant'     => true,
            'classe'         => (object) ['nom' => '5è', 'section' => 'fr'],
        ];

        $idCardsHtml = html_entity_decode(view('exports.id-cards', [
            'students' => collect([$student]),
            'school'   => $school,
        ])->render(), ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('14/05/2012 à Ngaoundéré', $idCardsHtml);
        $this->assertStringContainsString('Masculin', $idCardsHtml);
        $this->assertStringContainsString('699112233', $idCardsHtml);
        $this->assertStringContainsString('Le Principal', $idCardsHtml);
        $this->assertStringNotContainsString('Redoublant', $idCardsHtml);

        $honorHtml = html_entity_decode(view('pdf.tableau_honneur', [
            'school' => $school,
            'single' => [
                'student'      => $student,
                'moyenne'      => 15.5,
                'rang'         => 2,
                'total_eleves' => 40,
                'classe'       => (object) ['nom' => '5è'],
                'term_label'   => 'Séquence 1',
            ],
        ])->render(), ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString("TABLEAU D'HONNEUR", $honorHtml);
        $this->assertStringContainsString('Fait à Ngaoundéré', $honorHtml);
        $this->assertStringContainsString('Le Principal', $honorHtml);
        $this->assertStringNotContainsString('Le Professeur Principal', $honorHtml);
    }
}
