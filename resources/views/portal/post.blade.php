@extends('portal.layout')
@section('title', $post->localizedTitle() . ' — ' . __('repes.portal_title'))
@section('meta_description', Str::limit(strip_tags($post->localizedBody()), 160))
@section('og_type', 'article')
@if($post->image)@section('og_image', $post->imageUrl())@endif

@section('content')
@php
    $shareUrl = urlencode(url()->current());
    $shareTitle = urlencode($post->localizedTitle());
@endphp
<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
    <p><a href="{{ route('portal.posts') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">← {{ __('repes.portal.news') }}</a></p>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        @if($post->category)<span class="r-badge bg-[#128C8A]/10 text-[#128C8A]">{{ $post->category }}</span>@endif
        <time class="text-xs font-semibold uppercase tracking-wider text-slate-400" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
        <span class="text-xs text-slate-400">· {{ $post->authorLabel() }}</span>
    </div>

    <h1 class="mt-3 font-display text-3xl font-bold leading-tight text-[#0B2D4A] sm:text-4xl">{{ $post->localizedTitle() }}</h1>

    @if($post->image)<img src="{{ $post->imageUrl() }}" alt="{{ $post->localizedTitle() }}" class="mt-6 w-full rounded-[20px] object-cover shadow-md" loading="lazy">@endif

    <div class="prose prose-slate mt-6 max-w-none rounded-[20px] bg-white p-8 leading-relaxed text-slate-700 shadow-md">
        {!! nl2br(e($post->localizedBody())) !!}
    </div>

    @if($post->videoUrl())
    <video class="mt-6 w-full rounded-[20px] bg-black shadow-md" controls playsinline preload="metadata" src="{{ $post->videoUrl() }}"></video>
    @endif

    @if(count($post->galleryUrls()) > 1)
    <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-label="{{ __('repes.portal.gallery') }}">
        @foreach(array_slice($post->galleryUrls(), 1) as $url)
        <li><a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="{{ $post->localizedTitle() }}" loading="lazy" class="aspect-[4/3] w-full rounded-[16px] object-cover shadow-md transition hover:scale-[1.02]"></a></li>
        @endforeach
    </ul>
    @endif

    {{-- Partage --}}
    <div class="mt-6 flex flex-wrap items-center gap-3 rounded-[20px] bg-white p-5 shadow-md">
        <span class="text-sm font-semibold text-slate-500">{{ __('repes.portal.share') }}</span>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Partager sur Facebook" class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1877F2] text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><x-social-icon network="facebook" class="h-5 w-5" /></a>
        <a href="https://x.com/intent/post?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" title="X (Twitter)" aria-label="Partager sur X" class="flex h-10 w-10 items-center justify-center rounded-full bg-black text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><x-social-icon network="x" class="h-5 w-5" /></a>
        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" title="LinkedIn" aria-label="Partager sur LinkedIn" class="flex h-10 w-10 items-center justify-center rounded-full bg-[#0A66C2] text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><x-social-icon network="linkedin" class="h-5 w-5" /></a>
        <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" title="WhatsApp" aria-label="Partager sur WhatsApp" class="flex h-10 w-10 items-center justify-center rounded-full bg-[#25D366] text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><x-social-icon network="whatsapp" class="h-5 w-5" /></a>
        <button type="button" data-copy-link="{{ url()->current() }}" class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-600 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md" title="Copier le lien" aria-label="Copier le lien"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg></button>
    </div>

    {{-- Précédent / suivant --}}
    <nav class="mt-6 flex items-center justify-between gap-4 text-sm" aria-label="{{ __('repes.portal.news') }}">
        @if($previous)<a href="{{ route('portal.post', $previous) }}" class="r-link max-w-[45%] truncate">← {{ $previous->localizedTitle() }}</a>@else<span></span>@endif
        @if($next)<a href="{{ route('portal.post', $next) }}" class="r-link max-w-[45%] truncate text-right">{{ $next->localizedTitle() }} →</a>@endif
    </nav>
</article>

{{-- Actualités similaires --}}
@if($similar->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6" aria-labelledby="titre-similaires">
    <h2 id="titre-similaires" class="font-display text-2xl font-bold text-[#0B2D4A]">{{ __('repes.portal.similar_news') }}</h2>
    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($similar as $post)
        <article class="group overflow-hidden rounded-[20px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl" data-reveal>
            @if($post->image)<img src="{{ $post->imageUrl() }}" alt="" class="h-36 w-full object-cover" loading="lazy">@endif
            <div class="p-5">
                <time class="text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                <h3 class="mt-2 font-display text-base font-bold text-[#0B2D4A]">
                    <a href="{{ route('portal.post', $post) }}" class="transition group-hover:text-[#128C8A]">{{ $post->localizedTitle() }}</a>
                </h3>
            </div>
        </article>
        @endforeach
    </div>
</section>
@endif
@endsection
