<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Epreuve extends Model
{
    use HasFactory;

    protected $table = 'epreuves';

    protected $fillable = [
        'school_id',
        'teacher_id',
        'classe_id',
        'matiere_id',
        'titre',
        'sequence',
        'trimestre',
        'duree',
        'coefficient',
        'total_points',
        'consignes_generales',
        'statut',
        'has_answer_spaces',
        'corrige_complet',
        'censeur_notes',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class);
    }

    public function parties()
    {
        return $this->hasMany(EpreuvePartie::class)->orderBy('ordre');
    }
}
