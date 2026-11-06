<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('user_name')->nullable();
                $table->string('user_role')->nullable();
                $table->string('action'); // ex: payment_created, payment_updated, grade_updated, student_enrolled
                $table->string('category'); // finance, notes, inscriptions, securite, configuration
                $table->string('target_type')->nullable(); // Model class ou entité
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('target_label')->nullable(); // Nom de l'élève, numéro reçu, matière, etc.
                $table->text('description'); // Description claire et explicite
                $table->json('old_values')->nullable(); // Snapshot avant modification
                $table->json('new_values')->nullable(); // Snapshot après modification
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['school_id', 'category', 'created_at']);
                $table->index(['user_id', 'created_at']);
                $table->index(['target_type', 'target_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
