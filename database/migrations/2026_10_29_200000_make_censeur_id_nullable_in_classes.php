<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rend censeur_id nullable dans la table classes.
 * Nécessaire pour permettre la création de classes sans censeur assigné
 * (via MOCAS ou via l'interface) — le censeur peut être assigné après coup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            // Supprimer la contrainte FK avant de modifier la colonne
            try {
                $table->dropForeign(['censeur_id']);
            } catch (\Throwable $e) {
                // La FK peut avoir un nom différent selon la migration
            }

            $table->unsignedBigInteger('censeur_id')->nullable()->change();

            // Re-créer la FK nullable
            $table->foreign('censeur_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropForeign(['censeur_id']);
            $table->unsignedBigInteger('censeur_id')->nullable(false)->change();
            $table->foreign('censeur_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
