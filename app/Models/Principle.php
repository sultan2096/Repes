<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Principle extends Model
{
    protected $fillable = ['position', 'title_fr', 'title_en', 'description_fr', 'description_en', 'is_provisional'];

    protected function casts(): array
    {
        return ['is_provisional' => 'boolean'];
    }

    public function localizedTitle(): string
    {
        return app()->getLocale() === 'en' && $this->title_en ? $this->title_en : $this->title_fr;
    }

    public function localizedDescription(): ?string
    {
        return app()->getLocale() === 'en' && $this->description_en ? $this->description_en : $this->description_fr;
    }
}
