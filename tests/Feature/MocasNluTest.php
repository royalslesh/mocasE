<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Level;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MocasNluTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $proviseur;
    private User $enseignant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'          => 'Lycée de Test NLU',
            'city'          => 'Yaoundé',
            'mocas_mode'    => 'active',
            'academic_year' => '2025-2026',
        ]);

        $this->proviseur = User::create([
            'name'      => 'Proviseur Test',
            'email'     => 'proviseur@test.cm',
            'password'  => bcrypt('password'),
            'role'      => 'proviseur',
            'school_id' => $this->school->id,
        ]);

        $this->enseignant = User::create([
            'name'      => 'Professeur Test',
            'email'     => 'prof@test.cm',
            'password'  => bcrypt('password'),
            'role'      => 'enseignant',
            'school_id' => $this->school->id,
        ]);

        Level::create([
            'name'      => 'Terminale',
            'school_id' => $this->school->id,
        ]);
    }

    /**
     * Test 1 — Création de classe en langage naturel avec confirmation "oui"
     */
    public function test_nlu_create_class_with_natural_confirmation(): void
    {
        // Tour 1 : Demande en langage naturel
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Je voudrais créer une classe de Terminale D s\'il te plaît',
        ]);

        $r1->assertOk();
        $this->assertFalse($r1->json()['used_tool']);
        $this->assertStringContainsString('Terminale D', $r1->json()['text']);
        $this->assertDatabaseMissing('classes', ['nom' => 'Terminale D']);

        // Tour 2 : Confirmation par "oui"
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'oui',
        ]);

        $r2->assertOk();
        $this->assertTrue($r2->json()['used_tool']);
        $this->assertDatabaseHas('classes', [
            'nom'       => 'Terminale D',
            'school_id' => $this->school->id,
        ]);
    }

    /**
     * Test 2 — Annulation naturelle avec "non"
     */
    public function test_nlu_cancel_with_natural_no(): void
    {
        // Tour 1 : Demande
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Crée une classe de 6ème A',
        ]);

        $r1->assertOk();

        // Tour 2 : Annulation
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'non finalement annule',
        ]);

        $r2->assertOk();
        $this->assertFalse($r2->json()['used_tool']);
        $this->assertStringContainsString('annulée', strtolower($r2->json()['text']));
        $this->assertDatabaseMissing('classes', ['nom' => '6ème A']);
    }

    /**
     * Test 3 — Consultation des statistiques en langage naturel
     */
    public function test_nlu_stats_inquiry(): void
    {
        $classe = Classe::create([
            'nom'       => '3ème A',
            'section'   => 'Francophone',
            'school_id' => $this->school->id,
        ]);

        Eleve::create([
            'nom'            => 'KAMGA',
            'prenom'         => 'Paul',
            'date_naissance' => '2008-05-12',
            'lieu_naissance' => 'Douala',
            'sexe'           => 'M',
            'section'        => 'Francophone',
            'classe'         => '3ème A',
            'classe_id'      => $classe->id,
            'school_id'      => $this->school->id,
            'MATRICULE'      => 'MAT-001',
        ]);

        $response = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Combien d\'élèves avons-nous dans l\'établissement ?',
        ]);

        $response->assertOk();
        $this->assertTrue($response->json()['used_tool']);
        $this->assertStringContainsString('1', $response->json()['text']);
        $this->assertStringContainsString('élève(s)', $response->json()['text']);
    }

    /**
     * Test 4 — Suppression en cascade via NLU avec confirmation
     */
    public function test_nlu_delete_class_with_cascade(): void
    {
        $classe = Classe::create([
            'nom'       => 'Seconde C',
            'section'   => 'Francophone',
            'school_id' => $this->school->id,
        ]);

        $eleve = Eleve::create([
            'nom'            => 'TCHOUA',
            'prenom'         => 'Marc',
            'date_naissance' => '2007-09-18',
            'lieu_naissance' => 'Bafoussam',
            'sexe'           => 'M',
            'section'        => 'Francophone',
            'classe'         => 'Seconde C',
            'classe_id'      => $classe->id,
            'school_id'      => $this->school->id,
            'MATRICULE'      => 'MAT-002',
        ]);

        $matiere = Matiere::create([
            'nom'  => 'Physique',
            'coef' => 2,
        ]);

        Note::create([
            'eleve_id'      => $eleve->id,
            'matiere_id'    => $matiere->id,
            'classe_id'     => $classe->id,
            'enseignant_id' => $this->enseignant->id,
            'sequence'      => 1,
            'tri'           => 1,
            'note'          => 15,
        ]);

        // Tour 1 : Demande de suppression en langage naturel
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Supprime la classe Seconde C s\'il te plaît',
        ]);

        $r1->assertOk();
        $this->assertFalse($r1->json()['used_tool']);
        $this->assertDatabaseHas('classes', ['id' => $classe->id]);

        // Tour 2 : Confirmation "oui"
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'oui je confirme',
        ]);

        $r2->assertOk();
        $this->assertTrue($r2->json()['used_tool']);
        $this->assertDatabaseMissing('classes', ['id' => $classe->id]);
        $this->assertDatabaseMissing('eleves', ['id' => $eleve->id]);
        $this->assertDatabaseMissing('notes', ['classe_id' => $classe->id]);
    }
}
