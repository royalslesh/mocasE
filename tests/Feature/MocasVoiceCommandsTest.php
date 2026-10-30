<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Level;
use App\Models\Matiere;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MocasVoiceCommandsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $proviseur;
    private User $censeur;
    private User $enseignant;
    private Level $levelSixieme;
    private Level $levelCinquieme;
    private Level $levelTroisieme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'          => 'Lycée Bilingue Pilote',
            'city'          => 'Douala',
            'mocas_mode'    => 'active',
            'academic_year' => '2025-2026',
        ]);

        $this->proviseur = User::create([
            'name'      => 'Dr. Eyenga Paul',
            'email'     => 'proviseur@pilote.cm',
            'password'  => bcrypt('password'),
            'role'      => 'proviseur',
            'sexe'      => 'M',
            'school_id' => $this->school->id,
        ]);

        $this->censeur = User::create([
            'name'      => 'Mme Nguemo Claire',
            'email'     => 'censeur@pilote.cm',
            'password'  => bcrypt('password'),
            'role'      => 'censeur',
            'sexe'      => 'F',
            'school_id' => $this->school->id,
        ]);

        $this->enseignant = User::create([
            'name'      => 'M. Talla Jean',
            'email'     => 'talla@pilote.cm',
            'password'  => bcrypt('password'),
            'role'      => 'enseignant',
            'sexe'      => 'M',
            'school_id' => $this->school->id,
        ]);

        $this->levelSixieme = Level::create([
            'name'      => '6ème',
            'school_id' => $this->school->id,
        ]);

        $this->levelCinquieme = Level::create([
            'name'      => '5ème',
            'school_id' => $this->school->id,
        ]);

        $this->levelTroisieme = Level::create([
            'name'      => '3ème',
            'school_id' => $this->school->id,
        ]);
    }

    /**
     * Test 1 — Interrogation sur le guide et la formation aux commandes vocales.
     */
    public function test_voice_guide_inquiry_returns_structured_voice_guide(): void
    {
        $response = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Mocas, quelles sont les commandes vocales ?',
        ]);

        $response->assertOk();
        $data = $response->json();

        $this->assertFalse($data['error']);
        $this->assertStringContainsString('Guide d\'Utilisation des Commandes Vocales', $data['text']);
        $this->assertStringContainsString('Classes & Niveaux', $data['text']);
        $this->assertStringContainsString('Registre des Élèves', $data['text']);
        $this->assertStringContainsString('Notes & Séquences', $data['text']);
        $this->assertStringContainsString('Contrôle Audio', $data['text']);
    }

    /**
     * Test 2 — Contrôle direct du flux audio (silence / activation de la voix).
     */
    public function test_voice_audio_control_commands(): void
    {
        // Silence
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Silence',
        ]);
        $r1->assertOk();
        $this->assertStringContainsString('je me tais', $r1->json()['text']);

        // Parle / Active la voix
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Active la voix',
        ]);
        $r2->assertOk();
        $this->assertStringContainsString('synthèse vocale est activée', $r2->json()['text']);
    }

    /**
     * Test 3 — Création de classe vocale avec mot d'amorce "Mocas", nombre ordinal "sixième" et confirmation "Oui je confirme".
     */
    public function test_voice_class_creation_with_wake_word_and_spoken_confirmation(): void
    {
        // Tour 1 : Ordre vocal avec "Mocas," et "sixième A"
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Mocas, crée la classe de sixième A',
        ]);

        $r1->assertOk();
        $data1 = $r1->json();
        $this->assertFalse($data1['used_tool']);
        $this->assertStringContainsString('6ème A', $data1['text']);
        $this->assertDatabaseMissing('classes', ['nom' => '6ème A']);

        // Tour 2 : Confirmation orale "Oui je confirme"
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Oui je confirme',
        ]);

        $r2->assertOk();
        $data2 = $r2->json();
        $this->assertTrue($data2['used_tool']);
        $this->assertStringContainsString('créée avec succès', $data2['text']);
        $this->assertDatabaseHas('classes', [
            'nom'       => '6ème A',
            'school_id' => $this->school->id,
        ]);
    }

    /**
     * Test 4 — Annulation vocale d'une création de classe avec "Non annule".
     */
    public function test_voice_class_creation_cancelled_by_voice(): void
    {
        // Tour 1 : Ordre vocal
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Dis Mocas, crée la classe de cinquième B',
        ]);

        $r1->assertOk();
        $this->assertDatabaseMissing('classes', ['nom' => '5ème B']);

        // Tour 2 : Annulation orale "Non annule"
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Non annule',
        ]);

        $r2->assertOk();
        $this->assertFalse($r2->json()['used_tool']);
        $this->assertStringContainsString('annulée', $r2->json()['text']);
        $this->assertDatabaseMissing('classes', ['nom' => '5ème B']);
    }

    /**
     * Test 5 — Consultation statistique orale avec wake word ("Dis Mocas", "Ok Mocas").
     */
    public function test_voice_consultation_inquiries(): void
    {
        Classe::create([
            'nom'       => '3ème Allemand',
            'school_id' => $this->school->id,
            'level_id'  => $this->levelTroisieme->id,
        ]);

        // Consultation des classes
        $r1 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Dis Mocas, donne-moi la liste des classes',
        ]);

        $r1->assertOk();
        $this->assertTrue($r1->json()['used_tool']);
        $this->assertStringContainsString('3ème Allemand', $r1->json()['text']);

        // Consultation du nombre d'élèves
        $r2 = $this->actingAs($this->proviseur)->postJson('/mocas/chat', [
            'message' => 'Ok Mocas, combien d\'élèves avons-nous ?',
        ]);

        $r2->assertOk();
        $this->assertTrue($r2->json()['used_tool']);
        $this->assertStringContainsString('élève(s)', $r2->json()['text']);
    }
}
