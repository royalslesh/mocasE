<?php

namespace Tests\Feature;

use App\Services\MocasService;
use App\Services\MocasAccessService;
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
}
