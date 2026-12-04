<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VirtualLogbook extends Model
{
    protected $fillable = [
        'school_id',
        'classe_id',
        'teacher_id',
        'matiere_id',
        'log_date',
        'activities_done',
        'progression_percent',
        'remarks',
        'needs_or_requests',
        'status',
        'director_feedback',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'log_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function classe()
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
