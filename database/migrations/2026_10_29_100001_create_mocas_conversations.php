<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mocas_conversations')) {
            Schema::create('mocas_conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
                // Messages : JSON array [{role: 'user'|'model', content: string, created_at: timestamp}]
                $table->json('messages')->default('[]');
                // Métriques de consommation
                $table->unsignedInteger('total_tokens')->default(0);
                $table->unsignedInteger('query_count')->default(0);
                // Session courante ou archivée
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['user_id', 'school_id', 'is_active']);
                $table->index('updated_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mocas_conversations');
    }
};
