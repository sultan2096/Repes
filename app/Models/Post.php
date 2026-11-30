<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $fillable = ['title_fr','title_en','body_fr','body_en','status','published_at','author_id','image','category','author_name','slug'];

    protected $casts = ['published_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (! $post->slug) {
                $base = Str::slug($post->title_fr) ?: 'actualite';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $post->id ?? 0)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $post->slug = $slug;
            }
        });
    }

    public function localizedTitle(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->title_en) ? $this->title_en : $this->title_fr;
    }

    public function localizedBody(): string
    {
        $en = app()->getLocale() === 'en';
        return ($en && $this->body_en) ? $this->body_en : $this->body_fr;
    }

    public function authorLabel(): string
    {
        return $this->author_name ?: 'REPES';
    }
}
