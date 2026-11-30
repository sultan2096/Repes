@extends('portal.layout')

@section('title', __('repes.portal_title'))

@section('content')
{{-- Hero --}}
<section class="relative overflow-hidden bg-[#0B2D4A] text-white" aria-label="{{ __('repes.portal.home') }}">
    @if(file_exists(public_path('assets/repes/hero/pirogues.jpg')))
    <img src="{{ asset('assets/repes/hero/pirogues.jpg') }}" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-r from-[#0B2D4A] via-[#0B2D4A]/95 to-[#0B2D4A]/70" aria-hidden="true"></div>
    <div class="absolute inset-0 opacity-20" style="background-image:radial-gradient(circle at 85% 20%, #128C8A 0%, transparent 45%), radial-gradient(circle at 70% 90%, #F2C300 0%, transparent 35%)" aria-hidden="true"></div>
    <div class="relative mx-auto max-w-7xl px-4 pb-28 pt-16 sm:px-6 sm:pb-32 sm:pt-24">
        <p class="inline-flex items-center gap-2 rounded-full border border-[#F2C300]/50 bg-[#F2C300]/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-[#F2C300]">
            {{ $programme?->title ?? 'O5 Sénégal EJF 2026 · GPS 2' }}
        </p>
        <h1 class="mt-6 max-w-3xl font-display text-4xl font-bold leading-tight sm:text-5xl lg:text-6xl">
            {{ __('repes.portal.hero_title') }}
        </h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/80">{{ __('repes.portal.hero_intro') }}</p>
        <div class="mt-8 flex flex-wrap gap-4">
            <a href="#programme" class="rounded-full bg-[#F2C300] px-7 py-3 font-semibold text-[#0B2D4A] shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-2 focus-visible:ring-white">{{ __('repes.portal.discover_programme') }}</a>
            <a href="{{ route('login') }}" class="rounded-full border-2 border-white/70 px-7 py-3 font-semibold text-white transition hover:-translate-y-0.5 hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-[#F2C300]">{{ __('repes.portal.access_secure_area') }}</a>
        </div>
    </div>
</section>

{{-- Chiffres clés chevauchant le hero --}}
<section class="relative z-10 mx-auto -mt-16 max-w-7xl px-4 sm:px-6" aria-label="{{ __('repes.portal.stat_period') }}">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-[20px] bg-white p-6 shadow-lg transition hover:-translate-y-1 hover:shadow-xl">
            <dt class="text-sm font-medium text-slate-500">{{ __('repes.portal.stat_activities') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#0B2D4A]">{{ $stats['activites'] }}</dd>
        </div>
        <div class="rounded-[20px] bg-white p-6 shadow-lg transition hover:-translate-y-1 hover:shadow-xl">
            <dt class="text-sm font-medium text-slate-500">{{ __('repes.portal.stat_partners') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#128C8A]">{{ $stats['partenaires'] }}</dd>
        </div>
        <div class="rounded-[20px] bg-white p-6 shadow-lg transition hover:-translate-y-1 hover:shadow-xl">
            <dt class="text-sm font-medium text-slate-500">{{ __('repes.portal.stat_results') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#0B2D4A]">{{ $stats['resultats'] }}</dd>
        </div>
        <div class="rounded-[20px] bg-[#F2C300] p-6 shadow-lg transition hover:-translate-y-1 hover:shadow-xl">
            <dt class="text-sm font-medium text-[#0B2D4A]/70">{{ __('repes.portal.stat_period') }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#0B2D4A]">{{ $stats['annees'] }}</dd>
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
            <li class="flex items-start gap-4 rounded-[20px] bg-white p-5 shadow-md transition hover:-translate-y-1 hover:shadow-lg">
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
            <li class="group rounded-[18px] bg-white/5 p-5 ring-1 ring-white/10 backdrop-blur transition hover:-translate-y-1 hover:bg-white/10 hover:shadow-lg">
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
        <article class="group overflow-hidden rounded-[22px] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl">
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
                <article class="group flex h-full flex-col justify-center rounded-[22px] bg-white p-6 shadow-md transition hover:-translate-y-1 hover:shadow-xl">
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

{{-- Partenaires --}}
<section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6" aria-labelledby="titre-partenaires">
    <h2 id="titre-partenaires" class="text-center font-display text-2xl font-bold text-[#0B2D4A]">{{ __('repes.portal.partners_title') }}</h2>
    <p class="mt-2 text-center text-sm text-slate-500">{{ __('repes.portal.partners_subtitle') }}</p>
    <ul class="mt-8 flex flex-wrap items-stretch justify-center gap-4">
        @forelse($partners as $partner)
        <li class="flex min-w-[150px] items-center justify-center rounded-[18px] bg-white px-6 py-5 text-center font-display text-sm font-semibold text-[#0B2D4A] shadow-md transition hover:-translate-y-1 hover:shadow-lg">{{ $partner->name }}</li>
        @empty
        <li class="text-sm italic text-slate-400">{{ __('repes.portal.no_partners') }}</li>
        @endforelse
    </ul>
</section>
@endsection
