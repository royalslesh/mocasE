<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Table des transactions et déclarations de paiement de licences
        if (!Schema::hasTable('school_payments')) {
            Schema::create('school_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('tranche'); // tranche_1_quart, tranche_1_moitie, tranche_2_solde, totalite
                $table->string('payment_method')->default('mtn_momo');
                $table->string('phone_number')->nullable();
                $table->string('transaction_id')->nullable(); // ID reçu par SMS MTN
                $table->string('proof_path')->nullable(); // Capture reçu
                $table->string('status')->default('pending'); // pending, approved, rejected
                $table->text('admin_notes')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Colonnes de suivi de licence et échéancier sur la table schools
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'annual_fee')) {
                $table->decimal('annual_fee', 12, 2)->default(200000.00)->after('is_active');
            }
            if (!Schema::hasColumn('schools', 'total_paid')) {
                $table->decimal('total_paid', 12, 2)->default(0.00)->after('annual_fee');
            }
            if (!Schema::hasColumn('schools', 'registered_at')) {
                $table->date('registered_at')->nullable()->after('total_paid');
            }
            if (!Schema::hasColumn('schools', 'deadline_tranche_1')) {
                $table->date('deadline_tranche_1')->nullable()->after('registered_at'); // Inscription + 6 mois
            }
            if (!Schema::hasColumn('schools', 'deadline_tranche_2')) {
                $table->date('deadline_tranche_2')->nullable()->after('deadline_tranche_1'); // + 3 mois
            }
            if (!Schema::hasColumn('schools', 'is_locked_payment')) {
                $table->boolean('is_locked_payment')->default(false)->after('deadline_tranche_2');
            }
            if (!Schema::hasColumn('schools', 'manual_unlocked_until')) {
                $table->date('manual_unlocked_until')->nullable()->after('is_locked_payment');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_payments');
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'annual_fee',
                'total_paid',
                'registered_at',
                'deadline_tranche_1',
                'deadline_tranche_2',
                'is_locked_payment',
                'manual_unlocked_until'
            ]);
        });
    }
};
