@extends('portal.layout')
@section('title', __('repes.portal.publications') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.publications')])
<section class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
    <h2 class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.documents') }}</h2>
    <ul class="mt-4 divide-y divide-slate-100 rounded-[20px] bg-white shadow-md">
        @forelse($documents as $d)
        <li class="flex items-center gap-4 p-5 transition hover:bg-slate-50">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#128C8A]/10 text-[#128C8A]" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
            </span>
            <div>
                <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $d->title }}</h3>
                <p class="text-xs text-slate-400">{{ $d->category }} · {{ $d->created_at?->translatedFormat('d/m/Y') }}</p>
            </div>
        </li>
        @empty
        <li class="p-10 text-center text-slate-400">{{ __('repes.portal.no_documents') }}</li>
        @endforelse
    </ul>
    <nav class="mt-6" aria-label="Pagination">{{ $documents->links() }}</nav>

    <h2 class="mt-12 font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.reports') }}</h2>
    <ul class="mt-4 divide-y divide-slate-100 rounded-[20px] bg-white shadow-md">
        @forelse($reports as $r)
        <li class="flex items-center gap-4 p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F2C300]/15 text-[#0B2D4A]" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/></svg>
            </span>
            <div>
                <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $r->title }}</h3>
                <p class="text-xs text-slate-400">{{ $r->generated_at?->translatedFormat('d/m/Y') }}</p>
            </div>
        </li>
        @empty
        <li class="p-10 text-center text-slate-400">{{ __('repes.portal.no_reports') }}</li>
        @endforelse
    </ul>
</section>
@endsection
