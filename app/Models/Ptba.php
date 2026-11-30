<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ptba extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';

    protected $table = 'ptba';

    protected $fillable = ['programme_id', 'year', 'status', 'validated_at', 'validated_by'];

    protected function casts(): array
    {
        return ['validated_at' => 'datetime'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(PtbaChangeRequest::class);
    }

    public function isValidated(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }

    public function canBeModified(): bool
    {
        if (! $this->isValidated()) {
            return true;
        }

        return $this->changeRequests()->where('status', PtbaChangeRequest::STATUS_APPROVED)->exists();
    }
}
