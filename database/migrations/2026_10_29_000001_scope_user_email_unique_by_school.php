<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Supprimer l'index unique global sur email
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['email']);
            });
        } catch (\Throwable $e) {
            // Index déjà absent ou nommé différemment
        }

        // Ajouter l'index unique composite scoped par school_id
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->unique(['email', 'school_id'], 'users_email_school_unique');
            });
        } catch (\Throwable $e) {
            // Index déjà existant
        }
    }

    public function down(): void
    {
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_email_school_unique');
            });
        } catch (\Throwable $e) {}

        try {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email');
            });
        } catch (\Throwable $e) {}
    }
};
