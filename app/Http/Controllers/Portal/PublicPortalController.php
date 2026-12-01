<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\SocialLink;
use Illuminate\Support\Facades\Storage;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Principle;
use App\Models\Programme;
use App\Models\Rapport;
use App\Services\SearchService;
use Illuminate\Http\Request;

class PublicPortalController extends Controller
{
    public function index()
    {
        $programme = Programme::with('resultats')->first();

        return view('portal.index', [
            'programme' => $programme,
            'posts' => Post::where('status', 'published')->latest('published_at')->limit(4)->get(),
            'terrainActivities' => \App\Models\Activite::with('resultat')->latest('start_date')->limit(3)->get(),
            'events' => Event::where('is_published', true)->where('starts_at', '>=', now())->orderBy('starts_at')->limit(3)->get(),
            'principles' => Principle::orderBy('position')->get(),
            'partners' => Partner::where('active', true)->orderBy('name')->get(),
            'publications' => Document::where('visibility', 'public')->where('status', 'published')->latest()->limit(3)->get(),
            'stats' => [
                'activites' => \App\Models\Activite::count(),
                'partenaires' => Partner::where('active', true)->count(),
                'resultats' => $programme?->resultats->count() ?? 0,
                'annees' => $programme ? ($programme->start_date ? $programme->start_date->format('Y') : '2026') . '–' . ($programme->end_date ? $programme->end_date->format('Y') : '2029') : '2026–2029',
            ],
            'programmePage' => Page::where('slug', 'programme')->first(),
            'heroSlides' => HeroSlide::where('active', true)->orderBy('position')->get(),
            'galleryItems' => GalleryItem::where('is_published', true)->orderBy('sort_order')->limit(6)->get(),
        ]);
    }

    public function posts()
    {
        $query = Post::where('status', 'published')->latest('published_at');
        if ($category = request('category')) {
            $query->where('category', $category);
        }
        if ($q = request('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('title_fr', 'like', '%' . $q . '%')
                    ->orWhere('title_en', 'like', '%' . $q . '%')
                    ->orWhere('body_fr', 'like', '%' . $q . '%')
                    ->orWhere('body_en', 'like', '%' . $q . '%');
            });
        }
        return view('portal.posts', [
            'posts' => $query->paginate(9)->withQueryString(),
            'categories' => Post::where('status', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function post(Post $post)
    {
        abort_unless($post->status === 'published', 404);
        $similar = Post::where('status', 'published')
            ->where('id', '!=', $post->id)
            ->when($post->category, fn ($q) => $q->where('category', $post->category))
            ->latest('published_at')->limit(3)->get();
        if ($similar->count() < 3) {
            $similar = $similar->merge(Post::where('status', 'published')
                ->where('id', '!=', $post->id)
                ->whereNotIn('id', $similar->pluck('id'))
                ->latest('published_at')->limit(3 - $similar->count())->get());
        }
        return view('portal.post', [
            'post' => $post,
            'similar' => $similar,
            'previous' => Post::where('status', 'published')->where('published_at', '<', $post->published_at)->latest('published_at')->first(),
            'next' => Post::where('status', 'published')->where('published_at', '>', $post->published_at)->oldest('published_at')->first(),
        ]);
    }

    public function agenda()
    {
        return view('portal.agenda', [
            'upcoming' => Event::where('is_published', true)->where('starts_at', '>=', now())->orderBy('starts_at')->paginate(10),
            'past' => Event::where('is_published', true)->where('starts_at', '<', now())->orderByDesc('starts_at')->limit(5)->get(),
        ]);
    }

    public function gallery()
    {
        return view('portal.gallery', ['items' => GalleryItem::where('is_published', true)->orderBy('sort_order')->get()]);
    }

    public function publications()
    {
        $query = Document::where('visibility', 'public')->where('status', 'published')->latest();
        if ($category = request('category')) {
            $query->where('category', $category);
        }
        if ($year = request('year')) {
            $query->whereYear('created_at', (int) $year);
        }
        if ($q = request('q')) {
            $query->where('title', 'like', '%' . $q . '%');
        }
        return view('portal.publications', [
            'documents' => $query->paginate(12)->withQueryString(),
            'reports' => Rapport::latest()->limit(8)->get(),
            'categories' => Document::where('visibility', 'public')->where('status', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'years' => Document::where('visibility', 'public')->where('status', 'published')->get(['created_at'])->map(fn ($d) => $d->created_at?->year)->filter()->unique()->sortDesc()->values(),
        ]);
    }

    public function partners()
    {
        return view('portal.partners', ['partners' => Partner::orderBy('name')->get()]);
    }

    public function page(string $slug)
    {
        abort_unless(in_array($slug, ['repes', 'principes', 'programme'], true), 404);
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();
        return view('portal.page', ['page' => $page, 'principles' => $slug === 'principes' ? Principle::orderBy('position')->get() : collect()]);
    }

    public function search(Request $request, SearchService $search)
    {
        $query = (string) $request->q;
        return view('portal.search', ['query' => $query, 'results' => $search->searchPublic($query)]);
    }

    public function contact()
    {
        return view('portal.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);
        ContactMessage::create($data);
        return back()->with('status', __('repes.portal.contact_sent'));
    }

    public function downloadPublication(Document $document)
    {
        abort_unless($document->visibility === 'public' && $document->status === 'published', 404);
        abort_unless(Storage::disk('local')->exists($document->file_path) || Storage::exists($document->file_path), 404);
        return Storage::download($document->file_path, $document->original_name ?: $document->title);
    }

    public function downloadReport(Rapport $report, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);
        $path = $format === 'pdf' ? $report->file_pdf : $report->file_excel;
        abort_unless($path && Storage::exists($path), 404);
        return Storage::download($path);
    }
}
