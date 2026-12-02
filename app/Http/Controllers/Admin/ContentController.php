<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\Page;
use App\Models\Post;
use App\Models\Principle;
use App\Models\SocialLink;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index()
    {
        return view('admin.content.index', [
            'posts' => Post::latest()->paginate(10, ['*'], 'posts'),
            'pages' => Page::orderBy('slug')->get(),
            'events' => Event::orderByDesc('starts_at')->paginate(10, ['*'], 'events'),
            'gallery' => GalleryItem::orderBy('sort_order')->get(),
            'messages' => ContactMessage::latest()->paginate(10, ['*'], 'messages'),
            'principles' => Principle::orderBy('position')->get(),
            'heroSlides' => HeroSlide::orderBy('position')->get(),
            'socialLinks' => SocialLink::orderBy('position')->get(),
        ]);
    }

    public function storePost(Request $request)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'body_fr' => 'required|string',
            'body_en' => 'nullable|string',
            'action' => 'required|in:draft,publish',
            'image' => 'nullable|image|max:4096',
            'category' => 'nullable|string|max:100',
            'author_name' => 'nullable|string|max:255',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('posts', 'public');
        }
        $post = Post::create($data + [
            'author_id' => $request->user()->id,
            'status' => $data['action'] === 'publish' ? 'published' : 'draft',
            'published_at' => $data['action'] === 'publish' ? now() : null,
        ]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function updatePost(Request $request, Post $post)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'body_fr' => 'required|string',
            'body_en' => 'nullable|string',
            'action' => 'required|in:draft,publish,unpublish',
            'image' => 'nullable|image|max:4096',
            'category' => 'nullable|string|max:100',
            'author_name' => 'nullable|string|max:255',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('posts', 'public');
        }
        $post->fill(collect($data)->except('action')->toArray());
        if ($data['action'] === 'publish') {
            $post->status = 'published';
            $post->published_at ??= now();
        } elseif ($data['action'] === 'unpublish') {
            $post->status = 'draft';
        }
        $post->save();
        return back()->with('status', __('repes.content.saved'));
    }


    /**
     * Prévisualisation fidèle d'une actualité avant publication :
     * rendu avec le gabarit public, sans exiger le statut publié.
     */
    public function previewPost(Post $post)
    {
        return response()->view('portal.post', ['post' => $post, 'similar' => collect(), 'previous' => null, 'next' => null]);
    }

    public function updatePrinciple(Request $request, Principle $principle)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description_fr' => 'nullable|string|max:2000',
            'description_en' => 'nullable|string|max:2000',
        ]);
        $principle->update($data + ['is_provisional' => false]);
        \App\Support\AuditLogger::record('content.principle.updated', $principle);

        return back()->with('status', 'Principe mis à jour.');
    }

    public function updatePage(Request $request, Page $page)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'body_fr' => 'nullable|string',
            'body_en' => 'nullable|string',
            'is_published' => 'boolean',
        ]);
        $page->update($data + ['is_published' => $request->boolean('is_published')]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function storeEvent(Request $request)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description_fr' => 'nullable|string',
            'description_en' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'location' => 'nullable|string|max:255',
            'is_published' => 'boolean',
        ]);
        Event::create($data + ['is_published' => $request->boolean('is_published')]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function storeGalleryItem(Request $request)
    {
        $data = $request->validate([
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'image' => 'required|image|max:2048',
        ]);
        $path = $request->file('image')->store('gallery', 'public');
        GalleryItem::create([
            'title_fr' => $data['title_fr'] ?? null,
            'title_en' => $data['title_en'] ?? null,
            'image_path' => $path,
            'is_published' => true,
        ]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function updateEvent(Request $request, Event $event)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description_fr' => 'nullable|string',
            'description_en' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'location' => 'nullable|string|max:255',
            'is_published' => 'boolean',
        ]);
        $event->update($data + ['is_published' => $request->boolean('is_published')]);
        \App\Support\AuditLogger::record('content.event.updated', $event);
        return back()->with('status', __('repes.content.saved'));
    }

    public function destroyEvent(Event $event)
    {
        \App\Support\AuditLogger::record('content.event.deleted', $event);
        $event->delete();
        return back()->with('status', __('repes.content.event_deleted'));
    }

    public function updateGalleryItem(Request $request, GalleryItem $item)
    {
        $data = $request->validate([
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_published' => 'boolean',
        ]);
        $item->update([
            'title_fr' => $data['title_fr'] ?? $item->title_fr,
            'title_en' => $data['title_en'] ?? $item->title_en,
            'sort_order' => $data['sort_order'] ?? $item->sort_order,
            'is_published' => $request->boolean('is_published'),
        ]);
        \App\Support\AuditLogger::record('content.gallery.updated', $item);
        return back()->with('status', __('repes.content.saved'));
    }

    public function destroyGalleryItem(GalleryItem $item)
    {
        \App\Support\AuditLogger::record('content.gallery.deleted', $item);
        \Illuminate\Support\Facades\Storage::disk('public')->delete($item->image_path);
        $item->delete();
        return back()->with('status', __('repes.content.gallery_deleted'));
    }

    public function markMessageRead(ContactMessage $message)
    {
        $message->update(['read_at' => now()]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function storeHeroSlide(Request $request)
    {
        $data = $request->validate([
            'alt_fr' => 'nullable|string|max:255',
            'alt_en' => 'nullable|string|max:255',
            'caption_fr' => 'nullable|string|max:255',
            'caption_en' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:1|max:50',
            'duration' => 'nullable|integer|min:3000|max:15000',
            'image' => 'required|image|max:4096',
        ]);
        $path = $request->file('image')->store('hero', 'public');
        HeroSlide::create([
            'image_path' => $path,
            'alt_fr' => $data['alt_fr'] ?? null,
            'alt_en' => $data['alt_en'] ?? null,
            'caption_fr' => $data['caption_fr'] ?? null,
            'caption_en' => $data['caption_en'] ?? null,
            'position' => $data['position'] ?? ((HeroSlide::max('position') ?? 0) + 1),
            'duration' => $data['duration'] ?? 6000,
            'active' => true,
        ]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function updateHeroSlide(Request $request, HeroSlide $slide)
    {
        $data = $request->validate([
            'alt_fr' => 'nullable|string|max:255',
            'alt_en' => 'nullable|string|max:255',
            'caption_fr' => 'nullable|string|max:255',
            'caption_en' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:1|max:50',
            'duration' => 'nullable|integer|min:3000|max:15000',
            'active' => 'nullable|boolean',
            'image' => 'nullable|image|max:4096',
        ]);
        if ($request->hasFile('image')) {
            $slide->image_path = $request->file('image')->store('hero', 'public');
        }
        $slide->fill([
            'alt_fr' => $data['alt_fr'] ?? $slide->alt_fr,
            'alt_en' => $data['alt_en'] ?? $slide->alt_en,
            'caption_fr' => $data['caption_fr'] ?? $slide->caption_fr,
            'caption_en' => $data['caption_en'] ?? $slide->caption_en,
            'position' => $data['position'] ?? $slide->position,
            'duration' => $data['duration'] ?? $slide->duration,
            'active' => $request->boolean('active'),
        ])->save();
        return back()->with('status', __('repes.content.saved'));
    }

    public function destroyHeroSlide(HeroSlide $slide)
    {
        $slide->delete();
        return back()->with('status', __('repes.content.saved'));
    }

    public function storeSocialLink(Request $request)
    {
        $data = $request->validate([
            'network' => 'required|unique:social_links,network|in:' . implode(',', SocialLink::networks()),
            'url' => 'required|url|max:500',
            'position' => 'nullable|integer|min:1|max:50',
        ]);
        SocialLink::create($data + [
            'position' => $data['position'] ?? ((SocialLink::max('position') ?? 0) + 1),
            'active' => true,
        ]);
        return back()->with('status', __('repes.content.saved'));
    }

    public function updateSocialLink(Request $request, SocialLink $link)
    {
        $data = $request->validate([
            'network' => 'required|in:' . implode(',', SocialLink::networks()) . '|unique:social_links,network,' . $link->id,
            'url' => 'required|url|max:500',
            'position' => 'nullable|integer|min:1|max:50',
        ]);
        $link->fill($data);
        $link->active = $request->boolean('active');
        $link->save();
        return back()->with('status', __('repes.content.saved'));
    }

    public function destroySocialLink(SocialLink $link)
    {
        $link->delete();
        return back()->with('status', __('repes.content.saved'));
    }
}
