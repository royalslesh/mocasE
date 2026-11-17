<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Table principale des épreuves
        if (!Schema::hasTable('epreuves')) {
            Schema::create('epreuves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
                $table->string('titre', 180)->default('Évaluation Séquentielle');
                $table->tinyInteger('sequence')->default(1);
                $table->tinyInteger('trimestre')->default(1);
                $table->string('duree', 30)->default('2h00');
                $table->decimal('coefficient', 4, 1)->default(2.0);
                $table->decimal('total_points', 5, 2)->default(20.00);
                $table->text('consignes_generales')->nullable();
                $table->enum('statut', ['brouillon', 'en_attente', 'valide'])->default('brouillon');
                $table->boolean('has_answer_spaces')->default(false);
                $table->boolean('corrige_complet')->default(false);
                $table->text('censeur_notes')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'classe_id', 'matiere_id']);
                $table->index(['teacher_id', 'statut']);
            });
        }

        // 2. Table des parties (ex: Partie I: Ressources, Partie II: Compétences)
        if (!Schema::hasTable('epreuve_parties')) {
            Schema::create('epreuve_parties', function (Blueprint $table) {
                $table->id();
                $table->foreignId('epreuve_id')->constrained('epreuves')->cascadeOnDelete();
                $table->string('titre', 200);
                $table->string('sous_titre', 255)->nullable();
                $table->decimal('points', 5, 2)->default(10.00);
                $table->integer('ordre')->default(1);
                $table->timestamps();
            });
        }

        // 3. Table des éléments modulables (question simple, texte à questions, situation-problème, tableau)
        if (!Schema::hasTable('epreuve_elements')) {
            Schema::create('epreuve_elements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('epreuve_partie_id')->constrained('epreuve_parties')->cascadeOnDelete();
                $table->string('type', 40)->default('question_simple'); // question_simple, texte_questions, situation_probleme, tableau
                $table->string('titre', 255)->nullable();
                $table->longText('contexte')->nullable();
                $table->json('data')->nullable(); // multi-documents, colonnes/lignes tableau, etc.
                $table->integer('ordre')->default(1);
                $table->timestamps();
            });
        }

        // 4. Table des questions individuelles avec barème, espace de réponse et corrigé
        if (!Schema::hasTable('epreuve_questions')) {
            Schema::create('epreuve_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('epreuve_element_id')->constrained('epreuve_elements')->cascadeOnDelete();
                $table->string('numero', 30)->default('1.');
                $table->text('texte');
                $table->decimal('points', 4, 2)->default(1.00);
                $table->boolean('has_answer_space')->default(false);
                $table->integer('lines_count')->default(3);
                $table->longText('reponse_attendue')->nullable(); // Corrigé obligatoire
                $table->text('criteres_notation')->nullable();
                $table->integer('ordre')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('epreuve_questions');
        Schema::dropIfExists('epreuve_elements');
        Schema::dropIfExists('epreuve_parties');
        Schema::dropIfExists('epreuves');
    }
};
