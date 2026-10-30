<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSexeAndCivilityTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'          => 'Lycée d\'Excellence',
            'city'          => 'Yaoundé',
            'mocas_mode'    => 'active',
            'academic_year' => '2025-2026',
        ]);
    }

    /**
     * Test 1 — Vérification des accesseurs de civilité et titres officiels masculins et féminins
     */
    public function test_civility_and_formal_titles_by_gender(): void
    {
        // Proviseure femme
        $proviseure = User::create([
            'name'      => 'Aïcha Ngo',
            'email'     => 'aicha@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'sexe'      => 'F',
            'school_id' => $this->school->id,
        ]);

        $this->assertEquals('Madame', $proviseure->civility);
        $this->assertEquals('Mme', $proviseure->civility_abbr);
        $this->assertEquals('Madame la Proviseure', $proviseure->formal_title);

        // Proviseur homme
        $proviseur = User::create([
            'name'      => 'Jean Fotso',
            'email'     => 'jean@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'sexe'      => 'M',
            'school_id' => $this->school->id,
        ]);

        $this->assertEquals('Monsieur', $proviseur->civility);
        $this->assertEquals('M.', $proviseur->civility_abbr);
        $this->assertEquals('Monsieur le Proviseur', $proviseur->formal_title);

        // Vice-Principale femme
        $vpf = User::create([
            'name'      => 'Chantal Mballa',
            'email'     => 'chantal@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_VICE_PRINCIPAL,
            'sexe'      => 'F',
            'school_id' => $this->school->id,
        ]);

        $this->assertEquals('Madame la Vice-Principale', $vpf->formal_title);

        // Censeure femme
        $censeure = User::create([
            'name'      => 'Bernadette Etoa',
            'email'     => 'bernadette@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_CENSEUR,
            'sexe'      => 'F',
            'school_id' => $this->school->id,
        ]);

        $this->assertEquals('Madame la Censeure', $censeure->formal_title);
    }

    /**
     * Test 2 — Création de membre du personnel avec sexe via /staff
     */
    public function test_proviseur_creates_staff_with_sexe(): void
    {
        $proviseur = User::create([
            'name'      => 'Jean Fotso',
            'email'     => 'proviseur@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'sexe'      => 'M',
            'school_id' => $this->school->id,
        ]);

        $response = $this->actingAs($proviseur)->post('/staff', [
            'name'  => 'Marie Suzanne',
            'email' => 'marie@excellence.cm',
            'role'  => 'censeur',
            'sexe'  => 'F',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'marie@excellence.cm',
            'sexe'  => 'F',
            'role'  => 'censeur',
        ]);
    }

    /**
     * Test 3 — Mise à jour de son propre sexe via la page profil
     */
    public function test_user_can_update_own_sexe_on_profile(): void
    {
        $user = User::create([
            'name'      => 'Paul Biya',
            'email'     => 'paul@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'sexe'      => null, // pas encore renseigné
            'school_id' => $this->school->id,
        ]);

        $response = $this->actingAs($user)->patch('/profile', [
            'name'  => 'Paul Biya',
            'email' => 'paul@excellence.cm',
            'sexe'  => 'M',
        ]);

        $response->assertRedirect('/profile');
        $user->refresh();
        $this->assertEquals('M', $user->sexe);
        $this->assertEquals('Monsieur le Proviseur', $user->formal_title);
    }

    /**
     * Test 4 — MOCAS salue avec le titre et le sexe appropriés
     */
    public function test_mocas_greets_with_gender_formality(): void
    {
        $madame = User::create([
            'name'      => 'Aïcha Ngo',
            'email'     => 'aicha.proviseure@excellence.cm',
            'password'  => bcrypt('password'),
            'role'      => User::ROLE_PROVISEUR,
            'sexe'      => 'F',
            'school_id' => $this->school->id,
        ]);

        $response = $this->actingAs($madame)->postJson('/mocas/chat', [
            'message' => 'Bonjour',
        ]);

        $response->assertOk();
        $text = $response->json()['text'];
        $this->assertStringContainsString('Madame la Proviseure', $text);
    }
}
