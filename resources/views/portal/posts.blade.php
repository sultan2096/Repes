@extends('portal.layout')
@section('title', __('repes.portal.news') . ' — ' . __('repes.portal_title'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <h1 class="font-display text-3xl font-bold text-[#0B2D4A] sm:text-4xl">{{ __('repes.portal.news') }}</h1>

    <form class="mt-6 flex flex-wrap gap-3" role="search">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('repes.ui.search_ph') }}" class="r-input max-w-xs" aria-label="{{ __('repes.ui.search') }}">
        @if($categories->isNotEmpty())
        <select name="category" class="r-input max-w-48" aria-label="Catégorie">
            <option value="">{{ __('repes.portal.all_categories') }}</option>
            @foreach($categories as $cat)<option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>@endforeach
        </select>
        @endif
        <button class="r-btn-ghost !py-2">{{ __('repes.ui.filter') }}</button>
    </form>

    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($posts as $post)
        <article class="group flex flex-col overflow-hidden rounded-[20px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl" data-reveal>
            @if($post->image)<img src="{{ Storage::url($post->image) }}" alt="" class="h-44 w-full object-cover" loading="lazy">
            @else<div class="h-44 bg-gradient-to-br from-[#0B2D4A] to-[#128C8A]" aria-hidden="true"></div>@endif
            <div class="flex flex-1 flex-col p-5">
                <div class="flex flex-wrap items-center gap-2">
                    @if($post->category)<span class="r-badge bg-[#128C8A]/10 text-[#128C8A]">{{ $post->category }}</span>@endif
                    <time class="text-xs font-semibold uppercase tracking-wider text-slate-400" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                </div>
                <h2 class="mt-2 font-display text-lg font-bold text-[#0B2D4A]">
                    <a href="{{ route('portal.post', $post) }}" class="transition group-hover:text-[#128C8A]">{{ $post->localizedTitle() }}</a>
                </h2>
                <p class="mt-2 flex-1 text-sm text-slate-500">{{ Str::limit($post->localizedBody(), 120) }}</p>
                <span class="mt-3 text-xs text-slate-400">{{ $post->authorLabel() }}</span>
            </div>
        </article>
        @empty
        <p class="col-span-full rounded-[20px] bg-white p-8 text-center text-slate-400 shadow">{{ __('repes.portal.no_news') }}</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $posts->links() }}</div>
</section>
@endsection
