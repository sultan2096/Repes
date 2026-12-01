<x-app-layout>
<x-slot name="header">{{ __('repes.content.title') }}</x-slot>

<div class="space-y-8">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="r-error" role="alert">{{ $errors->first() }}</div>@endif

    {{-- Actualités --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.news') }}</h3>
        <form method="post" action="{{ route('admin.content.posts.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 border-b border-slate-100 pb-6">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <input name="title_fr" placeholder="Titre (FR)" class="r-input" required aria-label="Titre (FR)">
                <input name="title_en" placeholder="Title (EN)" class="r-input" aria-label="Title (EN)">
            </div>
            <textarea name="body_fr" rows="4" placeholder="Texte (FR) — mise en forme simple, un paragraphe par ligne" class="r-input" required aria-label="Texte (FR)"></textarea>
            <textarea name="body_en" rows="4" placeholder="Text (EN)" class="r-input" aria-label="Text (EN)"></textarea>
            <div class="grid gap-4 md:grid-cols-2">
                <input name="category" placeholder="Catégorie (ex. Communiqué, Événement)" class="r-input" aria-label="Catégorie">
                <input name="author_name" placeholder="Auteur (défaut : REPES)" class="r-input" aria-label="Auteur">
            </div>
            <div class="r-field max-w-sm">
                <label for="post-image" class="r-label">Image</label>
                <input id="post-image" type="file" name="image" accept="image/*" class="r-input file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            </div>
            <div class="flex gap-3">
                <button name="action" value="draft" class="r-btn-ghost">{{ __('repes.content.save_draft') }}</button>
                <button name="action" value="publish" class="r-btn-accent">{{ __('repes.content.publish') }}</button>
            </div>
        </form>

        <div class="mt-4 divide-y divide-slate-100">
            @foreach($posts as $post)
            <details class="group py-3">
                <summary class="flex cursor-pointer flex-wrap items-center gap-3 text-sm">
                    @if($post->image)<img src="{{ asset('storage/'.$post->image) }}" alt="" class="h-10 w-14 rounded-lg object-cover">@endif
                    <span class="font-semibold text-slate-700">{{ $post->title_fr }}</span>
                    <x-status-badge :status="$post->status" />
                    <span class="text-xs text-slate-400">{{ $post->published_at?->format('d/m/Y') }}</span>
                    <a href="{{ route('admin.content.posts.preview', $post) }}" target="_blank" rel="noopener" class="r-link text-xs">{{ __('repes.content.preview') }}</a>
                </summary>
                <form method="post" action="{{ route('admin.content.posts.update',$post) }}" enctype="multipart/form-data" class="mt-3 grid gap-3">
                    @csrf @method('patch')
                    <div class="grid gap-3 md:grid-cols-2">
                        <input name="title_fr" value="{{ $post->title_fr }}" class="r-input" required aria-label="Titre (FR)">
                        <input name="title_en" value="{{ $post->title_en }}" class="r-input" aria-label="Title (EN)">
                    </div>
                    <textarea name="body_fr" rows="4" class="r-input" required aria-label="Texte (FR)">{{ $post->body_fr }}</textarea>
                    <textarea name="body_en" rows="4" class="r-input" aria-label="Text (EN)">{{ $post->body_en }}</textarea>
                    <div class="grid gap-3 md:grid-cols-2">
                        <input name="category" value="{{ $post->category }}" placeholder="Catégorie" class="r-input" aria-label="Catégorie">
                        <input name="author_name" value="{{ $post->author_name }}" placeholder="Auteur" class="r-input" aria-label="Auteur">
                    </div>
                    <input type="file" name="image" accept="image/*" class="r-input max-w-sm file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" aria-label="Image">
                    <div class="flex flex-wrap gap-3">
                        <button name="action" value="draft" class="r-btn-ghost !px-4 !py-2 text-xs">{{ __('repes.common.save') }}</button>
                        <button name="action" value="publish" class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.content.publish') }}</button>
                        @if($post->status==='published')<button name="action" value="unpublish" class="r-btn-ghost !px-4 !py-2 text-xs">{{ __('repes.content.unpublish') }}</button>@endif
                    </div>
                </form>
            </details>
            @endforeach
        </div>
        <div class="mt-4">{{ $posts->appends(request()->except('posts'))->links() }}</div>
    </section>

    {{-- Pages --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.pages') }}</h3>
        <div class="mt-4 divide-y divide-slate-100">
            @foreach($pages as $page)
            <details class="py-3">
                <summary class="flex cursor-pointer flex-wrap items-center gap-3 text-sm">
                    <span class="font-semibold text-slate-700">{{ $page->slug }}</span>
                    @if($page->is_published)<span class="r-badge bg-emerald-100 text-emerald-700">{{ __('repes.content.published') }}</span>
                    @else<span class="r-badge bg-slate-100 text-slate-500">{{ __('repes.content.draft') }}</span>@endif
                </summary>
                <form method="post" action="{{ route('admin.content.pages.update',$page) }}" class="mt-3 grid gap-3">
                    @csrf @method('patch')
                    <div class="grid gap-3 md:grid-cols-2">
                        <input name="title_fr" value="{{ $page->title_fr }}" class="r-input" required aria-label="Titre (FR)">
                        <input name="title_en" value="{{ $page->title_en }}" class="r-input" aria-label="Title (EN)">
                    </div>
                    <textarea name="body_fr" rows="6" class="r-input" aria-label="Texte (FR)">{{ $page->body_fr }}</textarea>
                    <textarea name="body_en" rows="6" class="r-input" aria-label="Text (EN)">{{ $page->body_en }}</textarea>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                        <input type="checkbox" name="is_published" value="1" class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]" @checked($page->is_published)>
                        {{ __('repes.content.published') }}
                    </label>
                    <div><button class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.common.save') }}</button></div>
                </form>
            </details>
            @endforeach
        </div>
    </section>

    {{-- Événements --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.events') }}</h3>
        <form method="post" action="{{ route('admin.content.events.store') }}" class="mt-5 grid gap-4 border-b border-slate-100 pb-6">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <input name="title_fr" placeholder="Titre (FR)" class="r-input" required aria-label="Titre (FR)">
                <input name="title_en" placeholder="Title (EN)" class="r-input" aria-label="Title (EN)">
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <div class="r-field">
                    <label for="ev-start" class="r-label">{{ __('repes.ui.start') }}</label>
                    <input id="ev-start" type="datetime-local" name="starts_at" class="r-input" required>
                </div>
                <div class="r-field">
                    <label for="ev-end" class="r-label">{{ __('repes.ui.end') }}</label>
                    <input id="ev-end" type="datetime-local" name="ends_at" class="r-input">
                </div>
                <div class="r-field">
                    <label for="ev-loc" class="r-label">{{ __('repes.content.location') }}</label>
                    <input id="ev-loc" name="location" class="r-input">
                </div>
            </div>
            <textarea name="description_fr" rows="3" placeholder="Description (FR)" class="r-input" aria-label="Description (FR)"></textarea>
            <textarea name="description_en" rows="3" placeholder="Description (EN)" class="r-input" aria-label="Description (EN)"></textarea>
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="is_published" value="1" checked class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]">
                {{ __('repes.content.published') }}
            </label>
            <div><button class="r-btn-accent">{{ __('repes.common.create') }}</button></div>
        </form>
        <div class="divide-y divide-slate-100 text-sm">
            @foreach($events as $event)
            <details class="group py-3">
                <summary class="flex cursor-pointer flex-wrap items-center gap-3">
                    <span class="r-badge bg-[#0B2D4A]/5 font-mono text-[#0B2D4A]">{{ $event->starts_at->format('d/m/Y H:i') }}</span>
                    <span class="font-semibold text-slate-700">{{ $event->title_fr }}</span>
                    @if($event->location)<span class="text-xs text-slate-400">{{ $event->location }}</span>@endif
                    <x-status-badge :status="$event->is_published ? 'published' : 'draft'" />
                </summary>
                <form method="post" action="{{ route('admin.content.events.update', $event) }}" class="mt-3 grid gap-3">
                    @csrf @method('patch')
                    <div class="grid gap-3 md:grid-cols-2">
                        <input name="title_fr" value="{{ $event->title_fr }}" class="r-input" required aria-label="Titre (FR)">
                        <input name="title_en" value="{{ $event->title_en }}" class="r-input" aria-label="Title (EN)">
                    </div>
                    <textarea name="description_fr" rows="2" class="r-input" aria-label="Description (FR)">{{ $event->description_fr }}</textarea>
                    <textarea name="description_en" rows="2" class="r-input" aria-label="Description (EN)">{{ $event->description_en }}</textarea>
                    <div class="grid gap-3 md:grid-cols-3">
                        <input type="datetime-local" name="starts_at" value="{{ $event->starts_at?->format('Y-m-d\TH:i') }}" class="r-input" required aria-label="Début">
                        <input type="datetime-local" name="ends_at" value="{{ $event->ends_at?->format('Y-m-d\TH:i') }}" class="r-input" aria-label="Fin">
                        <input name="location" value="{{ $event->location }}" class="r-input" aria-label="Lieu">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="is_published" value="1" @checked($event->is_published) class="rounded border-slate-300">
                        {{ __('repes.content.published_visible') }}
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <button class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.common.save') }}</button>
                    </div>
                </form>
                <form method="post" action="{{ route('admin.content.events.destroy', $event) }}" class="mt-2" data-confirm="{{ __('repes.content.confirm_delete_event') }}">
                    @csrf @method('delete')
                    <button class="r-btn-ghost !px-4 !py-2 text-xs text-red-600">{{ __('repes.common.delete') }}</button>
                </form>
            </details>
            @endforeach
        </div>
        <div class="mt-4">{{ $events->appends(request()->except('events'))->links() }}</div>
    </section>

    {{-- Galerie --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.gallery') }}</h3>
        <form method="post" action="{{ route('admin.content.gallery.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 border-b border-slate-100 pb-6">
            @csrf
            <input type="file" name="image" accept="image/*" required class="r-input max-w-sm file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" aria-label="Image">
            <div class="grid gap-4 md:grid-cols-2">
                <input name="title_fr" placeholder="Titre (FR)" class="r-input" aria-label="Titre (FR)">
                <input name="title_en" placeholder="Title (EN)" class="r-input" aria-label="Title (EN)">
            </div>
            <div><button class="r-btn-accent">{{ __('repes.common.create') }}</button></div>
        </form>
        <div class="mt-5 flex flex-wrap gap-4">
            @foreach($gallery as $item)
            <figure class="w-44">
                <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title_fr }}" class="w-full rounded-2xl object-cover shadow-sm">
                <figcaption class="mt-1 truncate text-xs text-slate-500">{{ $item->title_fr }}</figcaption>
                <form method="post" action="{{ route('admin.content.gallery.update', $item) }}" class="mt-2 grid gap-1.5 text-xs">
                    @csrf @method('patch')
                    <input name="title_fr" value="{{ $item->title_fr }}" class="r-input !py-1 !text-xs" aria-label="Titre (FR)" placeholder="Titre (FR)">
                    <input name="title_en" value="{{ $item->title_en }}" class="r-input !py-1 !text-xs" aria-label="Title (EN)" placeholder="Title (EN)">
                    <input type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" max="999" class="r-input !py-1 !text-xs" aria-label="Ordre" placeholder="Ordre">
                    <label class="flex items-center gap-1.5 text-slate-600">
                        <input type="checkbox" name="is_published" value="1" @checked($item->is_published) class="rounded border-slate-300">
                        {{ __('repes.content.published_visible') }}
                    </label>
                    <button class="r-btn-ghost !px-3 !py-1 text-xs">{{ __('repes.common.save') }}</button>
                </form>
                <form method="post" action="{{ route('admin.content.gallery.destroy', $item) }}" class="mt-1" data-confirm="{{ __('repes.content.confirm_delete_photo') }}">
                    @csrf @method('delete')
                    <button class="r-btn-ghost !px-3 !py-1 text-xs text-red-600">{{ __('repes.common.delete') }}</button>
                </form>
            </figure>
            @endforeach
        </div>
    </section>

    
    {{-- Diaporama du bandeau d'accueil --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.hero_slides') }}</h3>
        <form method="post" action="{{ route('admin.content.hero.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 border-b border-slate-100 pb-6">
            @csrf
            <input type="file" name="image" accept="image/*" required class="r-input max-w-sm file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" aria-label="Image">
            <div class="grid gap-4 md:grid-cols-2">
                <input name="alt_fr" placeholder="{{ __('repes.content.alt_fr') }}" class="r-input" aria-label="{{ __('repes.content.alt_fr') }}">
                <input name="alt_en" placeholder="{{ __('repes.content.alt_en') }}" class="r-input" aria-label="{{ __('repes.content.alt_en') }}">
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <input name="caption_fr" placeholder="{{ __('repes.content.caption_fr') }}" class="r-input" aria-label="{{ __('repes.content.caption_fr') }}">
                <input name="caption_en" placeholder="{{ __('repes.content.caption_en') }}" class="r-input" aria-label="{{ __('repes.content.caption_en') }}">
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="r-field">
                    <label for="hs-pos" class="r-label">{{ __('repes.content.position') }}</label>
                    <input id="hs-pos" type="number" name="position" min="1" max="50" class="r-input">
                </div>
                <div class="r-field">
                    <label for="hs-dur" class="r-label">{{ __('repes.content.duration_ms') }}</label>
                    <input id="hs-dur" type="number" name="duration" min="3000" max="15000" step="500" value="6000" class="r-input">
                </div>
            </div>
            <div><button class="r-btn-accent">{{ __('repes.content.slide_add') }}</button></div>
        </form>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($heroSlides as $slide)
            <div class="overflow-hidden rounded-2xl border border-slate-200">
                <img src="{{ $slide->imageUrl() }}" alt="{{ $slide->alt_fr }}" class="h-32 w-full object-cover">
                <form method="post" action="{{ route('admin.content.hero.update', $slide) }}" enctype="multipart/form-data" class="grid gap-2 p-3 text-xs">
                    @csrf @method('patch')
                    <input name="caption_fr" value="{{ $slide->caption_fr }}" placeholder="{{ __('repes.content.caption_fr') }}" class="r-input !py-1.5 text-xs" aria-label="{{ __('repes.content.caption_fr') }}">
                    <input name="caption_en" value="{{ $slide->caption_en }}" placeholder="{{ __('repes.content.caption_en') }}" class="r-input !py-1.5 text-xs" aria-label="{{ __('repes.content.caption_en') }}">
                    <input name="alt_fr" value="{{ $slide->alt_fr }}" placeholder="{{ __('repes.content.alt_fr') }}" class="r-input !py-1.5 text-xs" aria-label="{{ __('repes.content.alt_fr') }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="number" name="position" value="{{ $slide->position }}" min="1" max="50" class="r-input !w-16 !py-1.5 text-xs" aria-label="{{ __('repes.content.position') }}">
                        <input type="number" name="duration" value="{{ $slide->duration }}" min="3000" max="15000" step="500" class="r-input !w-24 !py-1.5 text-xs" aria-label="{{ __('repes.content.duration_ms') }}">
                        <label class="flex items-center gap-1 font-semibold text-slate-500">
                            <input type="checkbox" name="active" value="1" class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]" @checked($slide->active)>
                            {{ __('repes.partners.active') }}
                        </label>
                    </div>
                    <input type="file" name="image" accept="image/*" class="r-input !py-1 text-xs" aria-label="Image">
                    <div class="flex items-center gap-2">
                        <button class="r-btn-primary !px-3 !py-1.5 text-xs">{{ __('repes.common.save') }}</button>
                    </div>
                </form>
                <form method="post" action="{{ route('admin.content.hero.destroy', $slide) }}" data-confirm="Supprimer cette diapositive ?" class="px-3 pb-3">
                    @csrf @method('delete')
                    <button class="r-btn-danger !px-3 !py-1.5 text-xs">{{ __('repes.common.delete') }}</button>
                </form>
            </div>
            @endforeach
        </div>
    </section>

    {{-- Principes de la Charte --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.portal.charter_title') }}</h3>
        <p class="mt-1 text-sm text-slate-400">{{ __('repes.portal.provisional_notice') }}</p>
        <div class="mt-4 divide-y divide-slate-100">
            @foreach($principles as $principle)
            <form method="post" action="{{ route('admin.content.principles.update',$principle) }}" class="grid gap-3 py-4">
                @csrf @method('patch')
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F2C300]/20 font-display text-sm font-bold text-[#0B2D4A]" aria-hidden="true">{{ str_pad($principle->position,2,'0',STR_PAD_LEFT) }}</span>
                    <input name="title_fr" value="{{ $principle->title_fr }}" class="r-input flex-1" placeholder="Titre FR" aria-label="Titre FR">
                    <input name="title_en" value="{{ $principle->title_en }}" class="r-input flex-1" placeholder="Title EN" aria-label="Title EN">
                    <button class="r-btn-primary !px-4 !py-2 text-xs">{{ __('repes.common.save') }}</button>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <input name="description_fr" value="{{ $principle->description_fr }}" class="r-input" placeholder="Description FR (optionnelle)" aria-label="Description FR">
                    <input name="description_en" value="{{ $principle->description_en }}" class="r-input" placeholder="Description EN (optional)" aria-label="Description EN">
                </div>
            </form>
            @endforeach
        </div>
    </section>

    {{-- Messages de contact --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.content.messages') }}</h3>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($messages as $message)
            <div class="py-4 {{ $message->read_at ? 'opacity-60' : '' }}">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-semibold text-[#0B2D4A]">{{ $message->subject }}</span>
                    <span class="text-xs text-slate-400">{{ $message->name }} ({{ $message->email }}) · {{ $message->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <p class="mt-2 text-sm text-slate-600">{{ $message->message }}</p>
                @unless($message->read_at)
                <form method="post" action="{{ route('admin.content.messages.read',$message) }}" class="mt-2">
                    @csrf @method('patch')
                    <button class="r-link text-xs">{{ __('repes.content.mark_read') }}</button>
                </form>
                @endunless
            </div>
            @empty
            <div class="r-empty">{{ __('repes.content.no_messages') }}</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $messages->appends(request()->except('messages'))->links() }}</div>
    </section>
</div>
{{-- Réseaux sociaux --}}
<section class="r-card mt-8" aria-labelledby="titre-social-admin">
    <h2 id="titre-social-admin" class="font-display text-lg font-bold text-[#0B2D4A]">Réseaux sociaux</h2>
    <table class="r-table mt-4">
        <thead><tr><th>Réseau</th><th>URL</th><th>Ordre</th><th>Actif</th><th></th></tr></thead>
        <tbody>
        @foreach($socialLinks as $link)
        <tr>
            <td colspan="5" class="!p-0">
                <form method="post" action="{{ route('admin.content.social.update', $link) }}" class="flex flex-wrap items-center gap-3 p-3">
                    @csrf @method('PATCH')
                    <select name="network" class="r-input !w-32">
                        @foreach(\App\Models\SocialLink::networks() as $net)<option value="{{ $net }}" @selected($link->network === $net)>{{ ucfirst($net) }}</option>@endforeach
                    </select>
                    <input name="url" value="{{ $link->url }}" class="r-input flex-1" required>
                    <input name="position" type="number" value="{{ $link->position }}" class="r-input !w-20" min="1">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked($link->active) class="rounded"> Actif</label>
                    <button class="r-btn-primary !py-1.5 text-xs">Enregistrer</button>
                </form>
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    <form method="post" action="{{ route('admin.content.social.store') }}" class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-4">
        @csrf
        <select name="network" class="r-input !w-36" required>
            @foreach(\App\Models\SocialLink::networks() as $net)<option value="{{ $net }}">{{ ucfirst($net) }}</option>@endforeach
        </select>
        <input name="url" placeholder="https://…" class="r-input flex-1" required>
        <input name="position" type="number" placeholder="Ordre" class="r-input !w-24" min="1">
        <button class="r-btn-primary !py-2 text-sm">Ajouter</button>
    </form>
</section>
</x-app-layout>


