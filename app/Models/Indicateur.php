<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Indicateur extends Model
{
    use SoftDeletes;

    protected $fillable = ['resultat_id', 'label', 'unit', 'target', 'actual', 'baseline', 'frequency'];

    protected function casts(): array
    {
        return [
            'target' => 'decimal:2',
            'actual' => 'decimal:2',
            'baseline' => 'decimal:2',
        ];
    }

    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    public function achievementRate(): ?float
    {
        if ((float) $this->target <= 0) {
            return null;
        }

        return round(((float) $this->actual / (float) $this->target) * 100, 2);
    }
}
