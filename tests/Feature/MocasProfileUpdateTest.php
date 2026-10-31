<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\MocasAgentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MocasProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private School $school;
    private MocasAgentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'          => 'Lycée Test Profil',
            'city'          => 'Yaoundé',
            'mocas_mode'    => 'active',
            'academic_year' => '2025-2026',
        ]);

        $this->user = User::create([
            'name'      => 'M. Proviseur Test',
            'email'     => 'proviseur.test@lycee.cm',
            'password'  => bcrypt('password'),
            'role'      => 'proviseur',
            'sexe'      => 'M',
            'phone'     => null,
            'adresse'   => null,
            'school_id' => $this->school->id,
        ]);

        $this->service = new MocasAgentService();
    }

    /** @test */
    public function it_shows_profile_update_menu_when_no_field_detected(): void
    {
        $result = $this->service->process('MOT-CLÉ : MODIFIER MON PROFIL', $this->user, $this->school);

        $this->assertStringContainsString('Sexe', $result['text']);
        $this->assertStringContainsString('Téléphone', $result['text']);
        $this->assertStringContainsString('Adresse', $result['text']);
    }

    /** @test */
    public function it_updates_sexe_via_natural_voice(): void
    {
        $result = $this->service->process('Change mon sexe en féminin', $this->user, $this->school);

        $this->assertStringContainsString('Féminin', $result['text']);
        $this->assertTrue($result['used_tool']);

        $this->user->refresh();
        $this->assertEquals('F', $this->user->sexe);
    }

    /** @test */
    public function it_updates_phone_via_natural_voice(): void
    {
        $result = $this->service->process('Mon téléphone est le 699 12 34 56', $this->user, $this->school);

        $this->assertStringContainsString('699123456', $result['text']);
        $this->assertTrue($result['used_tool']);

        $this->user->refresh();
        $this->assertEquals('699123456', $this->user->phone);
    }

    /** @test */
    public function it_updates_adresse_via_keyword(): void
    {
        $result = $this->service->process('MOT-CLÉ : MODIFIER MON PROFIL adresse=Bastos, Yaoundé', $this->user, $this->school);

        $this->assertStringContainsString('Bastos', $result['text']);
        $this->assertTrue($result['used_tool']);

        $this->user->refresh();
        $this->assertStringContainsString('Bastos', $this->user->adresse);
    }

    /** @test */
    public function it_updates_multiple_fields_at_once(): void
    {
        $result = $this->service->process(
            'Mon téléphone est le 677000001 et mon adresse est Akwa Douala',
            $this->user,
            $this->school
        );

        $this->assertTrue($result['used_tool']);
        $this->user->refresh();
        $this->assertEquals('677000001', $this->user->phone);
        $this->assertStringContainsString('Akwa', $this->user->adresse);
    }

    /** @test */
    public function it_uses_formal_civility_in_response(): void
    {
        $this->user->sexe = 'F';
        $this->user->save();

        $result = $this->service->process('Modifie mon adresse : Biyem-Assi', $this->user, $this->school);

        $this->assertStringContainsStringIgnoringCase('madame', $result['text']);
    }
}
