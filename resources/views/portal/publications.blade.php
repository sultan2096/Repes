@extends('portal.layout')
@section('title', __('repes.portal.publications') . ' — ' . __('repes.portal_title'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <h1 class="font-display text-3xl font-bold text-[#0B2D4A] sm:text-4xl">{{ __('repes.portal.publications') }}</h1>

    <form class="mt-6 flex flex-wrap gap-3" role="search">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('repes.ui.search_ph') }}" class="r-input max-w-xs" aria-label="{{ __('repes.ui.search') }}">
        @if($categories->isNotEmpty())
        <select name="category" class="r-input max-w-48" aria-label="{{ __('repes.ui.category') }}">
            <option value="">{{ __('repes.portal.all_categories') }}</option>
            @foreach($categories as $cat)<option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>@endforeach
        </select>
        @endif
        @if($years->isNotEmpty())
        <select name="year" class="r-input max-w-32" aria-label="{{ __('repes.ui.year') }}">
            <option value="">{{ __('repes.ui.year') }}</option>
            @foreach($years as $y)<option value="{{ $y }}" @selected((string) request('year') === (string) $y)>{{ $y }}</option>@endforeach
        </select>
        @endif
        <button class="r-btn-ghost !py-2">{{ __('repes.ui.filter') }}</button>
    </form>

    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($documents as $doc)
        <li class="flex flex-col rounded-[20px] bg-white p-6 shadow-md transition hover:-translate-y-1 hover:shadow-lg" data-reveal>
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#128C8A]/10 text-[#128C8A]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
                </span>
                <div class="min-w-0">
                    @if($doc->category)<span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $doc->category }}</span>@endif
                </div>
            </div>
            <h2 class="mt-3 flex-1 font-display text-base font-bold text-[#0B2D4A]">{{ $doc->title }}</h2>
            <p class="mt-1 text-xs text-slate-400">{{ $doc->created_at?->translatedFormat('d/m/Y') }}</p>
            <a href="{{ route('portal.publications.download', $doc) }}" class="r-btn-primary mt-4 !py-2 text-xs">{{ __('repes.ui.download') }}</a>
        </li>
        @empty
        <li class="col-span-full rounded-[20px] bg-white p-8 text-center text-slate-400 shadow">{{ __('repes.portal.no_documents') }}</li>
        @endforelse
    </ul>
    <div class="mt-8">{{ $documents->links() }}</div>

    <div class="mt-8 rounded-[20px] bg-white p-5 shadow-md"><x-share-buttons :title="__('repes.portal.publications')" /></div>

    @if($reports->isNotEmpty())
    <h2 class="mt-12 font-display text-2xl font-bold text-[#0B2D4A]">{{ __('repes.ui.reports') }}</h2>
    <ul class="mt-5 divide-y divide-slate-100 rounded-[20px] bg-white px-6 shadow-md">
        @foreach($reports as $report)
        <li class="flex flex-wrap items-center justify-between gap-3 py-4">
            <span class="font-semibold text-slate-700">{{ $report->title }}</span>
            <span class="flex gap-4 text-sm">
                <a class="r-link" href="{{ route('portal.reports.download', [$report, 'pdf']) }}">{{ __('repes.ui.pdf') }}</a>
                <a class="r-link" href="{{ route('portal.reports.download', [$report, 'excel']) }}">{{ __('repes.ui.excel') }}</a>
            </span>
        </li>
        @endforeach
    </ul>
    @endif
</section>
@endsection
