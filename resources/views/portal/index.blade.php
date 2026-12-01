@extends('portal.layout')

@section('title', __('repes.portal_title'))

@section('content')
{{-- Hero photographique dynamique --}}
<section class="relative overflow-hidden bg-[#0B2D4A] text-white" aria-label="{{ __('repes.portal.home') }}" x-data="heroCarousel" @mouseenter="pause()" @mouseleave="resume()">
    @if($heroSlides->isNotEmpty())
    <div class="absolute inset-0" aria-hidden="true">
        @foreach($heroSlides as $i => $slide)
        <div data-slide data-duration="{{ $slide->duration }}" class="hero-slide absolute inset-0" :class="{ 'is-active': isActive({{ $i }}) }">
            <img class="hero-slide-image absolute inset-0 h-full w-full object-cover" src="{{ $slide->imageUrl() }}" alt="" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
        </div>
        @endforeach
    </div>
    @endif
    <div class="absolute inset-0 bg-gradient-to-r from-[#0B2D4A] via-[#0B2D4A]/90 to-[#0B2D4A]/55" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#0B2D4A]/80 via-transparent to-transparent" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-4 pb-28 pt-16 sm:px-6 sm:pb-32 sm:pt-24">
        <p class="inline-flex items-center gap-2 rounded-full border border-[#F2C300]/50 bg-[#F2C300]/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-[#F2C300]">
            {{ $programme?->title ?? 'O5 Sénégal EJF 2026 · GPS 2' }}
        </p>
        <h1 class="mt-6 max-w-3xl font-display text-4xl font-bold leading-tight sm:text-5xl lg:text-6xl" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) both">
            {{ __('repes.portal.hero_title') }}
        </h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/80" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.15s both">{{ __('repes.portal.hero_intro') }}</p>
        <div class="mt-8 flex flex-wrap gap-4" style="animation: repes-fade-up 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.3s both">
            <a href="#programme" class="rounded-full bg-[#F2C300] px-7 py-3 font-semibold text-[#0B2D4A] shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-2 focus-visible:ring-white">{{ __('repes.portal.discover_programme') }}</a>
            <a href="{{ route('login') }}" class="rounded-full border-2 border-white/70 px-7 py-3 font-semibold text-white transition hover:-translate-y-0.5 hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300]">{{ __('repes.portal.access_secure_area') }}</a>
        </div>
    </div>

    @if($heroSlides->count() > 1)
    <div class="absolute bottom-6 left-4 right-24 sm:left-6" aria-live="polite">
        @foreach($heroSlides as $i => $slide)
            @if($slide->localizedCaption())
            <p class="hero-caption absolute bottom-0 left-0 max-w-md text-sm text-white/70" x-show="isActive({{ $i }})" x-transition.opacity.duration.700ms>{{ $slide->localizedCaption() }}</p>
            @endif
        @endforeach
    </div>

    <div class="absolute bottom-6 right-4 flex items-center gap-3 sm:right-6">
        <div class="flex items-center gap-2" role="tablist" aria-label="{{ __('repes.portal.slides_label') }}">
            @foreach($heroSlides as $i => $slide)
            <button type="button" @click="goTo({{ $i }})" class="h-2.5 rounded-full transition-all duration-500 focus-visible:ring-2 focus-visible:ring-[#F2C300]" :class="isActive({{ $i }}) ? 'w-8 bg-[#F2C300]' : 'w-2.5 bg-white/40 hover:bg-white/70'" :aria-current="isActive({{ $i }}).toString()" aria-label="{{ __('repes.portal.slide_n') }} {{ $i + 1 }}"></button>
            @endforeach
        </div>
        <div class="hidden items-center gap-1 sm:flex">
            <button type="button" @click="previous()" class="rounded-full bg-white/10 p-2 text-white backdrop-blur transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.slide_prev') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" @click="next()" class="rounded-full bg-white/10 p-2 text-white backdrop-blur transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.slide_next') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>
    @endif
</section>

{{-- Chiffres clés chevauchant le hero --}}
<section class="relative z-10 mx-auto -mt-16 max-w-7xl px-4 sm:px-6" aria-label="{{ __('repes.portal.stat_period') }}">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([
            ['label' => __('repes.portal.stat_activities'), 'value' => $stats['activites'], 'color' => '#0B2D4A', 'delay' => 0],
            ['label' => __('repes.portal.stat_partners'), 'value' => $stats['partenaires'], 'color' => '#128C8A', 'delay' => 1],
            ['label' => __('repes.portal.stat_results'), 'value' => $stats['resultats'], 'color' => '#0B2D4A', 'delay' => 2],
        ] as $stat)
        <div class="group rounded-[20px] bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1.5 hover:shadow-xl" data-reveal data-reveal-delay="{{ $stat['delay'] }}">
            <dt class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold transition-transform duration-300 group-hover:scale-105" style="color: {{ $stat['color'] }}" data-counter="{{ $stat['value'] }}">{{ $stat['value'] }}</dd>
            <span class="mt-3 block h-1 w-0 rounded-full transition-[width] duration-700 ease-out group-hover:w-full" style="background: {{ $stat['color'] }}" aria-hidden="true"></span>
        </div>
        @endforeach
        <div class="group rounded-[20px] bg-[#F2C300] p-6 shadow-lg transition duration-300 hover:-translate-y-1.5 hover:shadow-xl" data-reveal data-reveal-delay="3">
            <dt class="text-sm font-medium text-[#0B2D4A]/70">{{ __('repes.portal.stat_period') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#0B2D4A] transition-transform duration-300 group-hover:scale-105">{{ $stats['annees'] }}</dd>
            <span class="mt-3 block h-1 w-0 rounded-full bg-[#0B2D4A] transition-[width] duration-700 ease-out group-hover:w-full" aria-hidden="true"></span>
        </div>
    </dl>
</section>

{{-- Le programme --}}
<section id="programme" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-16 sm:px-6" aria-labelledby="titre-programme">
    <div class="grid items-start gap-10 lg:grid-cols-2">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.programme_section_label') }}</p>
            <h2 id="titre-programme" class="mt-3 font-display text-3xl font-bold text-[#0B2D4A] sm:text-4xl">
                {{ $programme?->title ?? __('repes.portal.programme_section_label') }}
            </h2>
            <div class="prose prose-slate mt-5 max-w-none leading-relaxed text-slate-600">
                @if($programmePage)
                    {!! nl2br(e(app()->getLocale() === 'en' && $programmePage->body_en ? $programmePage->body_en : $programmePage->body_fr)) !!}
                @else
                    <p>{{ __('repes.portal.programme_section_text') }}</p>
                @endif
            </div>
            <a href="{{ route('portal.publications') }}" class="mt-6 inline-block rounded-full bg-[#0B2D4A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">{{ __('repes.portal.read_more') }}</a>
        </div>
        <ul class="space-y-4" aria-label="{{ __('repes.portal.stat_results') }}">
            @foreach(($programme?->resultats ?? collect()) as $i => $r)
            <li class="flex items-start gap-4 rounded-[20px] bg-white p-5 shadow-md transition hover:-translate-y-1 hover:shadow-lg" data-reveal>
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#128C8A]/10 font-display text-lg font-bold text-[#128C8A]">{{ $r->code ?: 'R' . ($i + 1) }}</span>
                <div>
                    <h3 class="font-semibold text-[#0B2D4A]">{{ $r->label }}</h3>
                    @if($r->description)<p class="mt-1 text-sm text-slate-500">{{ Str::limit($r->description, 120) }}</p>@endif
                </div>
            </li>
            @endforeach
            @if(($programme?->resultats ?? collect())->isEmpty())
                @for($i = 1; $i <= 3; $i++)
                <li class="flex items-center gap-4 rounded-[20px] bg-white p-5 shadow-md">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#128C8A]/10 font-display text-lg font-bold text-[#128C8A]">R{{ $i }}</span>
                    <p class="text-sm italic text-slate-400">Résultat R{{ $i }} — intitulé provisoire à éditer dans le back-office.</p>
                </li>
                @endfor
            @endif
        </ul>
    </div>
</section>

{{-- Les 10 principes de la Charte --}}
<section class="bg-[#0B2D4A] py-16 text-white" aria-labelledby="titre-charte">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <p class="text-sm font-semibold uppercase tracking-widest text-[#F2C300]">{{ __('repes.portal.charter') }}</p>
        <h2 id="titre-charte" class="mt-3 max-w-2xl font-display text-3xl font-bold sm:text-4xl">{{ __('repes.portal.charter_title') }}</h2>
        <p class="mt-3 max-w-2xl text-white/70">{{ __('repes.portal.charter_subtitle') }}</p>
        <ul class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach($principles as $principle)
            <li class="group rounded-[18px] bg-white/5 p-5 ring-1 ring-white/10 backdrop-blur transition hover:-translate-y-1 hover:bg-white/10 hover:shadow-lg" data-reveal>
                <span class="font-display text-3xl font-bold text-[#F2C300]/90 transition group-hover:text-[#F2C300]">{{ str_pad($principle->position, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-3 text-sm font-semibold leading-snug">{{ $principle->localizedTitle() }}</h3>
                @if($principle->localizedDescription())<p class="mt-2 text-xs leading-relaxed text-white/60">{{ $principle->localizedDescription() }}</p>@endif
            </li>
            @endforeach
        </ul>
        @if($principles->contains('is_provisional', true))
            <p class="mt-6 text-xs italic text-white/50">{{ __('repes.portal.provisional_notice') }}</p>
        @endif
    </div>
</section>

{{-- Actualités --}}
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6" aria-labelledby="titre-actus">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.news') }}</p>
            <h2 id="titre-actus" class="mt-2 font-display text-3xl font-bold text-[#0B2D4A]">{{ __('repes.portal.latest_news') }}</h2>
        </div>
        <a href="{{ route('portal.posts') }}" class="shrink-0 rounded-full border-2 border-[#0B2D4A] px-5 py-2 text-sm font-semibold text-[#0B2D4A] transition hover:bg-[#0B2D4A] hover:text-white">{{ __('repes.portal.all_news_link') }}</a>
    </div>
    @if($posts->isNotEmpty())
    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        {{-- À la une --}}
        @php $featured = $posts->first(); @endphp
        <article class="group overflow-hidden rounded-[22px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl" data-reveal>
            <div class="h-56 bg-gradient-to-br from-[#0B2D4A] to-[#128C8A] bg-cover bg-center" @if($featured->image) style="background-image:url('{{ Storage::url($featured->image) }}')" role="img" aria-label="{{ $featured->localizedTitle() }}" @endif></div>
            <div class="p-6">
                <time class="text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $featured->published_at?->toDateString() }}">{{ $featured->published_at?->translatedFormat('d F Y') }}</time>
                <h3 class="mt-2 font-display text-xl font-bold text-[#0B2D4A]">
                    <a href="{{ route('portal.post', $featured) }}" class="transition group-hover:text-[#128C8A]">{{ $featured->localizedTitle() }}</a>
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ Str::limit(app()->getLocale() === 'en' && $featured->body_en ? $featured->body_en : $featured->body_fr, 180) }}</p>
            </div>
        </article>
        <ul class="space-y-6">
            @foreach($posts->skip(1) as $post)
            <li>
                <article class="group flex h-full flex-col justify-center rounded-[22px] bg-white p-6 shadow-md transition hover:-translate-y-1 hover:shadow-xl" data-reveal>
                    <time class="text-xs font-semibold uppercase tracking-wider text-[#128C8A]" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                    <h3 class="mt-2 font-display text-lg font-bold text-[#0B2D4A]">
                        <a href="{{ route('portal.post', $post) }}" class="transition group-hover:text-[#128C8A]">{{ $post->localizedTitle() }}</a>
                    </h3>
                    <p class="mt-2 text-sm text-slate-500">{{ Str::limit(app()->getLocale() === 'en' && $post->body_en ? $post->body_en : $post->body_fr, 110) }}</p>
                </article>
            </li>
            @endforeach
        </ul>
    </div>
    @else
        <p class="mt-8 rounded-[20px] bg-white p-8 text-center text-slate-400 shadow">{{ __('repes.portal.no_news') }}</p>
    @endif
</section>

{{-- Agenda + Publications récentes --}}
<section class="mx-auto grid max-w-7xl gap-6 px-4 pb-16 sm:px-6 lg:grid-cols-2">
    <div class="rounded-[22px] bg-white p-7 shadow-md" aria-labelledby="titre-agenda">
        <div class="flex items-center justify-between">
            <h2 id="titre-agenda" class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.agenda_section') }}</h2>
            <a href="{{ route('portal.agenda') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.see_all') }}</a>
        </div>
        <ul class="mt-5 space-y-4">
            @forelse($events as $event)
            <li class="flex items-center gap-4">
                <time class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-[#F2C300]/15 text-[#0B2D4A]" datetime="{{ $event->starts_at->toDateString() }}">
                    <span class="font-display text-lg font-bold leading-none">{{ $event->starts_at->format('d') }}</span>
                    <span class="text-[10px] font-semibold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
                </time>
                <div>
                    <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $event->localizedTitle() }}</h3>
                    @if($event->location)<p class="text-xs text-slate-400">{{ $event->location }}</p>@endif
                </div>
            </li>
            @empty
            <li class="text-sm italic text-slate-400">{{ __('repes.portal.no_events') }}</li>
            @endforelse
        </ul>
    </div>
    <div class="rounded-[22px] bg-white p-7 shadow-md" aria-labelledby="titre-publi">
        <div class="flex items-center justify-between">
            <h2 id="titre-publi" class="font-display text-xl font-bold text-[#0B2D4A]">{{ __('repes.portal.publications_recent') }}</h2>
            <a href="{{ route('portal.publications') }}" class="text-sm font-semibold text-[#128C8A] hover:underline">{{ __('repes.portal.see_all') }}</a>
        </div>
        <ul class="mt-5 space-y-4">
            @forelse($publications as $doc)
            <li class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#128C8A]/10 text-[#128C8A]" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
                </span>
                <div>
                    <h3 class="text-sm font-semibold text-[#0B2D4A]">{{ $doc->title }}</h3>
                    <p class="text-xs text-slate-400">{{ $doc->created_at?->translatedFormat('d/m/Y') }}</p>
                </div>
            </li>
            @empty
            <li class="text-sm italic text-slate-400">{{ __('repes.portal.no_documents') }}</li>
            @endforelse
        </ul>
    </div>
</section>

{{-- Météo marine — carte animée du vent sur la façade atlantique sénégalaise --}}
<section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6" aria-labelledby="titre-meteo" data-reveal>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-[#128C8A]">{{ __('repes.portal.weather_label') }}</p>
            <h2 id="titre-meteo" class="mt-2 font-display text-2xl font-bold text-[#0B2D4A] sm:text-3xl">{{ __('repes.portal.weather_title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">{{ __('repes.portal.weather_subtitle') }}</p>
        </div>
        <a href="https://embed.windy.com/embed2.html?lat=14.5&lon=-17.2&width=650&height=450&zoom=6&level=surface&overlay=wind&product=ecmwf&menu=&message=&marker=&calendar=now&pressure=&type=map&location=coordinates&detail=truedetail=&metricWind=km/h&metricTemp=%C2%B0C&radarRange=-1" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#128C8A] hover:underline">windy.com ↗</a>
    </div>
    <div class="mt-6 overflow-hidden rounded-[20px] bg-white shadow-lg ring-1 ring-slate-100">
        <iframe
            src="https://embed.windy.com/embed2.html?lat=14.5&lon=-17.2&width=650&height=450&zoom=6&level=surface&overlay=wind&product=ecmwf&menu=&message=&marker=&calendar=now&pressure=&type=map&location=coordinates&detail=truedetail=&metricWind=km/h&metricTemp=%C2%B0C&radarRange=-1"
            title="{{ __('repes.portal.weather_title') }}"
            class="h-[480px] w-full sm:h-[560px]"
            loading="lazy"
            referrerpolicy="no-referrer"
            allowtransparency="true"></iframe>
    </div>
    <p class="mt-3 text-xs text-slate-400">{{ __('repes.portal.weather_credits') }}</p>
</section>

{{-- Partenaires --}}
<section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6" aria-labelledby="titre-partenaires">
    <h2 id="titre-partenaires" class="text-center font-display text-2xl font-bold text-[#0B2D4A]">{{ __('repes.portal.partners_title') }}</h2>
    <p class="mt-2 text-center text-sm text-slate-500">{{ __('repes.portal.partners_subtitle') }}</p>
    <ul class="mt-8 flex flex-wrap items-stretch justify-center gap-4">
        @forelse($partners as $partner)
        <li class="flex min-w-[150px] items-center justify-center rounded-[18px] bg-white px-6 py-5 text-center font-display text-sm font-semibold text-[#0B2D4A] shadow-md transition hover:-translate-y-1 hover:shadow-lg" data-reveal>{{ $partner->name }}</li>
        @empty
        <li class="text-sm italic text-slate-400">{{ __('repes.portal.no_partners') }}</li>
        @endforelse
    </ul>
</section>

{{-- Galerie photographique --}}
@if(isset($galleryItems) && $galleryItems->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6" aria-labelledby="titre-galerie" data-reveal>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#128C8A]">{{ __('repes.portal.gallery') }}</p>
            <h2 id="titre-galerie" class="mt-2 font-display text-2xl font-bold text-[#0B2D4A] sm:text-3xl">{{ __('repes.portal.gallery_home') }}</h2>
        </div>
        <a href="{{ route('portal.gallery') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.ui.view_all') }}</a>
    </div>
    <ul class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-3">
        @foreach($galleryItems as $item)
        <li class="group relative overflow-hidden rounded-[18px] shadow-md" data-reveal>
            <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->localizedTitle() ?? '' }}" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
            @if($item->localizedTitle())
            <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B2D4A]/90 to-transparent px-4 pb-3 pt-8 text-xs font-semibold text-white">{{ $item->localizedTitle() }}</span>
            @endif
        </li>
        @endforeach
    </ul>
</section>
@endif

{{-- Réseaux sociaux --}}
@php $homeSocial = \App\Models\SocialLink::where('active', true)->orderBy('position')->get(); @endphp
@if($homeSocial->isNotEmpty())
<section class="bg-[#0B2D4A] py-14 text-white" aria-labelledby="titre-social" data-reveal>
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-6 px-4 sm:px-6">
        <h2 id="titre-social" class="font-display text-xl font-bold">{{ __('repes.portal.follow_us') }}</h2>
        <ul class="flex items-center gap-4">
            @foreach($homeSocial as $link)
            <li>
                <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="flex h-12 w-12 items-center justify-center rounded-full bg-white/10 transition hover:-translate-y-1 hover:bg-[#F2C300] hover:text-[#0B2D4A]" aria-label="{{ $link->networkLabel() }}">
                    <x-social-icon :network="$link->network" class="h-5 w-5" />
                </a>
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
@endsection

