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
}
