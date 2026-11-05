<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolFeeConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'classe_id',
        'frais_inscription',
        'frais_scolarite_t1',
        'frais_scolarite_t2',
        'frais_scolarite_t3',
        'frais_apee',
        'frais_annexes',
        'total_exigible',
        'date_limite_t1',
        'date_limite_t2',
        'date_limite_t3',
    ];

    protected $casts = [
        'frais_inscription'   => 'integer',
        'frais_scolarite_t1'  => 'integer',
        'frais_scolarite_t2'  => 'integer',
        'frais_scolarite_t3'  => 'integer',
        'frais_apee'          => 'integer',
        'frais_annexes'       => 'integer',
        'total_exigible'      => 'integer',
        'date_limite_t1'      => 'date',
        'date_limite_t2'      => 'date',
        'date_limite_t3'      => 'date',
    ];

    protected static function booted()
    {
        static::saving(function (SchoolFeeConfig $config) {
            $config->total_exigible = (int) $config->frais_inscription
                + (int) $config->frais_scolarite_t1
                + (int) $config->frais_scolarite_t2
                + (int) $config->frais_scolarite_t3
                + (int) $config->frais_apee
                + (int) $config->frais_annexes;
        });
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }
}
