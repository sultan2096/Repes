<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtbaChangeRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = ['ptba_id', 'requester_id', 'reason', 'status', 'reviewer_id', 'reviewed_at', 'review_comment'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function ptba(): BelongsTo
    {
        return $this->belongsTo(Ptba::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
