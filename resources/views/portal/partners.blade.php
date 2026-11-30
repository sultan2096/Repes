@extends('portal.layout')
@section('title', __('repes.portal.partners') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.partners'), 'soustitre' => __('repes.portal.partners_subtitle')])
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @forelse($partners as $partner)
        <li class="rounded-[20px] bg-white p-6 text-center shadow-md transition hover:-translate-y-1 hover:shadow-lg">
            <h2 class="font-display text-base font-bold text-[#0B2D4A]">{{ $partner->organization ?: $partner->name }}</h2>
            @if($partner->organization)<p class="mt-1 text-sm text-slate-500">{{ $partner->name }}</p>@endif
        </li>
        @empty
        <li class="col-span-full rounded-[20px] bg-white p-10 text-center text-slate-400 shadow">{{ __('repes.portal.no_partners') }}</li>
        @endforelse
    </ul>
</section>
@endsection
