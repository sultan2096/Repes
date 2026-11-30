<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $fillable = ['image_path', 'alt_fr', 'alt_en', 'caption_fr', 'caption_en', 'position', 'active', 'duration'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'duration' => 'integer'];
    }

    public function localizedAlt(): string
    {
        return app()->getLocale() === 'en' && $this->alt_en ? $this->alt_en : ($this->alt_fr ?? '');
    }

    public function localizedCaption(): ?string
    {
        return app()->getLocale() === 'en' && $this->caption_en ? $this->caption_en : $this->caption_fr;
    }

    public function imageUrl(): string
    {
        return str_starts_with($this->image_path, 'assets/') ? asset($this->image_path) : asset('storage/' . $this->image_path);
    }
}
