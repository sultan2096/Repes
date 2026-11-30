<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['title_fr','title_en','body_fr','body_en','status','published_at','author_id','image'];

    protected $casts = ['published_at' => 'datetime'];

    public function localizedTitle(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->title_en) ? $this->title_en : $this->title_fr;
    }
}
