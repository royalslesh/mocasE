<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table des paramètres globaux de l'IA MOCAS
        if (!Schema::hasTable('mocas_settings')) {
            Schema::create('mocas_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider')->default('gemini'); // gemini, openai, local_hybrid
                $table->string('gemini_api_key')->nullable();
                $table->string('gemini_model')->default('gemini-2.0-flash');
                $table->string('openai_api_key')->nullable();
                $table->string('openai_model')->default('gpt-4o-mini');
                $table->decimal('temperature', 3, 2)->default(0.70);
                $table->text('system_prompt_override')->nullable();
                $table->text('humanization_tone')->nullable(); // Instructions de personnalité/chaleur/empathie
                $table->boolean('web_search_enabled')->default(true);
                $table->boolean('strict_school_isolation')->default(true);
                $table->timestamps();
            });
        }

        // Table du Cerveau / Base de connaissances / Exemples d'entraînement
        if (!Schema::hasTable('mocas_knowledge_base')) {
            Schema::create('mocas_knowledge_base', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete(); // null = règle globale plateforme
                $table->enum('type', ['rule', 'qa_example', 'school_fact', 'curriculum', 'web_snippet'])->default('rule');
                $table->string('title');
                $table->text('trigger_question')->nullable(); // Pour les exemples Q&A d'entraînement
                $table->longText('content');                  // Le savoir ou la réponse attendue
                $table->string('category')->default('general'); // secondaire, primaire, apc, discipline, administratif
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('priority')->default(10);
                $table->timestamps();

                $table->index(['type', 'is_active']);
                $table->index(['school_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mocas_knowledge_base');
        Schema::dropIfExists('mocas_settings');
    }
};
