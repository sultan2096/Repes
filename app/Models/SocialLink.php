<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialLink extends Model
{
    protected $fillable = ['network', 'url', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public static function networks(): array
    {
        return ['facebook', 'instagram', 'linkedin', 'youtube', 'tiktok', 'x'];
    }

    public function networkLabel(): string
    {
        return ucfirst($this->network);
    }
}
