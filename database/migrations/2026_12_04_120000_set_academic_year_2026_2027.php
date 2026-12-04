<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $oldYears = ['', '2024-2025', '2024/2025', '2025-2026', '2025/2026'];

        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'academic_year')) {
            DB::table('schools')
                ->whereNull('academic_year')
                ->orWhereIn('academic_year', $oldYears)
                ->update(['academic_year' => '2026-2027']);
        }

        if (Schema::hasTable('classes') && Schema::hasColumn('classes', 'annee_academique')) {
            DB::table('classes')
                ->whereNull('annee_academique')
                ->orWhereIn('annee_academique', $oldYears)
                ->update(['annee_academique' => '2026-2027']);
        }
    }

    public function down(): void
    {
        // Idempotent data fix
    }
};
