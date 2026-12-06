<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActualitesSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::orderBy('id')->value('id');

        $articles = json_decode(file_get_contents(database_path('seeders/data/actualites.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach ($articles as $a) {
            $images = array_map(fn ($n) => "assets/repes/actualites/{$n}.webp", $a['images']);
            Post::firstOrCreate(['slug' => $a['slug']], [
                'title_fr' => $a['title'],
                'body_fr' => $a['body'],
                'category' => $a['category'],
                'status' => 'published',
                'published_at' => $a['date'] . ' 09:00:00',
                'author_name' => 'REPES',
                'author_id' => $authorId,
                'image' => $images[0] ?? null,
                'images' => $images ?: null,
                'video' => isset($a['video']) ? "assets/repes/actualites/{$a['video']}" : null,
            ]);
        }

        foreach ([
            ['assets/repes/galerie/galerie-1.webp', 'La pêche artisanale en images', 'Small-scale fisheries in pictures', 1],
            ['assets/repes/galerie/peche-artisanale-video.mp4', 'La pêche artisanale en vidéo', 'Small-scale fisheries on video', 2],
            ['assets/repes/galerie/galerie-2.webp', 'La pêche artisanale en images', 'Small-scale fisheries in pictures', 3],
            ['assets/repes/galerie/galerie-3.webp', 'La pêche artisanale en images', 'Small-scale fisheries in pictures', 4],
        ] as [$path, $fr, $en, $order]) {
            GalleryItem::firstOrCreate(['image_path' => $path], [
                'title_fr' => $fr, 'title_en' => $en, 'sort_order' => $order, 'is_published' => true,
            ]);
        }
    }
}
