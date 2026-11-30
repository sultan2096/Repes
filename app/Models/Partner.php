<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = ['name','organization','email','active'];
    protected function casts(): array { return ['active'=>'boolean']; }
}
