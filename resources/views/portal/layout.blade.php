<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
<meta charset="utf-8">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/repes/logos/favicon-32.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/repes/logos/favicon-180.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/repes/logos/favicon-192.png') }}">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', __('repes.portal_title'))</title>
<meta name="description" content="@yield('meta_description', __('repes.portal.intro'))">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="REPES DIGITAL">
<meta property="og:title" content="@yield('title', __('repes.portal_title'))">
<meta property="og:description" content="@yield('meta_description', __('repes.portal.intro'))">
<meta property="og:url" content="{{ url()->current() }}">
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="@yield('title', __('repes.portal_title'))">
<meta name="twitter:description" content="@yield('meta_description', __('repes.portal.intro'))">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F3F6F8] font-sans text-slate-800 antialiased">
@php
    $socialLinks = \App\Models\SocialLink::where('active', true)->orderBy('position')->get();
@endphp


{{-- Bande tricolore du Sénégal --}}
<div class="flex h-1.5 w-full" role="presentation" aria-hidden="true">
    <div class="w-1/3 bg-[#00853F]"></div>
    <div class="w-1/3 bg-[#FDEF42]"></div>
    <div class="w-1/3 bg-[#E31B23]"></div>
</div>

{{-- En-tête institutionnel --}}
<header class="bg-[#0B2D4A] text-white shadow-lg" x-data="{ open: false }">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('portal.index') }}" class="flex items-center gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F2C300] rounded">
            <img src="{{ asset('assets/repes/logos/repes-logo.jpg') }}" alt="{{ __('repes.portal_title') }}" class="h-12 w-12 rounded-xl bg-white object-contain p-1">
            <span class="leading-tight">
                <span class="block font-display text-xl font-bold tracking-wide">REPES</span>
                <span class="hidden text-[11px] text-white/70 sm:block">{{ __('repes.portal.tagline') }}</span>
            </span>
        </a>

        {{-- Menu bureau --}}
        <nav class="hidden items-center gap-1 text-sm lg:flex" aria-label="{{ __('repes.portal.main_nav') }}">
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->routeIs('portal.index') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.index') }}">{{ __('repes.portal.home') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300]" href="{{ route('portal.index') }}#programme">{{ __('repes.portal.programme') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->is('pages/repes') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.page', 'repes') }}">REPES</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->is('pages/principes') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.page', 'principes') }}">{{ __('repes.portal.charter') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->routeIs('portal.posts') || request()->routeIs('portal.post') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.posts') }}">{{ __('repes.portal.news') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->routeIs('portal.publications') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.publications') }}">{{ __('repes.portal.publications') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->routeIs('portal.agenda') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.agenda') }}">{{ __('repes.portal.agenda') }}</a>
            <a class="rounded-full px-3 py-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] {{ request()->routeIs('portal.contact') ? 'bg-white/15 font-semibold' : '' }}" href="{{ route('portal.contact') }}">{{ __('repes.portal.contact') }}</a>
        </nav>

        <div class="flex items-center gap-3">
            {{-- Réseaux sociaux officiels --}}
            @if($socialLinks->isNotEmpty())
            <div class="hidden items-center gap-1.5 xl:flex" aria-label="{{ __('repes.portal.follow_us') }}">
                @foreach($socialLinks as $link)
                <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="flex h-8 w-8 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-[#F2C300] focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ $link->networkLabel() }}">
                    <x-social-icon :network="$link->network" class="h-4 w-4" />
                </a>
                @endforeach
            </div>
            @endif

            {{-- Sélecteur de langue --}}
            <div class="hidden items-center rounded-full border border-white/25 text-xs font-semibold sm:flex" role="group" aria-label="{{ __('repes.language') }}">
                <a href="/lang/fr" class="rounded-l-full px-2.5 py-1.5 {{ app()->getLocale() === 'fr' ? 'bg-white text-[#0B2D4A]' : 'text-white/80 hover:text-white' }}" @if(app()->getLocale() === 'fr') aria-current="true" @endif>FR</a>
                <a href="/lang/en" class="rounded-r-full px-2.5 py-1.5 {{ app()->getLocale() === 'en' ? 'bg-white text-[#0B2D4A]' : 'text-white/80 hover:text-white' }}" @if(app()->getLocale() === 'en') aria-current="true" @endif>EN</a>
            </div>
            <a href="{{ route('login') }}" class="hidden rounded-full bg-[#F2C300] px-5 py-2 text-sm font-semibold text-[#0B2D4A] shadow transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-white sm:inline-block">{{ __('repes.portal.login') }}</a>

            {{-- Bouton menu mobile --}}
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="menu-mobile" class="rounded-lg p-2 transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300] lg:hidden" aria-label="{{ __('repes.portal.menu') }}">
                <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>

    {{-- Menu mobile repliable (Alpine) --}}
    <nav id="menu-mobile" x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="border-t border-white/10 px-4 pb-4 lg:hidden" aria-label="{{ __('repes.portal.main_nav') }}">
        <div class="flex flex-col gap-1 pt-3 text-sm">
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.index') }}">{{ __('repes.portal.home') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.index') }}#programme">{{ __('repes.portal.programme') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.page', 'repes') }}">REPES</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.page', 'principes') }}">{{ __('repes.portal.charter') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.posts') }}">{{ __('repes.portal.news') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.publications') }}">{{ __('repes.portal.publications') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.agenda') }}">{{ __('repes.portal.agenda') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.gallery') }}">{{ __('repes.portal.gallery') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.partners') }}">{{ __('repes.portal.partners') }}</a>
            <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('portal.contact') }}">{{ __('repes.portal.contact') }}</a>
            <div class="mt-2 flex items-center gap-3 border-t border-white/10 pt-3">
                <a href="/lang/fr" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ app()->getLocale() === 'fr' ? 'bg-white text-[#0B2D4A]' : 'border border-white/30' }}">FR</a>
                <a href="/lang/en" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ app()->getLocale() === 'en' ? 'bg-white text-[#0B2D4A]' : 'border border-white/30' }}">EN</a>
                <a href="{{ route('login') }}" class="ml-auto rounded-full bg-[#F2C300] px-5 py-2 text-sm font-semibold text-[#0B2D4A]">{{ __('repes.portal.login') }}</a>
            </div>
        </div>
    </nav>
</header>

<main id="contenu">
@if(session('status'))
    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6">
        <p class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    </div>
@endif
@yield('content')
</main>

{{-- Pied de page institutionnel --}}
<footer class="mt-16 bg-[#0B2D4A] text-white">
    <div class="flex h-1 w-full" aria-hidden="true">
        <div class="w-1/3 bg-[#00853F]"></div>
        <div class="w-1/3 bg-[#FDEF42]"></div>
        <div class="w-1/3 bg-[#E31B23]"></div>
    </div>
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
        <div>
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/repes/logos/repes-logo.jpg') }}" alt="" class="h-10 w-10 rounded-lg bg-white object-contain p-1" aria-hidden="true">
                <span class="font-display text-lg font-bold">REPES</span>
            </div>
            <p class="mt-4 text-sm leading-relaxed text-white/70">{{ __('repes.portal.footer_about') }}</p>
        </div>
        <nav aria-label="{{ __('repes.portal.programme') }}">
            <h2 class="font-display text-sm font-semibold uppercase tracking-wider text-[#F2C300]">{{ __('repes.portal.programme') }}</h2>
            <ul class="mt-4 space-y-2 text-sm text-white/75">
                <li><a class="transition hover:text-white" href="{{ route('portal.index') }}#programme">{{ __('repes.portal.programme') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.page', 'principes') }}">{{ __('repes.portal.charter') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.publications') }}">{{ __('repes.portal.publications') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.partners') }}">{{ __('repes.portal.partners') }}</a></li>
            </ul>
        </nav>
        <nav aria-label="{{ __('repes.portal.network') }}">
            <h2 class="font-display text-sm font-semibold uppercase tracking-wider text-[#F2C300]">{{ __('repes.portal.network') }}</h2>
            <ul class="mt-4 space-y-2 text-sm text-white/75">
                <li><a class="transition hover:text-white" href="{{ route('portal.page', 'repes') }}">REPES</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.posts') }}">{{ __('repes.portal.news') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.agenda') }}">{{ __('repes.portal.agenda') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.gallery') }}">{{ __('repes.portal.gallery') }}</a></li>
            </ul>
        </nav>
        <div>
            <h2 class="font-display text-sm font-semibold uppercase tracking-wider text-[#F2C300]">{{ __('repes.portal.contact') }}</h2>
            <ul class="mt-4 space-y-2 text-sm text-white/75">
                <li><a class="transition hover:text-white" href="https://www.assemblee.sn/fr" target="_blank" rel="noopener noreferrer">{{ __('repes.portal.footer_address') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('portal.contact') }}">{{ __('repes.portal.contact_form') }}</a></li>
                <li><a class="transition hover:text-white" href="{{ route('login') }}">{{ __('repes.portal.secure_area') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10 py-5 text-center text-xs text-white/50">
        @if($socialLinks->isNotEmpty())
        <div class="mb-6 flex items-center gap-3">
            <span class="text-sm font-semibold text-white/80">{{ __('repes.portal.follow_us') }}</span>
            @foreach($socialLinks as $link)
            <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-[#F2C300] hover:text-[#0B2D4A]" aria-label="{{ $link->networkLabel() }}">
                <x-social-icon :network="$link->network" class="h-4 w-4" />
            </a>
            @endforeach
        </div>
        @endif
        REPES DIGITAL — {{ __('repes.portal.footer_rights') }} © {{ date('Y') }}
    </div>
</footer>
<x-repes-ai-chatbot />
<script>
document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy-link]');
    if (!btn) return;
    var url = btn.getAttribute('data-copy-link');
    var done = function () {
        btn.classList.add('!bg-emerald-600');
        setTimeout(function () { btn.classList.remove('!bg-emerald-600'); }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done).catch(function () {});
    } else {
        var ta = document.createElement('textarea');
        ta.value = url; document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); done(); } catch (err) {}
        document.body.removeChild(ta);
    }
});
</script>
</body>
</html>
