<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_skill_profiles')) {
            Schema::create('student_skill_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('period', 50)->default('Trimestre 1');
                $table->string('mastery_level', 10)->default('ECA'); // A, ECA, NA
                $table->text('strengths')->nullable();
                $table->text('weaknesses')->nullable();
                $table->text('recommendations')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pedagogical_sheets')) {
            Schema::create('pedagogical_sheets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
                $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 40); // coloriage, observation, texte_lecture, comptine, recit, dictee, methode
                $table->string('category', 40)->default('animal'); // animal, objet, lieu, personne, famille, ecole, autre
                $table->string('theme_subject', 120);
                $table->string('title', 200);
                $table->string('target_level', 80)->nullable();
                $table->longText('content')->nullable();
                $table->longText('instructions')->nullable();
                $table->longText('pedagogical_method')->nullable();
                $table->longText('svg_illustration')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('virtual_logbooks')) {
            Schema::create('virtual_logbooks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
                $table->date('log_date');
                $table->longText('activities_done');
                $table->unsignedTinyInteger('progression_percent')->default(0);
                $table->text('remarks')->nullable();
                $table->text('needs_or_requests')->nullable();
                $table->string('status', 30)->default('soumis'); // brouillon, soumis, vu_directeur
                $table->text('director_feedback')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_logbooks');
        Schema::dropIfExists('pedagogical_sheets');
        Schema::dropIfExists('student_skill_profiles');
    }
};
