<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/repes/logos/favicon-32.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/repes/logos/favicon-180.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/repes/logos/favicon-192.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'REPES DIGITAL') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
</head>
<body class="bg-[#F3F6F8] font-sans antialiased" x-data="{ sidebarOpen: false }">
@php
    $user = auth()->user();
    $repesEnabled = fn (string $f) => \App\Support\Repes::enabled($f);
@endphp

<div class="flex min-h-screen">
    {{-- Sidebar mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#0B2D4A] text-white transition-transform duration-200 lg:static lg:translate-x-0"
           :class="{ 'translate-x-0': sidebarOpen }" aria-label="{{ __('repes.nav.main') ?? 'Navigation' }}">
        {{-- Logo --}}
        <div>
            <div class="flex h-1 w-full" aria-hidden="true">
                <div class="w-1/3 bg-[#00853F]"></div><div class="w-1/3 bg-[#FDEF42]"></div><div class="w-1/3 bg-[#E31B23]"></div>
            </div>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-4">
                <img src="{{ asset('assets/repes/logos/repes-logo.jpg') }}" alt="" class="h-10 w-10 rounded-xl bg-white object-contain p-1" aria-hidden="true">
                <span class="leading-tight">
                    <span class="block font-display text-base font-bold tracking-wide">REPES</span>
                    <span class="block font-display text-xs font-semibold tracking-widest text-[#F2C300]">DIGITAL</span>
                </span>
            </a>
        </div>

        {{-- Carte utilisateur --}}
        <div class="mx-4 mb-4 flex items-center gap-3 rounded-2xl bg-white/5 p-3 ring-1 ring-white/10">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#128C8A] font-display text-sm font-bold" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                <span class="block truncate text-xs text-white/60">{{ $user->role?->label ?? $user->role?->code }}</span>
            </span>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4 text-sm" aria-label="Menu principal">
            @php
            $item = function (string $route, string $pattern, string $label, string $icon) {
                $active = request()->routeIs($pattern);
                $cls = $active
                    ? 'flex items-center gap-3 rounded-xl bg-[#128C8A] px-3 py-2.5 font-semibold text-white shadow'
                    : 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-white/75 transition hover:bg-white/10 hover:text-white';
                return '<a href="' . route($route) . '" class="' . $cls . '"' . ($active ? ' aria-current="page"' : '') . '>'
                    . '<svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">' . $icon . '</svg>'
                    . '<span class="truncate">' . e($label) . '</span></a>';
            };
            $icons = [
                'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10"/>',
                'ptba' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5h11M9 12h11M9 19h11M4 5h.01M4 12h.01M4 19h.01"/>',
                'activites' => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>',
                'indicateurs' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>',
                'reports' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7zM15 3v4h4"/>',
                'documents' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>',
                'meetings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m18 0v-2a4 4 0 00-3-3.87M13 3.13a4 4 0 010 7.75M15 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
                'budget' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-3.5 0-5 1.5-5 3s1.5 3 5 3 5 1.5 5 3-1.5 3-5 3-5-1.5-5-3m5-9v14"/>',
                'parliament' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 18h16M6 18V9m4 9V9m4 9V9m4 9V9M3 9l9-6 9 6z"/>',
                'ai' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
                'partners' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11 20a4 4 0 01-8 0V5a2 2 0 012-2h4a2 2 0 012 2zM11 12l9 8m-4-9l4 4m-8 0h4"/>',
                'content' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5m-1.5-9.5a2.1 2.1 0 113 3L13 14l-4 1 1-4z"/>',
                'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m20 0v-2a4 4 0 00-3-3.87M14 3.13a4 4 0 010 7.75M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
                'audit' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                'surveillance' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.5-2.5v-13L9 7l6-2.5L20.5 7v13L15 17.5zm0 0V7m6 10.5V4.5M9 7L15 4.5"/>',
                'settings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001-2.6 1.7 1.7 0 012.4-2.4 1.7 1.7 0 002.6-1zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
                'import' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3M12 4v12m0 0l-4-4m4 4l4-4"/>',
                'notifications' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>',
            ];
            @endphp

            {!! $item('dashboard', 'dashboard', __('repes.nav.dashboard'), $icons['dashboard']) !!}

            @if($user->hasPermission('ptba.read') || $user->hasPermission('indicators.read') || $user->hasPermission('budget.read') || $user->hasPermission('reports.read'))
            <p class="px-3 pt-4 text-[10px] font-semibold uppercase tracking-widest text-white/40">{{ __('repes.nav.group_pilotage') }}</p>
            @endif
            @if($user->hasPermission('ptba.read'))
                {!! $item('ptba.index', 'ptba.*', __('repes.nav.ptba'), $icons['ptba']) !!}
                {!! $item('activites.index', 'activites.*', __('repes.nav.activities'), $icons['activites']) !!}
            @endif
            @if($user->hasPermission('budget.read') && $repesEnabled('budget'))
                {!! $item('budget.index', 'budget.*', __('repes.nav.budget'), $icons['budget']) !!}
            @endif
            @if($user->hasPermission('reports.read'))
                {!! $item('reports.index', 'reports.*', __('repes.nav.reports'), $icons['reports']) !!}
            @endif
            @if($user->hasPermission('imports.manage'))
                {!! $item('import-export.index', 'import-export.*', __('repes.nav.import_export'), $icons['import']) !!}
            @endif

            @if($user->hasPermission('documents.read') || $user->hasPermission('meetings.read') || $user->hasPermission('parliamentary.access') || $user->hasPermission('ai.use') || $user->hasPermission('contributions.submit') || $user->hasPermission('contributions.review'))
            <p class="px-3 pt-4 text-[10px] font-semibold uppercase tracking-widest text-white/40">{{ __('repes.nav.group_travail') }}</p>
            @endif
            @if($user->hasPermission('documents.read'))
                {!! $item('documents.index', 'documents.*', __('repes.nav.documents'), $icons['documents']) !!}
            @endif
            @if($user->hasPermission('meetings.read'))
                {!! $item('meetings.index', 'meetings.*', __('repes.nav.meetings'), $icons['meetings']) !!}
            @endif
            @if($user->hasPermission('contributions.submit') || $user->hasPermission('contributions.review'))
                {!! $item('contributions.index', 'contributions.*', __('repes.nav.contributions'), $icons['documents']) !!}
            @endif
            @if($user->hasPermission('parliamentary.access') && $repesEnabled('parliamentary.space'))
                {!! $item('parliament.index', 'parliament.*', __('repes.nav.parliament'), $icons['parliament']) !!}
            @endif
            @if($user->hasPermission('partners.read'))
                {!! $item('partners.index', 'partners.*', __('repes.nav.partners'), $icons['partners']) !!}
            @endif
            @if($user->hasPermission('ai.use'))
                {!! $item('ai.index', 'ai.*', __('repes.nav.ai'), $icons['ai']) !!}
            @endif
            @if($user->hasPermission('surveillance.validate') && $repesEnabled('surveillance'))
                {!! $item('surveillance.index', 'surveillance.*', __('repes.nav.surveillance'), $icons['surveillance']) !!}
            @endif

            @if($user->hasPermission('content.manage') || $user->hasPermission('users.manage') || $user->hasPermission('audit.view') || $user->hasPermission('system.settings') || $user->hasPermission('backups.manage'))
            <p class="px-3 pt-4 text-[10px] font-semibold uppercase tracking-widest text-white/40">{{ __('repes.nav.group_admin') }}</p>
            @endif
            @if($user->hasPermission('content.manage'))
                {!! $item('admin.content.index', 'admin.content.*', __('repes.nav.content'), $icons['content']) !!}
                {!! $item('admin.ai.index', 'admin.ai.*', 'REPES AI', $icons['ai'] ?? $icons['content']) !!}
            @endif
            @if($user->hasPermission('users.manage'))
                {!! $item('admin.users.index', 'admin.users.*', __('repes.nav.users'), $icons['users']) !!}
            @endif
            @if($user->hasPermission('audit.view'))
                {!! $item('admin.audit-logs.index', 'admin.audit-logs.*', __('repes.nav.audit'), $icons['audit']) !!}
            @endif
            @if($user->hasPermission('system.settings'))
                {!! $item('admin.settings.index', 'admin.settings.*', __('repes.nav.settings'), $icons['settings'] ?? $icons['users']) !!}
            @endif
            @if($user->hasPermission('backups.manage'))
                {!! $item('admin.backups.index', 'admin.backups.*', __('repes.nav.backups'), $icons['import']) !!}
            @endif

            <p class="px-3 pt-4 text-[10px] font-semibold uppercase tracking-widest text-white/40">{{ __('repes.nav.group_compte') }}</p>
            {!! $item('notifications.index', 'notifications.*', __('repes.nav.notifications'), $icons['notifications']) !!}
        </nav>

        {{-- Bas de sidebar --}}
        <div class="border-t border-white/10 px-3 py-3 text-sm">
            <a href="{{ route('locale.switch', ['locale' => app()->getLocale() === 'fr' ? 'en' : 'fr']) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-white/75 transition hover:bg-white/10 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zm0 0c2.5-2.2 4-5.3 4-9s-1.5-6.8-4-9c-2.5 2.2-4 5.3-4 9s1.5 6.8 4 9zM3.5 9h17M3.5 15h17"/></svg>
                {{ app()->getLocale() === 'fr' ? 'English version' : 'Version française' }}
            </a>
            <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-white/75 transition hover:bg-white/10 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001-2.6 1.7 1.7 0 012.4-2.4 1.7 1.7 0 002.6-1zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ __('repes.nav.profile') }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-white/75 transition hover:bg-red-500/20 hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    {{ __('repes.nav.logout') }}
                </button>
            </form>
        </div>
    </aside>

    {{-- Zone principale --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Barre supérieure --}}
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur sm:px-6">
            <button type="button" @click="sidebarOpen = !sidebarOpen" class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden" aria-label="Menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                @if (isset($header))
                    <h1 class="min-w-0 font-display text-lg font-bold text-[#0B2D4A]">{{ $header }}</h1>
                @endif
            </div>
            <a href="{{ route('notifications.index') }}" class="relative rounded-full p-2 text-slate-500 transition hover:bg-slate-100" aria-label="{{ __('repes.nav.notifications') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @if($user->unreadNotifications->count() > 0)
                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#E31B23] px-1 text-[10px] font-bold text-white">{{ $user->unreadNotifications->count() > 9 ? '9+' : $user->unreadNotifications->count() }}</span>
                @endif
            </a>
            <span class="hidden items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 sm:flex">
                <span class="h-2 w-2 rounded-full bg-[#128C8A]" aria-hidden="true"></span>{{ $user->role?->label ?? $user->role?->code }}
            </span>
        </header>

        <x-banner />

        {{-- Contenu --}}
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-400">
            REPES DIGITAL — {{ __('repes.portal.footer_rights') }} © {{ date('Y') }}
        </footer>
    </div>
</div>

@stack('modals')

</body>
</html>
