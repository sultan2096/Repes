<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title_fr','title_en','description_fr','description_en','starts_at','ends_at','location','is_published'];

    protected $casts = ['starts_at' => 'datetime','ends_at' => 'datetime','is_published' => 'boolean'];

    public function localizedTitle(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->title_en) ? $this->title_en : $this->title_fr;
    }
}
