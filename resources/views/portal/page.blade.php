@extends('portal.layout')
@section('title', $page->localizedTitle() . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => $page->localizedTitle()])
<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
    @php($body = app()->getLocale() === 'en' && $page->body_en ? $page->body_en : $page->body_fr)
    <div class="prose prose-slate max-w-none rounded-[22px] bg-white p-8 leading-relaxed text-slate-700 shadow-md">
        {!! nl2br(e($body)) !!}
    </div>
    @if($page->slug === 'principes' && ($principles ?? collect())->isNotEmpty())
    <ul class="mt-8 grid gap-4 sm:grid-cols-2">
        @foreach($principles as $principle)
        <li class="rounded-[18px] bg-white p-5 shadow-md transition hover:-translate-y-1 hover:shadow-lg">
            <span class="font-display text-2xl font-bold text-[#128C8A]">{{ str_pad($principle->position, 2, '0', STR_PAD_LEFT) }}</span>
            <h2 class="mt-2 text-sm font-semibold text-[#0B2D4A]">{{ $principle->localizedTitle() }}</h2>
            @if($principle->localizedDescription())<p class="mt-1 text-xs text-slate-500">{{ $principle->localizedDescription() }}</p>@endif
        </li>
        @endforeach
    </ul>
    @if($principles->contains('is_provisional', true))
        <p class="mt-4 text-xs italic text-slate-400">{{ __('repes.portal.provisional_notice') }}</p>
    @endif
    @endif
</article>
@endsection
