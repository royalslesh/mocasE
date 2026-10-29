<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mocas_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 60)->default('missing_grades');
            $table->string('reference_key', 220)->nullable();
            $table->json('payload')->nullable();
            $table->text('message');
            $table->tinyInteger('priority')->default(1); // 1=normal, 2=urgent
            $table->timestamp('read_at')->nullable();
            $table->boolean('task_resolved')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'task_resolved']);
            $table->unique(['user_id', 'reference_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mocas_notifications');
    }
};
