<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Mode d'accès MOCAS : restricted = guide seulement, trial = essai, active = payant
            if (!Schema::hasColumn('schools', 'mocas_mode')) {
                $table->enum('mocas_mode', ['disabled', 'restricted', 'trial', 'active'])
                    ->default('restricted')
                    ->after('is_active');
            }
            if (!Schema::hasColumn('schools', 'mocas_trial_starts_at')) {
                $table->timestamp('mocas_trial_starts_at')->nullable()->after('mocas_mode');
            }
            if (!Schema::hasColumn('schools', 'mocas_trial_ends_at')) {
                $table->timestamp('mocas_trial_ends_at')->nullable()->after('mocas_trial_starts_at');
            }
            if (!Schema::hasColumn('schools', 'mocas_activated_at')) {
                $table->timestamp('mocas_activated_at')->nullable()->after('mocas_trial_ends_at');
            }
            if (!Schema::hasColumn('schools', 'mocas_activated_by')) {
                $table->unsignedBigInteger('mocas_activated_by')->nullable()->after('mocas_activated_at');
                $table->foreign('mocas_activated_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('schools', 'mocas_expires_at')) {
                $table->timestamp('mocas_expires_at')->nullable()->after('mocas_activated_by');
            }
            if (!Schema::hasColumn('schools', 'mocas_total_queries')) {
                $table->unsignedInteger('mocas_total_queries')->default(0)->after('mocas_expires_at');
            }
            if (!Schema::hasColumn('schools', 'mocas_monthly_limit')) {
                $table->unsignedInteger('mocas_monthly_limit')->default(500)->after('mocas_total_queries');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropForeign(['mocas_activated_by']);
            $table->dropColumn([
                'mocas_mode', 'mocas_trial_starts_at', 'mocas_trial_ends_at',
                'mocas_activated_at', 'mocas_activated_by', 'mocas_expires_at',
                'mocas_total_queries', 'mocas_monthly_limit',
            ]);
        });
    }
};
