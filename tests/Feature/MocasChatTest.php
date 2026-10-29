<?php

namespace Tests\Feature;

use App\Services\MocasService;
use App\Models\User;
use App\Models\School;
use Tests\TestCase;

class MocasChatTest extends TestCase
{
    /**
     * Teste que MOCAS sait présenter son créateur Angolazo Michael avec précision.
     */
    public function test_mocas_presents_its_creator(): void
    {
        $service = new MocasService();
        $response = $service->chat(
            userMessage: "Qui est ton créateur ?",
            user: null,
            school: null,
            mocasMode: 'public',
            conversationHistory: []
        );

        $this->assertFalse($response['error']);
        $this->assertNotEmpty($response['text']);
        $this->assertStringContainsString('Angolazo Michael', $response['text']);
    }

    /**
     * Teste que MOCAS sait présenter la plateforme mocasE.
     */
    public function test_mocas_presents_platform(): void
    {
        $service = new MocasService();
        $response = $service->chat(
            userMessage: "C'est quoi mocasE ?",
            user: null,
            school: null,
            mocasMode: 'public',
            conversationHistory: []
        );

        $this->assertFalse($response['error']);
        $this->assertNotEmpty($response['text']);
        $this->assertStringContainsString('mocasE', $response['text']);
    }

    /**
     * Teste que MOCAS sait répondre aux questions éducatives et de saisie.
     */
    public function test_mocas_answers_grade_entry_guide(): void
    {
        $service = new MocasService();
        $response = $service->chat(
            userMessage: "Comment faire la saisie de note ?",
            user: null,
            school: null,
            mocasMode: 'restricted',
            conversationHistory: []
        );

        $this->assertFalse($response['error']);
        $this->assertNotEmpty($response['text']);
        $this->assertStringContainsString('Saisie des Notes', $response['text']);
    }

    /**
     * Teste que l'agent MOCAS refuse d'inscrire un élève si le rôle n'a pas les droits.
     */
    public function test_mocas_agent_denies_unauthorized_student_enrollment(): void
    {
        $user = new User([
            'name'      => 'Professeur Test',
            'role'      => 'enseignant', // les enseignants ne peuvent pas inscrire d'élèves
            'school_id' => 1,
        ]);
        $school = new School([
            'id'   => 1,
            'name' => 'Lycée Pilote',
        ]);

        $service = new MocasService();
        $response = $service->chat(
            userMessage: "Inscris l'élève ONDOA Paul en 3ème A",
            user: $user,
            school: $school,
            mocasMode: 'active',
            conversationHistory: []
        );

        $this->assertFalse($response['error']);
        $this->assertStringContainsString('autorisés', $response['text']);
    }

    /**
     * Teste la validation de la route POST /mocas/chat (message obligatoire).
     */
    public function test_chat_route_requires_message(): void
    {
        $response = $this->postJson('/mocas/chat', [
            'message' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['message']);
    }

    /**
     * Teste le retour de la route GET /mocas/status.
     */
    public function test_status_route_returns_access_data(): void
    {
        $response = $this->getJson('/mocas/status');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'mode',
            'can_use_advanced',
            'is_available',
        ]);
    }

    /**
     * Teste que la création de classe est refusée pour un rôle enseignant.
     */
    public function test_mocas_agent_denies_unauthorized_class_creation(): void
    {
        $user = new User([
            'name'      => 'Enseignant Simple',
            'role'      => 'enseignant',
            'school_id' => 1,
        ]);
        $school = new School([
            'id'   => 1,
            'name' => 'Lycée Test',
        ]);

        $service = new MocasService();
        $response = $service->chat(
            userMessage: "Crée la classe de 5ème B",
            user: $user,
            school: $school,
            mocasMode: 'active',
            conversationHistory: []
        );

        $this->assertFalse($response['error']);
        $this->assertStringContainsString('autoris', $response['text']);
    }

    /**
     * Teste le dispatcher executeTool de MocasAgentService.
     */
    public function test_mocas_agent_execute_tool_access_check(): void
    {
        $user = new User([
            'name'      => 'Surveillant Test',
            'role'      => 'surveillant',
            'school_id' => 1,
        ]);
        $school = new School([
            'id'   => 1,
            'name' => 'Lycée Test',
        ]);

        $agent = new \App\Services\MocasAgentService();
        $res = $agent->executeTool('creer_classe', ['nom' => '6ème A'], $user, $school);

        $this->assertFalse($res['success']);
        $this->assertStringContainsString('autorise pas', $res['message']);
    }
}
