{{-- Partenaire technique : projets concernés, documents partagés, réunions --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.shared_documents')" :value="$d['docs_count']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/>' />
        <x-db.kpi :label="__('repes.dashboard.my_contributions')" :value="$d['contributions_count']" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>' />
        <x-db.kpi :label="__('repes.dashboard.upcoming_meetings')" :value="$d['mes_reunions']->count()" accent="text-[#C79A00]" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/>' />
        <x-db.kpi :label="__('repes.dashboard.activities_in_progress')" :value="$d['activites_en_cours'] . '/' . $d['activites_total']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>' />
    </dl>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Documents partagés --}}
        <x-db.card :title="__('repes.dashboard.accessible_documents')" :action="__('repes.nav.documents')" :actionUrl="route('documents.index')">
            @if($d['docs_accessibles']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_documents')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['docs_accessibles'] as $doc)
                <li class="flex items-center gap-3 py-3">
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

        {{-- Mes réunions --}}
        <x-db.card :title="__('repes.dashboard.my_meetings')">
            @if($d['mes_reunions']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_meetings')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['mes_reunions'] as $meeting)
                <li class="py-3">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $meeting->title }}</p>
                    <p class="text-xs text-slate-400">{{ $meeting->starts_at?->format('d/m/Y H:i') }} · {{ $meeting->location }}</p>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Mes contributions transmises --}}
        <x-db.card :title="__('repes.contributions.title')" :action="__('repes.nav.contributions')" :actionUrl="route('contributions.index')">
            @if($d['mes_contributions']->isEmpty())
                <x-db.empty :message="__('repes.contributions.empty')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['mes_contributions'] as $contribution)
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <div class="min-w-0">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $contribution->title }}</p>
                        <p class="text-xs text-slate-400">{{ $contribution->created_at?->format('d/m/Y') }}</p>
                    </div>
                    <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A] shrink-0">{{ __('repes.contributions.status.'.$contribution->status) }}</span>
                </li>
                @endforeach
            </ul>
            @endif
            <a href="{{ route('contributions.create') }}" class="r-btn-primary mt-3 inline-block !py-2 text-xs">{{ __('repes.contributions.new') }}</a>
        </x-db.card>

        {{-- Documents contribués --}}
        <x-db.card :title="__('repes.dashboard.my_contributed_documents')">
            @if($d['mes_documents']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_contributions')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['mes_documents'] as $doc)
                <li class="py-2.5">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $doc->title }}</p>
                    <p class="text-xs text-slate-400">{{ $doc->created_at?->format('d/m/Y') }}</p>
                </li>
                @endforeach
            </ul>
            @endif
            <a href="{{ route('documents.create') }}" class="r-btn-primary mt-3 inline-block !py-2 text-xs">{{ __('repes.dashboard.contribute_document') }}</a>
        </x-db.card>

        {{-- Rapports --}}
        <x-db.card :title="__('repes.dashboard.available_reports')" :action="__('repes.nav.reports')" :actionUrl="route('reports.index')">
            @if($d['rapports']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_reports')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['rapports'] as $rapport)
                <li class="py-2.5">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $rapport->title }}</p>
                    <p class="text-xs text-slate-400">{{ $rapport->generated_at?->format('d/m/Y') }}</p>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>
</div>
