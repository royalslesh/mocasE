<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rend les champs 'date' et 'enseignant_id' nullables dans la table 'notes'
 * et lève la contrainte stricte sur l'ancienne table 'enseignants'
 * pour assurer une compatibilité totale avec le système multi-rôles User.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->date('date')->nullable()->change();
        });

        try {
            Schema::table('notes', function (Blueprint $table) {
                $table->dropForeign(['enseignant_id']);
            });
        } catch (\Throwable $e) {}

        try {
            Schema::table('notes', function (Blueprint $table) {
                $table->unsignedBigInteger('enseignant_id')->nullable()->change();
            });
        } catch (\Throwable $e) {}
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->date('date')->nullable(false)->change();
        });
    }
};
