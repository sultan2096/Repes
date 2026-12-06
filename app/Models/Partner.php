<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = ['name','organization','email','active','logo'];
    protected function casts(): array { return ['active'=>'boolean']; }
    public function contacts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PartnerContact::class);
    }
}
