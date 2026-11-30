<?php

namespace App\Services\Ai;

use App\Models\Document;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Principle;
use App\Models\Programme;
use App\Models\Resultat;
use Illuminate\Support\Facades\Storage;

/**
 * Exporte le corpus PUBLIC de REPES AI en JSON pour le service Python.
 * Règle absolue : uniquement des contenus publics publiés — jamais de documents
 * internes, parlementaires, financiers ou de données personnelles.
 */
class CorpusExporter
{
    public function export(): array
    {
        $chunks = [];

        foreach (Programme::all() as $programme) {
            $this->add($chunks, 'programme', $programme->title ?? 'Programme REPES', implode("\n", array_filter([
                $programme->title, $programme->description ?? '',
            ])), route('portal.index'));
        }
        foreach (Resultat::with('indicateurs')->get() as $result) {
            $indicators = $result->indicateurs->map(fn ($i) => ($i->name_fr ?? $i->name ?? '') . ' : ' . ($i->baseline ?? '') . ' → ' . ($i->target ?? ''))->implode("\n");
            $this->add($chunks, 'programme', $result->title_fr ?? 'Résultat', implode("\n", array_filter([
                $result->title_fr, $result->title_en, $result->description_fr, $result->description_en, $indicators,
            ])), route('portal.index'));
        }
        foreach (Principle::orderBy('position')->get() as $p) {
            $this->add($chunks, 'principe', $p->title_fr, implode("\n", array_filter([$p->title_fr, $p->title_en, $p->description_fr, $p->description_en])), route('portal.index') . '#principes');
        }
        foreach (Post::where('status', 'published')->get() as $post) {
            $this->add($chunks, 'actualite', $post->title_fr, implode("\n", array_filter([
                $post->title_fr, $post->title_en, $post->body_fr, $post->body_en, $post->category,
            ])), route('portal.post', $post));
        }
        foreach (Page::where('is_published', true)->get() as $page) {
            $this->add($chunks, 'page', $page->title_fr ?? $page->slug, implode("\n", array_filter([
                $page->title_fr, $page->title_en, $page->body_fr, $page->body_en,
            ])), route('portal.page', $page->slug));
        }
        foreach (Event::where('is_published', true)->get() as $event) {
            $this->add($chunks, 'evenement', $event->title_fr, implode("\n", array_filter([
                $event->title_fr, $event->title_en, $event->description_fr, $event->description_en,
                $event->location, optional($event->starts_at)->format('d/m/Y'),
            ])), route('portal.agenda'));
        }
        // Documents UNIQUEMENT publics + publiés — jamais internal/parliamentary
        foreach (Document::where('visibility', 'public')->where('status', 'published')->get() as $doc) {
            $this->add($chunks, 'publication', $doc->title, implode("\n", array_filter([
                $doc->title, $doc->category,
            ])), route('portal.publications'));
        }
        foreach (Partner::where('active', true)->get() as $partner) {
            $this->add($chunks, 'partenaire', $partner->name, implode("\n", array_filter([
                $partner->name, $partner->organization ?? '',
            ])), route('portal.partners'));
        }
        foreach (GalleryItem::where('is_published', true)->get() as $item) {
            $this->add($chunks, 'galerie', $item->title_fr ?? 'Photo', implode("\n", array_filter([$item->title_fr, $item->title_en])), route('portal.gallery'));
        }

        Storage::put('ai-corpus/corpus.json', json_encode($chunks, JSON_UNESCAPED_UNICODE));

        return ['chunks' => count($chunks)];
    }

    private function add(array &$chunks, string $type, string $title, string $text, string $url): void
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
        if (strlen($text) < 30) {
            return;
        }
        // Découpe en passages de ~1200 caractères pour le RAG
        foreach (str_split($text, 1200) as $part) {
            $chunks[] = ['type' => $type, 'title' => $title, 'text' => $part, 'url' => $url];
        }
    }
}
