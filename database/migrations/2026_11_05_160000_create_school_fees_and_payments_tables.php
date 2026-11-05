<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Table school_fee_configs (tarifs exigibles par classe, définis par le Proviseur)
        if (!Schema::hasTable('school_fee_configs')) {
            Schema::create('school_fee_configs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->unsignedInteger('frais_inscription')->default(0);
                $table->unsignedInteger('frais_scolarite_t1')->default(0);
                $table->unsignedInteger('frais_scolarite_t2')->default(0);
                $table->unsignedInteger('frais_scolarite_t3')->default(0);
                $table->unsignedInteger('frais_apee')->default(0);
                $table->unsignedInteger('frais_annexes')->default(0);
                $table->unsignedInteger('total_exigible')->default(0);
                $table->date('date_limite_t1')->nullable();
                $table->date('date_limite_t2')->nullable();
                $table->date('date_limite_t3')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'classe_id']);
            });
        }

        // 2. Colonnes financières sur la table eleves
        Schema::table('eleves', function (Blueprint $table) {
            if (!Schema::hasColumn('eleves', 'financial_status')) {
                $table->string('financial_status')->default('non_inscrit')->after('statut');
            }
            if (!Schema::hasColumn('eleves', 'total_paye')) {
                $table->unsignedInteger('total_paye')->default(0)->after('financial_status');
            }
            if (!Schema::hasColumn('eleves', 'reste_a_payer')) {
                $table->unsignedInteger('reste_a_payer')->default(0)->after('total_paye');
            }
        });

        // 3. Table student_payments (guichet d'encaissement et quittances)
        if (!Schema::hasTable('student_payments')) {
            Schema::create('student_payments', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_number')->unique();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Encaissé par (Comptable / Proviseur)
                $table->string('rubrique'); // Inscription, Scolarité T1, T2, T3, Solde total, Autre
                $table->unsignedInteger('montant');
                $table->unsignedInteger('somme_deja_versee')->default(0);
                $table->unsignedInteger('somme_restante')->default(0);
                $table->unsignedInteger('total_exigible')->default(0);
                $table->string('mode_paiement'); // Espèces, MTN Mobile Money, Orange Money, Bordereau Bancaire
                $table->string('reference_paiement')->nullable(); // TxID, N° de bordereau bancaire
                $table->text('observations')->nullable();
                $table->dateTime('payment_date');
                $table->timestamps();

                $table->index(['school_id', 'payment_date']);
                $table->index(['eleve_id']);
                $table->index(['classe_id']);
            });
        }

        // 4. Initialisation de tous les élèves existants avec financial_status = 'non_inscrit', total_paye = 0, reste_a_payer = 0
        DB::table('eleves')->update([
            'financial_status' => 'non_inscrit',
            'total_paye' => 0,
            'reste_a_payer' => 0,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_payments');

        Schema::table('eleves', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('eleves', 'financial_status')) $cols[] = 'financial_status';
            if (Schema::hasColumn('eleves', 'total_paye')) $cols[] = 'total_paye';
            if (Schema::hasColumn('eleves', 'reste_a_payer')) $cols[] = 'reste_a_payer';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('school_fee_configs');
    }
};
