<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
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
            'posts' => Post::where('status', 'published')->latest('published_at')->limit(3)->get(),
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
        ]);
    }

    public function posts()
    {
        return view('portal.posts', ['posts' => Post::where('status', 'published')->latest('published_at')->paginate(9)]);
    }

    public function post(Post $post)
    {
        abort_unless($post->status === 'published', 404);
        return view('portal.post', ['post' => $post]);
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
        return view('portal.publications', [
            'documents' => Document::where('visibility', 'public')->where('status', 'published')->latest()->paginate(12),
            'reports' => Rapport::latest()->limit(8)->get(),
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
}
