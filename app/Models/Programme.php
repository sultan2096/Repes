<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Programme extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'start_date', 'end_date', 'total_budget', 'description', 'status'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_budget' => 'decimal:2',
        ];
    }

    public function resultats(): HasMany
    {
        return $this->hasMany(Resultat::class);
    }

    public function ptbas(): HasMany
    {
        return $this->hasMany(Ptba::class);
    }

    public function rapports(): HasMany
    {
        return $this->hasMany(Rapport::class);
    }
}
