<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetLine extends Model
{
    protected $fillable = ['activite_id', 'resultat_id', 'label', 'planned_amount'];

    protected function casts(): array
    {
        return ['planned_amount' => 'decimal:2'];
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function consumedAmount(): float
    {
        return (float) $this->expenses()->sum('amount');
    }
}
