<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PedagogicalSheet extends Model
{
    protected $fillable = [
        'school_id',
        'classe_id',
        'matiere_id',
        'teacher_id',
        'type',
        'category',
        'theme_subject',
        'title',
        'target_level',
        'content',
        'instructions',
        'pedagogical_method',
        'svg_illustration',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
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
