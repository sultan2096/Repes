@extends('portal.layout')

@section('title', __('repes.portal.news') . ' — ' . __('repes.portal_title'))

@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.news')])
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    @if($posts->isEmpty())
        <p class="rounded-[20px] bg-white p-10 text-center text-slate-400 shadow">{{ __('repes.portal.no_news') }}</p>
    @else
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($posts as $post)
        <article class="group flex flex-col overflow-hidden rounded-[20px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl">
            <div class="h-40 bg-gradient-to-br from-[#0B2D4A] to-[#128C8A] bg-cover bg-center" @if($post->image) style="background-image:url('{{ Storage::url($post->image) }}')" @endif role="img" aria-label="{{ $post->localizedTitle() }}"></div>
            <div class="flex flex-1 flex-col p-5">
                <time class="text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                <h2 class="mt-2 font-display text-lg font-bold text-[#0B2D4A]">
                    <a href="{{ route('portal.post', $post) }}" class="transition group-hover:text-[#128C8A]">{{ $post->localizedTitle() }}</a>
                </h2>
                <p class="mt-2 flex-1 text-sm text-slate-500">{{ Str::limit(app()->getLocale() === 'en' && $post->body_en ? $post->body_en : $post->body_fr, 120) }}</p>
                <a href="{{ route('portal.post', $post) }}" class="mt-4 text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.read_more') }} →</a>
            </div>
        </article>
        @endforeach
    </div>
    <nav class="mt-8" aria-label="Pagination">{{ $posts->links() }}</nav>
    @endif
</section>
@endsection
