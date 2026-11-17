<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Table des groupes de matières personnalisables par le Proviseur/Censeur
        if (!Schema::hasTable('subject_groups')) {
            Schema::create('subject_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('classe_id')->nullable()->constrained('classes')->cascadeOnDelete();
                $table->string('nom', 150);
                $table->integer('ordre')->default(1);
                $table->timestamps();

                $table->index(['school_id', 'classe_id', 'ordre']);
            });
        }

        // 2. Colonnes subject_group_id et ordre sur matiere_classe (pivot)
        Schema::table('matiere_classe', function (Blueprint $table) {
            if (!Schema::hasColumn('matiere_classe', 'subject_group_id')) {
                $table->foreignId('subject_group_id')->nullable()->after('classe_id')->constrained('subject_groups')->nullOnDelete();
            }
            if (!Schema::hasColumn('matiere_classe', 'ordre')) {
                $table->integer('ordre')->default(0)->after('coefficient');
            }
        });
    }

    public function down(): void
    {
        Schema::table('matiere_classe', function (Blueprint $table) {
            if (Schema::hasColumn('matiere_classe', 'subject_group_id')) {
                $table->dropForeign(['subject_group_id']);
                $table->dropColumn('subject_group_id');
            }
            if (Schema::hasColumn('matiere_classe', 'ordre')) {
                $table->dropColumn('ordre');
            }
        });

        Schema::dropIfExists('subject_groups');
    }
};
