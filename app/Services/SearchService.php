<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;

class SearchService
{
    /**
     * Échappe les caractères spéciaux LIKE avec '!' comme caractère d'échappement
     * (déclaré explicitement via ESCAPE, portable SQLite et PostgreSQL).
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    public function searchPublic(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['documents' => collect(), 'posts' => collect()];
        }

        return [
            'documents' => $this->searchDocuments($query, 'public')->limit($limit)->get(),
            'posts' => $this->searchPosts($query)->limit($limit)->get(),
        ];
    }

    public function searchDocuments(string $query, ?string $visibility = null): Builder
    {
        $like = '%'.self::escapeLike($query).'%';
        $match = fn (Builder $q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("category LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("original_name LIKE ? ESCAPE '!'", [$like]);

        return Document::query()
            ->when($visibility, fn (Builder $q) => $q->where('visibility', $visibility))
            ->where($match);
    }

    public function searchPosts(string $query): Builder
    {
        $like = '%'.self::escapeLike($query).'%';

        return Post::where('status', 'published')->where(function (Builder $q) use ($like) {
            $q->whereRaw("title_fr LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("title_en LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("body_fr LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("body_en LIKE ? ESCAPE '!'", [$like]);
        });
    }
}
