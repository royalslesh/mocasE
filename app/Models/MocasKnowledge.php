<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MocasKnowledge extends Model
{
    use HasFactory;

    protected $table = 'mocas_knowledge_base';

    protected $fillable = [
        'school_id',
        'type',
        'title',
        'trigger_question',
        'content',
        'category',
        'is_active',
        'priority',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
