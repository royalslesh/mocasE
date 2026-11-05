<?php

namespace App\Models;

use App\Services\NumberToWords;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'receipt_number',
        'school_id',
        'eleve_id',
        'classe_id',
        'user_id',
        'rubrique',
        'montant',
        'somme_deja_versee',
        'somme_restante',
        'total_exigible',
        'mode_paiement',
        'reference_paiement',
        'observations',
        'payment_date',
    ];

    protected $casts = [
        'montant'            => 'integer',
        'somme_deja_versee'  => 'integer',
        'somme_restante'     => 'integer',
        'total_exigible'     => 'integer',
        'payment_date'       => 'datetime',
    ];

    protected $appends = [
        'montant_en_lettres',
    ];

    public function getMontantEnLettresAttribute(): string
    {
        return NumberToWords::toFcfa((int) $this->montant);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function eleve()
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Génère un numéro séquentiel unique de reçu : REC-YYYY-00001
     */
    public static function generateReceiptNumber(int $schoolId): string
    {
        $year = date('Y');
        $prefix = "REC-{$year}-";

        // Trouve le dernier numéro de l'école pour l'année en cours
        $lastPayment = static::where('school_id', $schoolId)
            ->where('receipt_number', 'LIKE', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        if ($lastPayment && preg_match('/REC-\d{4}-(\d+)/', $lastPayment->receipt_number, $matches)) {
            $nextSequence = (int) $matches[1] + 1;
        } else {
            $nextSequence = 1;
        }

        $receiptNumber = sprintf('%s%05d', $prefix, $nextSequence);

        // S'assurer de l'unicité globale
        while (static::where('receipt_number', $receiptNumber)->exists()) {
            $nextSequence++;
            $receiptNumber = sprintf('%s%05d', $prefix, $nextSequence);
        }

        return $receiptNumber;
    }
}
