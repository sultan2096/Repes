@extends('portal.layout')
@section('title', __('repes.portal.agenda') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.agenda')])
<section class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
    <ul class="space-y-4">
        @forelse($upcoming as $event)
        <li class="flex flex-col gap-4 rounded-[20px] bg-white p-6 shadow-md transition hover:-translate-y-1 hover:shadow-lg sm:flex-row">
            <time class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-[#F2C300]/15 text-[#0B2D4A]" datetime="{{ $event->starts_at->toDateString() }}">
                <span class="font-display text-2xl font-bold leading-none">{{ $event->starts_at->format('d') }}</span>
                <span class="text-[11px] font-semibold uppercase">{{ $event->starts_at->translatedFormat('M Y') }}</span>
            </time>
            <div class="flex-1">
                <h2 class="font-display text-lg font-bold text-[#0B2D4A]">{{ $event->localizedTitle() }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $event->starts_at->format('H:i') }}@if($event->ends_at) → {{ $event->ends_at->format('H:i') }}@endif @if($event->location)· {{ $event->location }}@endif</p>
                @php($desc = app()->getLocale() === 'en' && $event->description_en ? $event->description_en : $event->description_fr)
                @if($desc)<div class="mt-2 text-sm leading-relaxed text-slate-600">{!! nl2br(e($desc)) !!}</div>@endif
            </div>
        </li>
        @empty
        <li class="rounded-[20px] bg-white p-10 text-center text-slate-400 shadow">{{ __('repes.portal.no_events') }}</li>
        @endforelse
    </ul>
    <nav class="mt-8" aria-label="Pagination">{{ $upcoming->links() }}</nav>
    @if($past->isNotEmpty())
    <h2 class="mt-12 font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.past_events') }}</h2>
    <ul class="mt-4 space-y-2 text-sm text-slate-600">
        @foreach($past as $event)<li><time datetime="{{ $event->starts_at->toDateString() }}" class="font-semibold text-[#128C8A]">{{ $event->starts_at->format('d/m/Y') }}</time> — {{ $event->localizedTitle() }}</li>@endforeach
    </ul>
    @endif
</section>
    <div class="mt-8 rounded-[20px] bg-white p-5 shadow-md"><x-share-buttons :title="__('repes.portal.agenda')" /></div>
@endsection
