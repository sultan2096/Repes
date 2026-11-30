<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportTemplate extends Model
{
    protected $fillable = ['key', 'name', 'type', 'configuration', 'active'];

    protected function casts(): array
    {
        return ['configuration' => 'array', 'active' => 'boolean'];
    }
}
