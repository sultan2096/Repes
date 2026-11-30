<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resultat extends Model
{
    use SoftDeletes;

    protected $fillable = ['programme_id', 'code', 'label', 'description'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function indicateurs(): HasMany
    {
        return $this->hasMany(Indicateur::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    /**
     * RG010 : moyenne pondérée par le budget. Retourne null si la somme
     * des budgets est nulle, cas non défini par le cahier des charges.
     */
    public function executionRate(): ?float
    {
        $activities = $this->activites()->with('avancements')->get();
        $totalBudget = (float) $activities->sum(fn ($activity) => (float) $activity->budget);

        if ($totalBudget <= 0) {
            return null;
        }

        $weighted = $activities->sum(fn ($activity) => $activity->currentRate() * (float) $activity->budget);

        return round($weighted / $totalBudget, 2);
    }
}
