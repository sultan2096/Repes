<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Principle;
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
        ]);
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


    public function updatePrinciple(Request $request, Principle $principle)
    {
        $data = $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description_fr' => 'nullable|string|max:2000',
            'description_en' => 'nullable|string|max:2000',
        ]);
        $principle->update($data + ['is_provisional' => false]);
        \App\Services\AuditLogger::record('content.principle.updated', $principle);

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

    public function markMessageRead(ContactMessage $message)
    {
        $message->update(['read_at' => now()]);
        return back()->with('status', __('repes.content.saved'));
    }
}
