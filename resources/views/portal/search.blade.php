@extends('portal.layout')
@section('title', __('repes.common.search') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.common.search')])
<section class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
    <form method="get" action="{{ route('portal.search') }}" class="flex gap-3">
        <label for="q" class="sr-only">{{ __('repes.portal.search_placeholder') }}</label>
        <input id="q" name="q" value="{{ $query }}" placeholder="{{ __('repes.portal.search_placeholder') }}" autofocus class="flex-1 rounded-full border-slate-300 px-5 py-3 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
        <button class="rounded-full bg-[#0B2D4A] px-6 py-3 font-semibold text-white shadow transition hover:-translate-y-0.5">{{ __('repes.common.search') }}</button>
    </form>
    @if($query !== '')
    <h2 class="mt-10 font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.documents') }}</h2>
    <ul class="mt-3 divide-y divide-slate-100 rounded-[20px] bg-white shadow-md">
        @forelse($results['documents'] as $d)
        <li class="p-5"><h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $d->title }}</h3><p class="text-xs text-slate-400">{{ $d->category }}</p></li>
        @empty
        <li class="p-6 text-center text-sm text-slate-400">{{ __('repes.portal.no_results') }}</li>
        @endforelse
    </ul>
    <h2 class="mt-8 font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.news') }}</h2>
    <ul class="mt-3 divide-y divide-slate-100 rounded-[20px] bg-white shadow-md">
        @forelse($results['posts'] as $post)
        <li class="p-5"><a href="{{ route('portal.post', $post) }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ $post->localizedTitle() }}</a></li>
        @empty
        <li class="p-6 text-center text-sm text-slate-400">{{ __('repes.portal.no_results') }}</li>
        @endforelse
    </ul>
    @endif
</section>
@endsection
