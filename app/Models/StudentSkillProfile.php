<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSkillProfile extends Model
{
    protected $fillable = [
        'school_id',
        'eleve_id',
        'classe_id',
        'matiere_id',
        'teacher_id',
        'period',
        'mastery_level',
        'strengths',
        'weaknesses',
        'recommendations',
    ];

    public function eleve()
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
