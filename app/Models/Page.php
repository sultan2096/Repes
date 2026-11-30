<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['slug','title_fr','title_en','body_fr','body_en','is_published'];

    protected $casts = ['is_published' => 'boolean'];

    public function localizedTitle(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->title_en) ? $this->title_en : $this->title_fr;
    }
}
