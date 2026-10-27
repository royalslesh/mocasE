<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    protected $fillable = [
        'note',
        'eleve_id',
        'matiere_id',
        'classe_id',
        'enseignant_id',
        'sequence',
        'tri',
        'date',
    ];

    protected static function booted()
    {
        static::creating(function ($note) {
            if (empty($note->date)) {
                $note->date = now()->toDateString();
            }
        });
    }

    public function eleve()
    {
        return $this->belongsTo(Eleve::class);
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class);
    }
}
