<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EpreuvePartie extends Model
{
    use HasFactory;

    protected $table = 'epreuve_parties';

    protected $fillable = [
        'epreuve_id',
        'titre',
        'sous_titre',
        'points',
        'ordre',
    ];

    public function epreuve()
    {
        return $this->belongsTo(Epreuve::class);
    }

    public function elements()
    {
        return $this->hasMany(EpreuveElement::class)->orderBy('ordre');
    }
}
