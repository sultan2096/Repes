<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SearchService
{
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
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $query).'%';

        return Document::query()
            ->when($visibility, fn (Builder $q) => $q->where('visibility', $visibility))
            ->where(function (Builder $q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('original_name', 'like', $like);
            });
    }

    public function searchPosts(string $query): Builder
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $query).'%';

        return Post::where('status', 'published')->where(function (Builder $q) use ($like) {
            $q->where('title_fr', 'like', $like)
                ->orWhere('title_en', 'like', $like)
                ->orWhere('body_fr', 'like', $like)
                ->orWhere('body_en', 'like', $like);
        });
    }
}
