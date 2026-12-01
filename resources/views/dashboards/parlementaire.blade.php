{{-- Parlementaire : textes, comptes rendus, documents autorisés --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-db.kpi :label="__('repes.dashboard.parliamentary_docs')" :value="$d['docs_count']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/>' />
        <x-db.kpi :label="__('repes.dashboard.approved_minutes')" :value="$d['minutes_validees']->count()" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' />
        <x-db.kpi :label="__('repes.nav.reports')" :value="$d['rapports']->count()" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>' />
    </dl>

    {{-- Documents parlementaires --}}
    <x-db.card :title="__('repes.dashboard.parliamentary_library')" :action="__('repes.nav.parliament')" :actionUrl="route('parliament.index')">
        @if($d['docs_parlementaires']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_parliamentary_docs')" />
        @else
        <ul class="divide-y divide-slate-100">
            @foreach($d['docs_parlementaires'] as $doc)
            <li class="flex items-center gap-3 py-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0B2D4A]/10 text-[#0B2D4A]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $doc->title }}</p>
                    <p class="text-xs text-slate-400">{{ $doc->category }} · {{ $doc->created_at?->format('d/m/Y') }}</p>
                </div>
                <a href="{{ route('documents.download', $doc) }}" class="r-btn-ghost !px-3 !py-1.5 text-xs">{{ __('repes.ui.download') }}</a>
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Comptes rendus validés --}}
        <x-db.card :title="__('repes.dashboard.approved_minutes_list')">
            @if($d['minutes_validees']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_minutes')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['minutes_validees'] as $minute)
                <li class="py-3">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $minute->meeting?->title }}</p>
                    <p class="text-xs text-slate-400">{{ __('repes.dashboard.approved_on') }} {{ $minute->approved_at?->format('d/m/Y') }}</p>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Rapports publics --}}
        <x-db.card :title="__('repes.dashboard.available_reports')" :action="__('repes.nav.reports')" :actionUrl="route('reports.index')">
            @if($d['rapports']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_reports')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['rapports'] as $rapport)
                <li class="py-3">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $rapport->title }}</p>
                    <p class="text-xs text-slate-400">{{ $rapport->generated_at?->format('d/m/Y') }}</p>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>

    {{-- Documents publics --}}
    <x-db.card :title="__('repes.dashboard.public_resources')">
        @if($d['docs_publics']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_documents')" />
        @else
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach($d['docs_publics'] as $doc)
            <li class="rounded-xl bg-slate-50 px-4 py-3">
                <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $doc->title }}</p>
                <p class="text-xs text-slate-400">{{ $doc->category }}</p>
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>
</div>
