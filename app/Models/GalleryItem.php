<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $fillable = ['title_fr','title_en','image_path','is_published','sort_order'];

    protected $casts = ['is_published' => 'boolean'];

    public function localizedTitle(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->title_en) ? $this->title_en : $this->title_fr;
    }

    /**
     * URL publique de l'image : les visuels institutionnels seedes vivent dans
     * public/assets/, les televersements du back-office dans storage/app/public/.
     */
    public function imageUrl(): string
    {
        $path = $this->image_path;
        if (str_starts_with($path, 'assets/') || str_starts_with($path, 'build/')) {
            return asset($path);
        }
        return asset('storage/' . $path);
    }

    public function isVideo(): bool
    {
        return str_ends_with(strtolower($this->image_path), '.mp4');
    }
}
