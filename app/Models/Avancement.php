<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Avancement extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'activite_id', 'author_id', 'rate', 'comment', 'status',
        'validated_by', 'validated_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'validated_at' => 'datetime'];
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function attachments()
    {
        return $this->hasMany(AvancementAttachment::class)->orderBy('created_at');
    }
}
