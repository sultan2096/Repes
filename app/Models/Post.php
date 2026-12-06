<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $fillable = ['title_fr','title_en','body_fr','body_en','status','published_at','author_id','image','category','author_name','slug','images','video'];

    protected $casts = ['published_at' => 'datetime', 'images' => 'array'];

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

    public static function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        return str_starts_with($path, 'assets/') ? asset($path) : asset('storage/' . $path);
    }

    public function imageUrl(): ?string
    {
        return static::mediaUrl($this->image);
    }

    public function videoUrl(): ?string
    {
        return static::mediaUrl($this->video);
    }

    public function galleryUrls(): array
    {
        return collect($this->images ?? [])->map(fn ($p) => static::mediaUrl($p))->filter()->values()->all();
    }
}
