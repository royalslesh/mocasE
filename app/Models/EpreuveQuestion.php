<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EpreuveQuestion extends Model
{
    use HasFactory;

    protected $table = 'epreuve_questions';

    protected $fillable = [
        'epreuve_element_id',
        'numero',
        'texte',
        'points',
        'has_answer_space',
        'lines_count',
        'reponse_attendue',
        'criteres_notation',
        'ordre',
    ];

    protected $casts = [
        'has_answer_space' => 'boolean',
        'points' => 'float',
    ];

    public function element()
    {
        return $this->belongsTo(EpreuveElement::class, 'epreuve_element_id');
    }
}
