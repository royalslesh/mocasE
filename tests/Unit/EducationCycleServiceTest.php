<?php

namespace Tests\Unit;

use App\Services\EducationCycleService;
use App\Services\OfficialHeaderService;
use Tests\TestCase;

class EducationCycleServiceTest extends TestCase
{
    public function test_detects_cameroon_education_cycles_accurately(): void
    {
        $this->assertSame('maternelle', EducationCycleService::detectCycle('Petite Section'));
        $this->assertSame('maternelle', EducationCycleService::detectCycle('Nursery 2'));
        $this->assertSame('primaire', EducationCycleService::detectCycle('SIL'));
        $this->assertSame('primaire', EducationCycleService::detectCycle('CM2'));
        $this->assertSame('primaire', EducationCycleService::detectCycle('Class 5'));
        $this->assertSame('secondaire', EducationCycleService::detectCycle('3ème A'));
    }

    public function test_preset_levels_cover_maternelle_and_primaire_bilingually(): void
    {
        $matFr = EducationCycleService::getPresetLevels('maternelle', 'francophone');
        $matEn = EducationCycleService::getPresetLevels('maternelle', 'anglophone');
        $priFr = EducationCycleService::getPresetLevels('primaire', 'francophone');
        $priEn = EducationCycleService::getPresetLevels('primaire', 'anglophone');

        $this->assertCount(3, $matFr);
        $this->assertSame('Petite Section', $matFr[0]['name']);
        $this->assertCount(2, $matEn);
        $this->assertSame('Nursery 1', $matEn[0]['name']);

        $this->assertCount(6, $priFr);
        $this->assertSame('SIL', $priFr[0]['name']);
        $this->assertSame('CM2', $priFr[5]['name']);
        $this->assertCount(6, $priEn);
        $this->assertSame('Class 1', $priEn[0]['name']);
    }

    public function test_official_header_switches_to_minedub_for_primaire_and_maternelle(): void
    {
        $school = (object) [
            'name'        => 'École Primaire Bilingue Espoir',
            'region'      => 'ADAMAOUA',
            'departement' => 'VINA',
            'city'        => 'Ngaoundéré',
        ];

        $hdr = OfficialHeaderService::build($school);
        $this->assertSame('primaire', $hdr['cycle']);
        $this->assertSame("MINISTÈRE DE L'ÉDUCATION DE BASE", $hdr['ministry_fr']);
        $this->assertSame('MINISTRY OF BASIC EDUCATION', $hdr['ministry_en']);
    }

    public function test_skill_evaluation_formats_a_eca_na(): void
    {
        $this->assertSame('A', EducationCycleService::formatSkillEvaluation(16.0)['code']);
        $this->assertSame('ECA', EducationCycleService::formatSkillEvaluation(12.0)['code']);
        $this->assertSame('NA', EducationCycleService::formatSkillEvaluation(7.5)['code']);
    }
}
