@extends('portal.layout')
@section('title', __('repes.portal.gallery') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.gallery')])
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($items as $item)
        <li class="overflow-hidden rounded-[20px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-lg">
            @if($item->isVideo())
            <video class="h-56 w-full bg-black object-cover" controls playsinline preload="metadata" src="{{ $item->imageUrl() }}#t=0.5"></video>
            @else
            <img class="h-56 w-full object-cover" loading="lazy" src="{{ $item->imageUrl() }}" alt="{{ $item->localizedTitle() }}">
            @endif
            @if($item->title_fr)<p class="p-4 text-sm font-semibold text-[#0B2D4A]">{{ $item->localizedTitle() }}</p>@endif
        </li>
        @empty
        <li class="col-span-full rounded-[20px] bg-white p-10 text-center text-slate-400 shadow">{{ __('repes.portal.no_photos') }}</li>
        @endforelse
    </ul>
</section>
@endsection
