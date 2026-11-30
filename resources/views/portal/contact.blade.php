@extends('portal.layout')
@section('title', __('repes.portal.contact') . ' — ' . __('repes.portal_title'))
@section('content')
@include('portal._bandeau', ['titre' => __('repes.portal.contact')])
<section class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
    <form method="post" action="{{ route('portal.contact.send') }}" class="space-y-5 rounded-[22px] bg-white p-8 shadow-md">
        @csrf
        <div>
            <label for="name" class="text-sm font-semibold text-[#0B2D4A]">{{ __('repes.portal.contact_name') }}</label>
            <input id="name" name="name" value="{{ old('name') }}" required class="mt-1.5 w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
            @error('name')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="text-sm font-semibold text-[#0B2D4A]">{{ __('repes.portal.contact_email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required class="mt-1.5 w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
            @error('email')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="subject" class="text-sm font-semibold text-[#0B2D4A]">{{ __('repes.portal.contact_subject') }}</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required class="mt-1.5 w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
            @error('subject')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="message" class="text-sm font-semibold text-[#0B2D4A]">Message</label>
            <textarea id="message" name="message" rows="6" required class="mt-1.5 w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="w-full rounded-full bg-[#F2C300] px-7 py-3 font-semibold text-[#0B2D4A] shadow transition hover:-translate-y-0.5 hover:shadow-lg sm:w-auto">{{ __('repes.portal.contact_send') }}</button>
    </form>
</section>
@endsection
