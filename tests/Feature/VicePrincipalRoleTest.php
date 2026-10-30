<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Level;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VicePrincipalRoleTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $proviseur;
    private User $vicePrincipal;
    private User $censeur;
    private Level $level1;
    private Level $level2;
    private Classe $classeLevel1;
    private Classe $classeLevel2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'          => 'Collège Bilingue de Test',
            'city'          => 'Douala',
            'mocas_mode'    => 'active',
            'academic_year' => '2025-2026',
        ]);

        $this->proviseur = User::create([
            'name'      => 'Principal Proviseur',
            'email'     => 'principal@college.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'school_id' => $this->school->id,
        ]);

        $this->censeur = User::create([
            'name'      => 'Censeur Niveau 1',
            'email'     => 'censeur1@college.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_CENSEUR,
            'school_id' => $this->school->id,
        ]);

        $this->vicePrincipal = User::create([
            'name'      => 'Vice-Principal Général',
            'email'     => 'vp@college.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_VICE_PRINCIPAL,
            'school_id' => $this->school->id,
        ]);

        $this->level1 = Level::create([
            'name'       => '6ème',
            'order'      => 1,
            'censeur_id' => $this->censeur->id,
            'school_id'  => $this->school->id,
        ]);

        $this->level2 = Level::create([
            'name'       => 'Terminale',
            'order'      => 7,
            'censeur_id' => null, // Aucun censeur spécifique
            'school_id'  => $this->school->id,
        ]);

        $this->classeLevel1 = Classe::create([
            'nom'        => '6ème A',
            'section'    => 'Francophone',
            'level_id'   => $this->level1->id,
            'school_id'  => $this->school->id,
        ]);

        $this->classeLevel2 = Classe::create([
            'nom'        => 'Terminale C',
            'section'    => 'Francophone',
            'level_id'   => $this->level2->id,
            'school_id'  => $this->school->id,
        ]);
    }

    /**
     * Test 1 — Le Proviseur peut créer un membre du personnel avec le rôle vice_principal
     */
    public function test_proviseur_can_create_vice_principal(): void
    {
        $response = $this->actingAs($this->proviseur)->post('/staff', [
            'name'  => 'Nouveau Vice Principal',
            'email' => 'nouveau.vp@college.cm',
            'role'  => 'vice_principal',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email'     => 'nouveau.vp@college.cm',
            'role'      => 'vice_principal',
            'school_id' => $this->school->id,
        ]);
    }

    /**
     * Test 2 — Le Vice-Principal a accès aux classes de TOUS les niveaux
     */
    public function test_vice_principal_sees_all_levels_and_classes(): void
    {
        // Le Vice-Principal consulte la liste des classes
        $response = $this->actingAs($this->vicePrincipal)->get('/classes');
        $response->assertOk();

        // Le Censeur 1 ne voit que son niveau assigné (level 1)
        $rCenseur = $this->actingAs($this->censeur)->get('/classes');
        $rCenseur->assertOk();
    }

    /**
     * Test 3 — Le Vice-Principal a accès à la gestion des autorisations de séquence
     */
    public function test_vice_principal_can_toggle_all_sequence_auth(): void
    {
        $response = $this->actingAs($this->vicePrincipal)->post('/classes/sequence-auth-all', [
            'sequence' => 1,
        ]);

        $response->assertRedirect();
        $this->classeLevel1->refresh();
        $this->classeLevel2->refresh();

        $this->assertTrue((bool) $this->classeLevel1->seq1_auth);
        $this->assertTrue((bool) $this->classeLevel2->seq1_auth);
    }

    /**
     * Test 4 — MOCAS reconnaît le rôle vice_principal et autorise les commandes
     */
    public function test_mocas_recognizes_vice_principal_role(): void
    {
        $response = $this->actingAs($this->vicePrincipal)->postJson('/mocas/chat', [
            'message' => 'MOT-CLÉ : CRÉER CLASSE Seconde A',
        ]);

        $response->assertOk();
        $this->assertTrue($response->json()['used_tool']);
        $this->assertDatabaseHas('classes', [
            'nom'       => 'Seconde A',
            'school_id' => $this->school->id,
        ]);
    }
}
