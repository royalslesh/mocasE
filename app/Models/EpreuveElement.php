<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EpreuveElement extends Model
{
    use HasFactory;

    protected $table = 'epreuve_elements';

    protected $fillable = [
        'epreuve_partie_id',
        'type',
        'titre',
        'contexte',
        'data',
        'ordre',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function partie()
    {
        return $this->belongsTo(EpreuvePartie::class, 'epreuve_partie_id');
    }

    public function questions()
    {
        return $this->hasMany(EpreuveQuestion::class)->orderBy('ordre');
    }
}
