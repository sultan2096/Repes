<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.content.title') }}</h2></x-slot>
<div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
@if($errors->any())<div class="p-3 bg-red-100 rounded">{{ $errors->first() }}</div>@endif

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.content.news') }}</h3>
<form method="post" action="{{ route('admin.content.posts.store') }}" enctype="multipart/form-data" class="space-y-2 border-b pb-4 mb-4">@csrf
<input name="title_fr" placeholder="Titre (FR)" class="border rounded p-2 w-full" required>
<input name="title_en" placeholder="Title (EN)" class="border rounded p-2 w-full">
<textarea name="body_fr" rows="4" placeholder="Texte (FR) — mise en forme simple, un paragraphe par ligne" class="border rounded p-2 w-full" required></textarea>
<textarea name="body_en" rows="4" placeholder="Text (EN)" class="border rounded p-2 w-full"></textarea>
<button name="action" value="draft" class="px-3 py-2 border rounded">{{ __('repes.content.save_draft') }}</button>
<button name="action" value="publish" class="px-3 py-2 bg-[#128C8A] text-white rounded">{{ __('repes.content.publish') }}</button></form>
@foreach($posts as $post)<details class="border-b py-2"><summary><strong>{{ $post->title_fr }}</strong> — <span class="text-sm">{{ $post->status }} · {{ $post->published_at?->format('d/m/Y') }}</span></summary>
<form method="post" action="{{ route('admin.content.posts.update',$post) }}" class="space-y-2 mt-2">@csrf @method('patch')
<input name="title_fr" value="{{ $post->title_fr }}" class="border rounded p-2 w-full" required>
<input name="title_en" value="{{ $post->title_en }}" class="border rounded p-2 w-full">
<textarea name="body_fr" rows="4" class="border rounded p-2 w-full" required>{{ $post->body_fr }}</textarea>
<textarea name="body_en" rows="4" class="border rounded p-2 w-full">{{ $post->body_en }}</textarea>
<button name="action" value="draft" class="px-3 py-1 border rounded text-sm">{{ __('repes.common.save') }}</button>
<button name="action" value="publish" class="px-3 py-1 bg-[#128C8A] text-white rounded text-sm">{{ __('repes.content.publish') }}</button>
@if($post->status==='published')<button name="action" value="unpublish" class="px-3 py-1 border rounded text-sm">{{ __('repes.content.unpublish') }}</button>@endif</form></details>@endforeach
{{ $posts->appends(request()->except('posts'))->links() }}</section>

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.content.pages') }}</h3>
@foreach($pages as $page)<details class="border-b py-2"><summary><strong>{{ $page->slug }}</strong> — {{ $page->is_published ? __('repes.content.published') : __('repes.content.draft') }}</summary>
<form method="post" action="{{ route('admin.content.pages.update',$page) }}" class="space-y-2 mt-2">@csrf @method('patch')
<input name="title_fr" value="{{ $page->title_fr }}" class="border rounded p-2 w-full" required>
<input name="title_en" value="{{ $page->title_en }}" class="border rounded p-2 w-full">
<textarea name="body_fr" rows="6" class="border rounded p-2 w-full">{{ $page->body_fr }}</textarea>
<textarea name="body_en" rows="6" class="border rounded p-2 w-full">{{ $page->body_en }}</textarea>
<label class="text-sm"><input type="checkbox" name="is_published" value="1" @checked($page->is_published)> {{ __('repes.content.published') }}</label>
<button class="px-3 py-1 bg-[#128C8A] text-white rounded text-sm">{{ __('repes.common.save') }}</button></form></details>@endforeach</section>

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.content.events') }}</h3>
<form method="post" action="{{ route('admin.content.events.store') }}" class="space-y-2 border-b pb-4 mb-4">@csrf
<input name="title_fr" placeholder="Titre (FR)" class="border rounded p-2 w-full" required>
<input name="title_en" placeholder="Title (EN)" class="border rounded p-2 w-full">
<input type="datetime-local" name="starts_at" class="border rounded p-2" required>
<input type="datetime-local" name="ends_at" class="border rounded p-2">
<input name="location" placeholder="{{ __('repes.content.location') }}" class="border rounded p-2 w-full">
<textarea name="description_fr" rows="3" placeholder="Description (FR)" class="border rounded p-2 w-full"></textarea>
<textarea name="description_en" rows="3" placeholder="Description (EN)" class="border rounded p-2 w-full"></textarea>
<label class="text-sm"><input type="checkbox" name="is_published" value="1" checked> {{ __('repes.content.published') }}</label>
<button class="px-3 py-2 bg-[#128C8A] text-white rounded">{{ __('repes.common.create') }}</button></form>
@foreach($events as $event)<p class="border-b py-1">{{ $event->starts_at->format('d/m/Y H:i') }} — <strong>{{ $event->title_fr }}</strong>@if($event->location) · {{ $event->location }}@endif</p>@endforeach
{{ $events->appends(request()->except('events'))->links() }}</section>

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.content.gallery') }}</h3>
<form method="post" action="{{ route('admin.content.gallery.store') }}" enctype="multipart/form-data" class="space-y-2 border-b pb-4 mb-4">@csrf
<input type="file" name="image" accept="image/*" required>
<input name="title_fr" placeholder="Titre (FR)" class="border rounded p-2 w-full">
<input name="title_en" placeholder="Title (EN)" class="border rounded p-2 w-full">
<button class="px-3 py-2 bg-[#128C8A] text-white rounded">{{ __('repes.common.create') }}</button></form>
<div class="flex flex-wrap gap-3">@foreach($gallery as $item)<div class="w-32"><img src="{{ asset('storage/'.$item->image_path) }}" class="rounded w-full"><p class="text-xs">{{ $item->title_fr }}</p></div>@endforeach</div></section>

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.portal.charter_title') }}</h3>
<p class="text-sm text-gray-500 mb-3">{{ __('repes.portal.provisional_notice') }}</p>
@foreach($principles as $principle)
<form method="post" action="{{ route('admin.content.principles.update',$principle) }}" class="space-y-2 border-b py-3">@csrf @method('patch')
<div class="flex gap-2 items-center"><span class="font-bold text-[#128C8A] w-8">{{ str_pad($principle->position,2,'0',STR_PAD_LEFT) }}</span>
<input name="title_fr" value="{{ $principle->title_fr }}" class="border rounded px-2 py-1 flex-1" placeholder="Titre FR">
<input name="title_en" value="{{ $principle->title_en }}" class="border rounded px-2 py-1 flex-1" placeholder="Title EN">
<button class="bg-[#0B2D4A] text-white px-3 py-1 rounded">{{ __('repes.common.save') }}</button></div>
<input name="description_fr" value="{{ $principle->description_fr }}" class="border rounded px-2 py-1 w-full" placeholder="Description FR (optionnelle)">
<input name="description_en" value="{{ $principle->description_en }}" class="border rounded px-2 py-1 w-full" placeholder="Description EN (optional)">
</form>
@endforeach
</section>

<section class="bg-white p-4 rounded shadow"><h3 class="font-bold text-lg">{{ __('repes.content.messages') }}</h3>
@forelse($messages as $message)<div class="border-b py-2 {{ $message->read_at ? 'opacity-60' : '' }}"><p><strong>{{ $message->subject }}</strong> — {{ $message->name }} ({{ $message->email }}) · {{ $message->created_at->format('d/m/Y H:i') }}</p><p class="text-sm">{{ $message->message }}</p>@unless($message->read_at)<form method="post" action="{{ route('admin.content.messages.read',$message) }}">@csrf @method('patch')<button class="text-sm text-[#128C8A]">{{ __('repes.content.mark_read') }}</button></form>@endunless</div>@empty<p>{{ __('repes.content.no_messages') }}</p>@endforelse
{{ $messages->appends(request()->except('messages'))->links() }}</section>
</div></x-app-layout>
