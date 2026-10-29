<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MocasNotification extends Model
{
    protected $fillable = [
        'user_id', 'school_id', 'type', 'reference_key',
        'payload', 'message', 'priority', 'read_at', 'task_resolved',
    ];

    protected $casts = [
        'payload'       => 'array',
        'read_at'       => 'datetime',
        'task_resolved' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null && !$this->task_resolved;
    }
}
