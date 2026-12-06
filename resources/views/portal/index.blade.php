@extends('portal.layout')

@section('title', __('repes.portal_title'))

@section('content')
{{-- ============ HERO — diaporama photographique immersif ============ --}}
<section class="relative overflow-hidden bg-[#0B2D4A] text-white" aria-label="{{ __('repes.portal.home') }}" x-data="heroCarousel">
    @if($heroSlides->isNotEmpty())
    <div class="absolute inset-0" aria-hidden="true">
        @foreach($heroSlides as $i => $slide)
        <div data-slide data-duration="{{ $slide->duration }}" class="hero-slide absolute inset-0" :class="{ 'is-active': isActive({{ $i }}) }" style="--kb-duration: {{ min(15000, max(3000, (int) $slide->duration)) + 2600 }}ms">
            @if(\Illuminate\Support\Str::endsWith(strtolower($slide->image_path), ['.mp4', '.webm']))
            <video class="hero-slide-video absolute inset-0 h-full w-full object-cover" src="{{ $slide->imageUrl() }}" muted loop playsinline preload="{{ $i === 0 ? 'auto' : 'metadata' }}" data-hero-video></video>
            @else
            <img class="hero-slide-image absolute inset-0 h-full w-full object-cover" src="{{ $slide->imageUrl() }}" alt="" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
            @endif
        </div>
        @endforeach
        {{-- Lueurs d'ambiance flottantes --}}
        <div class="hero-glow" style="width: 340px; height: 340px; background: #128C8A; top: -90px; right: 8%"></div>
        <div class="hero-glow" style="width: 260px; height: 260px; background: #F2C300; bottom: 6%; left: -70px; opacity: 0.2; animation-delay: -5s; animation-duration: 14s"></div>
        {{-- Particules flottantes --}}
        <span class="hero-particle" style="left: 6%;  width: 3px; height: 3px; --d: 13s; --t: 0s"></span>
        <span class="hero-particle" style="left: 15%; width: 2px; height: 2px; --d: 17s; --t: -5s"></span>
        <span class="hero-particle" style="left: 24%; width: 4px; height: 4px; --d: 14s; --t: -8s"></span>
        <span class="hero-particle" style="left: 33%; width: 2px; height: 2px; --d: 18s; --t: -2s"></span>
        <span class="hero-particle" style="left: 44%; width: 3px; height: 3px; --d: 12s; --t: -6s"></span>
        <span class="hero-particle" style="left: 55%; width: 2px; height: 2px; --d: 16s; --t: -10s"></span>
        <span class="hero-particle" style="left: 66%; width: 4px; height: 4px; --d: 13s; --t: -3s"></span>
        <span class="hero-particle" style="left: 76%; width: 2px; height: 2px; --d: 17s; --t: -7s"></span>
        <span class="hero-particle" style="left: 87%; width: 3px; height: 3px; --d: 15s; --t: -4s"></span>
        <span class="hero-particle" style="left: 94%; width: 2px; height: 2px; --d: 19s; --t: -11s"></span>
    </div>
    @endif
    <div class="absolute inset-0 bg-gradient-to-r from-[#0B2D4A] via-[#0B2D4A]/85 to-[#0B2D4A]/40" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#0B2D4A]/90 via-transparent to-[#0B2D4A]/30" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-4 pb-32 pt-20 sm:px-6 sm:pb-40 sm:pt-28">
        <p class="inline-flex items-center gap-2 rounded-full border border-[#F2C300]/50 bg-[#F2C300]/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-[#F2C300] backdrop-blur" style="animation: repes-fade-up 0.8s cubic-bezier(0.22, 1, 0.36, 1) both">
            <span class="h-1.5 w-1.5 rounded-full bg-[#F2C300]" aria-hidden="true"></span>
            {{ $programme?->title ?? 'O5 Sénégal EJF 2026 · GPS 2' }}
        </p>
        <h1 class="mt-6 max-w-3xl font-display text-4xl font-bold leading-[1.08] tracking-tight sm:text-5xl lg:text-[4rem]" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both">
            {{ __('repes.portal.hero_title') }}
        </h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.25s both">{{ __('repes.portal.hero_intro') }}</p>
        <div class="mt-9 flex flex-wrap items-center gap-4" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.4s both">
            <a href="#programme" class="group inline-flex items-center gap-2 rounded-full bg-[#F2C300] px-7 py-3.5 font-semibold text-[#0B2D4A] shadow-lg shadow-[#F2C300]/25 transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-2 focus-visible:ring-white">
                {{ __('repes.portal.discover_programme') }}
                <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
            <a href="{{ route('login') }}" class="rounded-full border-2 border-white/60 px-7 py-3.5 font-semibold text-white backdrop-blur transition hover:-translate-y-0.5 hover:border-white hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300]">{{ __('repes.portal.access_secure_area') }}</a>
        </div>
    </div>

    @if($heroSlides->count() > 1)
    <div class="absolute bottom-8 left-4 right-24 sm:left-6" aria-live="polite">
        @foreach($heroSlides as $i => $slide)
            @if($slide->localizedCaption())
            <p class="hero-caption absolute bottom-0 left-0 max-w-md border-l-2 border-[#F2C300]/70 pl-3 text-sm text-white/80" x-show="isActive({{ $i }})" x-transition.opacity.duration.700ms>{{ $slide->localizedCaption() }}</p>
            @endif
        @endforeach
    </div>

    <div class="absolute bottom-8 right-4 flex items-center gap-4 sm:right-6" @mouseenter="pause()" @mouseleave="resume()">
        <div class="flex items-center gap-2" role="tablist" aria-label="{{ __('repes.portal.slides_label') }}">
            @foreach($heroSlides as $i => $slide)
            <button type="button" @click="goTo({{ $i }})" class="h-2.5 rounded-full transition-all duration-500 focus-visible:ring-2 focus-visible:ring-[#F2C300]" :class="isActive({{ $i }}) ? 'w-9 bg-[#F2C300]' : 'w-2.5 bg-white/40 hover:bg-white/70'" :aria-current="isActive({{ $i }}).toString()" aria-label="{{ __('repes.portal.slide_n') }} {{ $i + 1 }}"></button>
            @endforeach
        </div>
        <div class="hidden items-center gap-1.5 sm:flex">
            <button type="button" @click="previous()" class="rounded-full bg-white/10 p-2.5 text-white ring-1 ring-white/20 backdrop-blur transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.slide_prev') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" @click="next()" class="rounded-full bg-white/10 p-2.5 text-white ring-1 ring-white/20 backdrop-blur transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.slide_next') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>
    @endif
</section>

{{-- ============ CHIFFRES CLÉS — cartes premium chevauchant le hero ============ --}}
<section class="relative z-10 mx-auto -mt-20 max-w-7xl px-4 sm:px-6" aria-label="{{ __('repes.portal.stat_period') }}">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([
            ['label' => __('repes.portal.stat_activities'), 'value' => $stats['activites'], 'color' => '#0B2D4A', 'delay' => 0],
            ['label' => __('repes.portal.stat_partners'), 'value' => $stats['partenaires'], 'color' => '#128C8A', 'delay' => 1],
            ['label' => __('repes.portal.stat_results'), 'value' => $stats['resultats'], 'color' => '#0B2D4A', 'delay' => 2],
        ] as $stat)
        <div class="group rounded-[22px] bg-white p-6 shadow-xl shadow-slate-900/5 ring-1 ring-slate-100 transition duration-300 hover:-translate-y-1.5 hover:shadow-2xl" data-reveal data-reveal-delay="{{ $stat['delay'] }}">
            <dt class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold tracking-tight transition-transform duration-300 group-hover:scale-105" style="color: {{ $stat['color'] }}" data-counter="{{ $stat['value'] }}">{{ $stat['value'] }}</dd>
            <span class="mt-3 block h-1 w-0 rounded-full transition-[width] duration-700 ease-out group-hover:w-full" style="background: {{ $stat['color'] }}" aria-hidden="true"></span>
        </div>
        @endforeach
        <div class="group rounded-[22px] bg-gradient-to-br from-[#F2C300] to-[#e6b800] p-6 shadow-xl shadow-[#F2C300]/20 transition duration-300 hover:-translate-y-1.5 hover:shadow-2xl" data-reveal data-reveal-delay="3">
            <dt class="text-sm font-medium text-[#0B2D4A]/70">{{ __('repes.portal.stat_period') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold tracking-tight text-[#0B2D4A] transition-transform duration-300 group-hover:scale-105">{{ $stats['annees'] }}</dd>
            <span class="mt-3 block h-1 w-0 rounded-full bg-[#0B2D4A] transition-[width] duration-700 ease-out group-hover:w-full" aria-hidden="true"></span>
        </div>
    </dl>
</section>

{{-- ============ LE PROGRAMME — section éditoriale premium ============ --}}
<section id="programme" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-20 sm:px-6" aria-labelledby="titre-programme">
    <div class="grid items-center gap-12 lg:grid-cols-2">
        <div data-reveal>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.programme_section_label') }}</p>
            <h2 id="titre-programme" class="mt-3 font-display text-3xl font-bold tracking-tight text-[#0B2D4A] sm:text-4xl">
                {{ $programme?->title ?? __('repes.portal.programme_section_label') }}
            </h2>
            <div class="prose prose-slate mt-5 max-w-none leading-relaxed text-slate-600">
                @if($programmePage)
                    {!! nl2br(e(app()->getLocale() === 'en' && $programmePage->body_en ? $programmePage->body_en : $programmePage->body_fr)) !!}
                @else
                    <p>{{ __('repes.portal.programme_section_text') }}</p>
                @endif
            </div>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('portal.page', 'programme') }}" class="rounded-full bg-[#0B2D4A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">{{ __('repes.portal.read_more') }}</a>
                <a href="{{ route('portal.page', 'repes') }}" class="rounded-full border-2 border-[#128C8A]/30 px-6 py-2.5 text-sm font-semibold text-[#128C8A] transition hover:border-[#128C8A] hover:bg-[#128C8A]/5">{{ __('repes.portal.discover_network') }}</a>
            </div>
        </div>
        <div class="relative" data-reveal data-reveal-delay="1">
            <div class="overflow-hidden rounded-[26px] shadow-2xl">
                <img src="{{ asset('assets/repes/hero/pecheurs.webp') }}" alt="{{ __('repes.portal.programme_image_alt') }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
            </div>
            <div class="absolute -bottom-6 -left-4 hidden rounded-[20px] bg-white p-5 shadow-xl ring-1 ring-slate-100 sm:block" aria-hidden="true">
                <p class="font-display text-2xl font-bold text-[#128C8A]">2026–2030</p>
                <p class="text-xs font-medium text-slate-500">{{ __('repes.portal.programme_duration') }}</p>
            </div>
        </div>
    </div>

    {{-- Résultats attendus R1-R3 --}}
    @if(($programme?->resultats ?? collect())->isNotEmpty())
    <div class="mt-16">
        <h3 class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.expected_results') }}</h3>
        <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($programme->resultats as $i => $r)
            <li class="group relative overflow-hidden rounded-[22px] bg-white p-6 shadow-md ring-1 ring-slate-100 transition hover:-translate-y-1 hover:shadow-xl" data-reveal data-reveal-delay="{{ $i }}">
                <span class="absolute -right-4 -top-4 font-display text-7xl font-bold text-[#128C8A]/5 transition group-hover:text-[#128C8A]/10" aria-hidden="true">{{ $r->code ?: 'R' . ($i + 1) }}</span>
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#128C8A] to-[#0B2D4A] font-display text-sm font-bold text-white shadow-lg">{{ $r->code ?: 'R' . ($i + 1) }}</span>
                <h4 class="mt-4 font-semibold text-[#0B2D4A]">{{ $r->label }}</h4>
                @if($r->description)<p class="mt-2 text-sm leading-relaxed text-slate-500">{{ Str::limit($r->description, 130) }}</p>@endif
            </li>
            @endforeach
        </ul>
    </div>
    @endif
</section>

{{-- ============ CHARTE — les 10 principes en cartes premium ============ --}}
<section class="relative overflow-hidden bg-[#0B2D4A] py-20 text-white" aria-labelledby="titre-charte">
    <div class="absolute inset-0 opacity-[0.06]" aria-hidden="true">
        <img src="{{ asset('assets/repes/hero/pirogues-africaines.jpg') }}" alt="" class="h-full w-full object-cover" loading="lazy">
    </div>
    <div class="relative mx-auto max-w-7xl px-4 sm:px-6">
        <div class="max-w-2xl" data-reveal>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#F2C300]">{{ __('repes.portal.charter') }}</p>
            <h2 id="titre-charte" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('repes.portal.charter_title') }}</h2>
            <p class="mt-3 text-white/70">{{ __('repes.portal.charter_subtitle') }}</p>
        </div>
        <ul class="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach($principles as $principle)
            <li class="group rounded-[20px] bg-white/[0.06] p-5 ring-1 ring-white/10 backdrop-blur transition duration-300 hover:-translate-y-1.5 hover:bg-white/[0.12] hover:ring-[#F2C300]/40 hover:shadow-xl" data-reveal data-reveal-delay="{{ $loop->index % 5 }}">
                <span class="font-display text-3xl font-bold text-[#F2C300]/80 transition group-hover:text-[#F2C300]">{{ str_pad($principle->position, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-3 text-sm font-semibold leading-snug">{{ $principle->localizedTitle() }}</h3>
                @if($principle->localizedDescription())<p class="mt-2 text-xs leading-relaxed text-white/60">{{ $principle->localizedDescription() }}</p>@endif
            </li>
            @endforeach
        </ul>
        @if($principles->contains('is_provisional', true))
            <p class="mt-8 inline-flex items-center gap-2 rounded-full bg-[#F2C300]/10 px-5 py-2.5 text-xs font-medium text-[#F2C300] ring-1 ring-[#F2C300]/30">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ __('repes.portal.provisional_notice') }}
            </p>
        @endif
    </div>
</section>

{{-- ============ NOS ACTIONS SUR LE TERRAIN ============ --}}
@if($terrainActivities->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6" aria-labelledby="titre-actions">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.actions_label') }}</p>
            <h2 id="titre-actions" class="mt-2 font-display text-3xl font-bold tracking-tight text-[#0B2D4A]">{{ __('repes.portal.actions_title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">{{ __('repes.portal.actions_subtitle') }}</p>
        </div>
    </div>
    <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($terrainActivities as $i => $act)
        <li>
            <article class="group flex h-full flex-col overflow-hidden rounded-[22px] bg-white shadow-md ring-1 ring-slate-100 transition duration-300 hover:-translate-y-1.5 hover:shadow-xl" data-reveal data-reveal-delay="{{ $i }}">
                <div class="relative h-44 overflow-hidden bg-gradient-to-br from-[#0B2D4A] to-[#128C8A]">
                    <img src="{{ asset('assets/repes/hero/' . ['saint-louis-flotte.jpg', 'dakar-pirogues.jpg', 'pirogues-africaines.jpg'][$i % 3]) }}" alt="" class="h-full w-full object-cover opacity-90 transition duration-500 group-hover:scale-105" loading="lazy">
                    @if($act->resultat)
                    <span class="absolute left-4 top-4 rounded-full bg-[#0B2D4A]/85 px-3 py-1 text-xs font-semibold text-white backdrop-blur">{{ $act->resultat->code }}</span>
                    @endif
                </div>
                <div class="flex flex-1 flex-col p-6">
                    <h3 class="font-display text-lg font-bold leading-snug text-[#0B2D4A]">{{ $act->title }}</h3>
                    @if($act->description)<p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500">{{ Str::limit($act->description, 110) }}</p>@endif
                    <div class="mt-4 flex items-center gap-2 text-xs font-medium text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/></svg>
                        <time datetime="{{ $act->start_date?->toDateString() }}">{{ $act->start_date?->translatedFormat('d/m/Y') }}</time>
                        @if($act->end_date)<span aria-hidden="true">→</span><time datetime="{{ $act->end_date->toDateString() }}">{{ $act->end_date->translatedFormat('d/m/Y') }}</time>@endif
                    </div>
                </div>
            </article>
        </li>
        @endforeach
    </ul>
</section>
@endif

{{-- ============ ACTUALITÉS — une principale + secondaires ============ --}}
@if($posts->isNotEmpty())
<section class="bg-slate-50/80 py-20" aria-labelledby="titre-actus">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="flex items-end justify-between gap-4" data-reveal>
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.news') }}</p>
                <h2 id="titre-actus" class="mt-2 font-display text-3xl font-bold tracking-tight text-[#0B2D4A]">{{ __('repes.portal.latest_news') }}</h2>
            </div>
            <a href="{{ route('portal.posts') }}" class="shrink-0 rounded-full border-2 border-[#0B2D4A] px-5 py-2 text-sm font-semibold text-[#0B2D4A] transition hover:bg-[#0B2D4A] hover:text-white">{{ __('repes.portal.all_news_link') }}</a>
        </div>
        <div class="mt-10 grid gap-6 lg:grid-cols-2">
            @php $featured = $posts->first(); @endphp
            <article class="group overflow-hidden rounded-[24px] bg-white shadow-md ring-1 ring-slate-100 transition duration-300 hover:-translate-y-1 hover:shadow-2xl" data-reveal>
                <div class="relative h-64 overflow-hidden bg-gradient-to-br from-[#0B2D4A] to-[#128C8A]">
                    <img src="{{ asset('assets/repes/hero/saint-louis-flotte.jpg') }}" alt="" class="h-full w-full object-cover opacity-90 transition duration-700 group-hover:scale-105" loading="lazy">
                    @if($featured->category)<span class="absolute left-5 top-5 rounded-full bg-[#F2C300] px-3.5 py-1.5 text-xs font-bold uppercase tracking-wide text-[#0B2D4A] shadow">{{ $featured->category }}</span>@endif
                </div>
                <div class="p-7">
                    <time class="text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $featured->published_at?->toDateString() }}">{{ $featured->published_at?->translatedFormat('d F Y') }}</time>
                    <h3 class="mt-2 font-display text-2xl font-bold leading-snug text-[#0B2D4A]">
                        <a href="{{ route('portal.post', $featured) }}" class="transition group-hover:text-[#128C8A]">{{ $featured->localizedTitle() }}</a>
                    </h3>
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ Str::limit(app()->getLocale() === 'en' && $featured->body_en ? $featured->body_en : $featured->body_fr, 200) }}</p>
                    <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#128C8A]">
                        {{ __('repes.portal.read_article') }}
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </span>
                </div>
            </article>
            <ul class="flex flex-col gap-5">
                @foreach($posts->skip(1)->take(3) as $i => $post)
                <li class="flex-1">
                    <article class="group flex h-full flex-col justify-center rounded-[24px] bg-white p-6 shadow-md ring-1 ring-slate-100 transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-reveal data-reveal-delay="{{ $i + 1 }}">
                        <div class="flex items-center gap-3">
                            @if($post->category)<span class="rounded-full bg-[#128C8A]/10 px-3 py-1 text-xs font-semibold text-[#128C8A]">{{ $post->category }}</span>@endif
                            <time class="text-xs font-medium text-slate-400" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d/m/Y') }}</time>
                        </div>
                        <h3 class="mt-3 font-display text-lg font-bold leading-snug text-[#0B2D4A]">
                            <a href="{{ route('portal.post', $post) }}" class="transition group-hover:text-[#128C8A]">{{ $post->localizedTitle() }}</a>
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ Str::limit(app()->getLocale() === 'en' && $post->body_en ? $post->body_en : $post->body_fr, 120) }}</p>
                    </article>
                </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endif

{{-- ============ GALERIE — grille asymétrique + lightbox CSS ============ --}}
@if(isset($galleryItems) && $galleryItems->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6" aria-labelledby="titre-galerie">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.gallery_label') }}</p>
            <h2 id="titre-galerie" class="mt-2 font-display text-3xl font-bold tracking-tight text-[#0B2D4A]">{{ __('repes.portal.gallery_title') }}</h2>
        </div>
        <a href="{{ route('portal.gallery') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.see_all') }}</a>
    </div>
    <ul class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach($galleryItems as $i => $item)
        <li class="{{ $i === 0 ? 'col-span-2 row-span-2' : '' }}" data-reveal data-reveal-delay="{{ $i % 4 }}">
            <a href="#lightbox-{{ $item->id }}" class="group relative block overflow-hidden rounded-[20px] shadow-md transition hover:shadow-xl" aria-label="{{ $item->localizedTitle() }}">
                @if($item->isVideo())
                <video src="{{ $item->imageUrl() }}#t=0.5" muted playsinline preload="metadata" class="{{ $i === 0 ? 'aspect-[4/3] lg:aspect-auto lg:h-full' : 'aspect-[4/3]' }} w-full object-cover" aria-hidden="true"></video>
                <span class="absolute left-3 top-3 rounded-full bg-[#F2C300] px-3 py-1 text-xs font-bold text-[#0B2D4A]">▶ Vidéo</span>
                @else
                <img src="{{ $item->imageUrl() }}" alt="{{ $item->localizedTitle() }}" loading="lazy" class="{{ $i === 0 ? 'aspect-[4/3] lg:aspect-auto lg:h-full' : 'aspect-[4/3]' }} w-full object-cover transition duration-500 group-hover:scale-110">
                @endif
                <span class="absolute inset-0 flex items-end bg-gradient-to-t from-[#0B2D4A]/70 via-transparent to-transparent p-4 opacity-0 transition duration-300 group-hover:opacity-100">
                    <span class="text-sm font-medium text-white">{{ $item->localizedTitle() }}</span>
                </span>
            </a>
        </li>
        @endforeach
    </ul>

    {{-- Lightbox pure CSS (:target) — aucune donnée externe, compatible CSP --}}
    @foreach($galleryItems as $item)
    <div id="lightbox-{{ $item->id }}" class="lightbox fixed inset-0 z-[100] hidden items-center justify-center bg-[#0B2D4A]/95 p-4 backdrop-blur target:flex" role="dialog" aria-modal="true" aria-label="{{ $item->localizedTitle() }}">
        <a href="#titre-galerie" class="absolute inset-0 cursor-default" aria-label="{{ __('repes.portal.close') }}"></a>
        <figure class="relative z-10 max-w-4xl">
            @if($item->isVideo())
            <video src="{{ $item->imageUrl() }}" controls playsinline preload="none" class="max-h-[80vh] w-auto rounded-[18px] shadow-2xl"></video>
            @else
            <img src="{{ $item->imageUrl() }}" alt="{{ $item->localizedTitle() }}" class="max-h-[80vh] w-auto rounded-[18px] shadow-2xl">
            @endif
            <figcaption class="mt-4 flex items-center justify-between gap-4 text-white">
                <span class="text-sm">{{ $item->localizedTitle() }}</span>
                <span class="flex gap-2">
                    <a href="#lightbox-{{ $galleryItems->firstWhere('id', '<', $item->id)?->id ?? $galleryItems->last()->id }}" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold transition hover:bg-white/25" aria-label="{{ __('repes.portal.slide_prev') }}">←</a>
                    <a href="#titre-galerie" class="rounded-full bg-[#F2C300] px-4 py-2 text-sm font-bold text-[#0B2D4A] transition hover:bg-white" aria-label="{{ __('repes.portal.close') }}">✕</a>
                    <a href="#lightbox-{{ $galleryItems->firstWhere('id', '>', $item->id)?->id ?? $galleryItems->first()->id }}" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold transition hover:bg-white/25" aria-label="{{ __('repes.portal.slide_next') }}">→</a>
                </span>
            </figcaption>
        </figure>
    </div>
    @endforeach
</section>
@endif

{{-- ============ AGENDA + PUBLICATIONS ============ --}}
@if($events->isNotEmpty() || $publications->isNotEmpty())
<section class="mx-auto grid max-w-7xl gap-6 px-4 pb-16 sm:px-6 lg:grid-cols-2">
    <div class="rounded-[24px] bg-white p-7 shadow-md ring-1 ring-slate-100" aria-labelledby="titre-agenda" data-reveal>
        <div class="flex items-center justify-between">
            <h2 id="titre-agenda" class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.agenda_section') }}</h2>
            <a href="{{ route('portal.agenda') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.see_all') }}</a>
        </div>
        <ul class="mt-6 space-y-4">
            @forelse($events as $event)
            <li class="group flex items-center gap-4 rounded-2xl p-2 transition hover:bg-slate-50">
                <time class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-gradient-to-br from-[#F2C300]/25 to-[#F2C300]/10 text-[#0B2D4A] ring-1 ring-[#F2C300]/30" datetime="{{ $event->starts_at->toDateString() }}">
                    <span class="font-display text-xl font-bold leading-none">{{ $event->starts_at->format('d') }}</span>
                    <span class="text-[10px] font-semibold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
                </time>
                <div>
                    <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $event->localizedTitle() }}</h3>
                    @if($event->location)<p class="mt-0.5 flex items-center gap-1 text-xs text-slate-400"><svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.7 13.9a8 8 0 1 0-11.4 0L12 21l5.7-7.1z"/><circle cx="12" cy="10" r="2.5"/></svg>{{ $event->location }}</p>@endif
                </div>
            </li>
            @empty
            <li class="rounded-2xl bg-slate-50 p-6 text-center text-sm italic text-slate-400">{{ __('repes.portal.no_events') }}</li>
            @endforelse
        </ul>
    </div>
    <div class="rounded-[24px] bg-white p-7 shadow-md ring-1 ring-slate-100" aria-labelledby="titre-publi" data-reveal data-reveal-delay="1">
        <div class="flex items-center justify-between">
            <h2 id="titre-publi" class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.publications_recent') }}</h2>
            <a href="{{ route('portal.publications') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.see_all') }}</a>
        </div>
        <ul class="mt-6 space-y-4">
            @forelse($publications as $doc)
            <li class="group flex items-center gap-4 rounded-2xl p-2 transition hover:bg-slate-50">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#128C8A]/15 to-[#0B2D4A]/10 text-[#128C8A] ring-1 ring-[#128C8A]/20" aria-hidden="true">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
                </span>
                <div>
                    <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $doc->title }}</h3>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $doc->category }} · {{ $doc->created_at?->translatedFormat('d/m/Y') }}</p>
                </div>
            </li>
            @empty
            <li class="rounded-2xl bg-slate-50 p-6 text-center text-sm italic text-slate-400">{{ __('repes.portal.no_documents') }}</li>
            @endforelse
        </ul>
    </div>
</section>
@endif

{{-- ============ MÉTÉO MARINE ============ --}}
<section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6" aria-labelledby="titre-meteo" data-reveal>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.weather_label') }}</p>
            <h2 id="titre-meteo" class="mt-2 font-display text-2xl font-bold tracking-tight text-[#0B2D4A] sm:text-3xl">{{ __('repes.portal.weather_title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">{{ __('repes.portal.weather_subtitle') }}</p>
        </div>
        <a href="https://www.windy.com/?14.6,-17.3,6" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#128C8A] hover:underline">windy.com ↗</a>
    </div>
    <div class="mt-6 overflow-hidden rounded-[24px] bg-white shadow-lg ring-1 ring-slate-100">
        <iframe
            src="https://embed.windy.com/embed2.html?lat=14.6&lon=-17.3&zoom=6&level=surface&overlay=wind&product=ecmwf&menu=&message=&marker=&calendar=&pressure=&type=map&location=coordinates&detail=&metricWind=km/h&metricTemp=%C2%B0C&radarRange=-1"
            title="{{ __('repes.portal.weather_title') }}"
            class="w-full" style="height: clamp(450px, 62vh, 780px); border: 0; display: block"
            loading="lazy"
            referrerpolicy="no-referrer"
            allowtransparency="true"></iframe>
    </div>
    <p class="mt-3 text-xs text-slate-400">{{ __('repes.portal.weather_credits') }}</p>
</section>

{{-- ============ PARTENAIRES INSTITUTIONNELS ============ --}}
@if($partners->isNotEmpty())
<section class="border-t border-slate-100 bg-white py-16" aria-labelledby="titre-partenaires">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <h2 id="titre-partenaires" class="text-center font-display text-2xl font-bold tracking-tight text-[#0B2D4A]">{{ __('repes.portal.partners_title') }}</h2>
        <p class="mt-2 text-center text-sm text-slate-500">{{ __('repes.portal.partners_subtitle') }}</p>
        <ul class="mt-10 flex flex-wrap items-stretch justify-center gap-4">
            @foreach($partners as $partner)
            <li class="flex h-24 w-52 items-center justify-center rounded-[20px] bg-white px-6 py-4 ring-1 ring-slate-100 transition hover:-translate-y-1 hover:shadow-lg" data-reveal title="{{ $partner->name }}">
                @if($partner->logo)
                <img src="{{ asset($partner->logo) }}" alt="{{ $partner->name }}" loading="lazy" class="max-h-16 max-w-full object-contain">
                @else
                <span class="text-center font-display text-sm font-semibold text-[#0B2D4A]">{{ $partner->name }}</span>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

@endsection
