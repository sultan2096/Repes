@extends('portal.layout')
@section('title', $post->localizedTitle() . ' — ' . __('repes.portal_title'))
@section('content')
<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
    <p><a href="{{ route('portal.posts') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">← {{ __('repes.portal.news') }}</a></p>
    <time class="mt-6 block text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
    <h1 class="mt-2 font-display text-3xl font-bold text-[#0B2D4A] sm:text-4xl">{{ $post->localizedTitle() }}</h1>
    @if($post->image)<img src="{{ Storage::url($post->image) }}" alt="{{ $post->localizedTitle() }}" class="mt-6 w-full rounded-[20px] object-cover shadow-md" loading="lazy">@endif
    <div class="prose prose-slate mt-6 max-w-none rounded-[20px] bg-white p-8 leading-relaxed text-slate-700 shadow-md">
        {!! nl2br(e(app()->getLocale() === 'en' && $post->body_en ? $post->body_en : $post->body_fr)) !!}
    </div>
</article>
@endsection
