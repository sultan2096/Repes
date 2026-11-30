<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activite extends Model
{
    use SoftDeletes;

    public const STATUS_PLANNED = 'planned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_IN_VALIDATION = 'in_validation';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_LATE = 'late';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'ptba_id', 'resultat_id', 'title', 'description', 'start_date', 'end_date',
        'status', 'budget', 'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
        ];
    }

    public function ptba(): BelongsTo
    {
        return $this->belongsTo(Ptba::class);
    }

    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function avancements(): HasMany
    {
        return $this->hasMany(Avancement::class);
    }

    public function validatedAvancements(): HasMany
    {
        return $this->avancements()->where('status', Avancement::STATUS_VALIDATED);
    }

    public function latestValidatedAvancement(): ?Avancement
    {
        return $this->validatedAvancements()->latest('validated_at')->latest('id')->first();
    }

    public function currentRate(): float
    {
        return (float) ($this->latestValidatedAvancement()?->rate ?? 0);
    }

    public function hasPendingAvancement(): bool
    {
        return $this->avancements()->where('status', Avancement::STATUS_PENDING)->exists();
    }

    public function isOverdue(): bool
    {
        return $this->end_date->isPast()
            && ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    public function markLateIfOverdue(): bool
    {
        if (! $this->isOverdue() || $this->status === self::STATUS_LATE) {
            return false;
        }

        $this->forceFill(['status' => self::STATUS_LATE])->save();

        return true;
    }
}
