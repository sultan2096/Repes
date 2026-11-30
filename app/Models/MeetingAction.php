<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingAction extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_DONE = 'done';

    protected $fillable = ['meeting_id', 'title', 'owner_id', 'due_date', 'status', 'completed_at', 'last_reminded_at'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime', 'last_reminded_at' => 'datetime'];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OPEN && $this->due_date->isPast();
    }
}
