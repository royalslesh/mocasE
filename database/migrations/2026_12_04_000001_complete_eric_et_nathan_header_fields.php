<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('schools')) {
            return;
        }

        $schools = DB::table('schools')
            ->where('name', 'LIKE', '%ERIC ET NATHAN%')
            ->get();

        foreach ($schools as $school) {
            $updates = [];

            if (stripos((string) $school->name, 'SCOLQIRE') !== false) {
                $updates['name'] = 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN';
            }
            if (empty($school->code)) {
                $updates['code'] = '2JJ2GBSD114073124';
            }
            if (empty($school->region)) {
                $updates['region'] = 'ADAMAOUA';
            }
            if (empty($school->departement)) {
                $updates['departement'] = 'VINA';
            }
            if (empty($school->city) || strtoupper(trim((string) $school->city)) === 'NGAOUNDERE') {
                $updates['city'] = 'Ngaoundéré';
            }
            if (empty($school->contacts) || trim((string) $school->contacts) === '679543584') {
                $updates['contacts'] = '690383200 / 676267819';
            }
            if (empty($school->head_title) || $school->head_title === 'Proviseur') {
                $updates['head_title'] = 'Principal';
            }
            if (empty($school->academic_year)) {
                $updates['academic_year'] = '2026-2027';
            }

            if (!empty($updates)) {
                DB::table('schools')->where('id', $school->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Données métier conservées
    }
};
