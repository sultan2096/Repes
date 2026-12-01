{{-- Agent de projet : espace personnel — mes activités, mes avancements, mes échéances --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.my_activities')" :value="$d['total']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>' />
        <x-db.kpi :label="__('repes.dashboard.completed')" :value="$d['terminees']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' />
        <x-db.kpi :label="__('repes.dashboard.late')" :value="$d['en_retard']" accent="{{ $d['en_retard'] > 0 ? 'text-red-600' : 'text-slate-700' }}" iconbg="{{ $d['en_retard'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }}" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.to_correct')" :value="$d['avancements_rejected']->count()" accent="{{ $d['avancements_rejected']->isNotEmpty() ? 'text-[#C79A00]' : 'text-slate-700' }}" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>' />
    </dl>

    {{-- Rejets à corriger --}}
    @if($d['avancements_rejected']->isNotEmpty())
    <section class="rounded-[18px] border-2 border-[#F2C300] bg-[#F2C300]/10 p-5" role="alert">
        <h2 class="font-display text-base font-bold text-[#C79A00]">{{ __('repes.dashboard.rejected_to_correct') }}</h2>
        <ul class="mt-3 space-y-2">
            @foreach($d['avancements_rejected'] as $av)
            <li class="rounded-xl bg-white px-4 py-3">
                <p class="text-sm font-semibold text-slate-700">{{ $av->activite?->title }} — {{ (int) $av->rate }} %</p>
                <p class="mt-1 text-xs text-red-600">{{ __('repes.dashboard.rejection_motive') }} : {{ $av->rejection_reason }}</p>
                <a href="{{ route('activites.show', $av->activite) }}" class="r-link mt-1 inline-block text-xs">{{ __('repes.dashboard.correct_now') }} →</a>
            </li>
            @endforeach
        </ul>
    </section>
    @endif

    {{-- Mes activités assignées --}}
    <x-db.card :title="__('repes.dashboard.my_assigned_activities')" :action="__('repes.nav.activities')" :actionUrl="route('activites.index')">
        @if($d['mes_activites']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_my_activities')" />
        @else
        <ul class="divide-y divide-slate-100">
            @foreach($d['mes_activites'] as $act)
            <li class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('activites.show', $act) }}" class="block truncate text-sm font-semibold text-[#0B2D4A] hover:text-[#128C8A]">{{ $act->title }}</a>
                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-2 w-32 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#128C8A]" style="width: {{ min(100, $act->currentRate()) }}%"></div>
                        </div>
                        <span class="text-xs font-bold text-slate-500">{{ $act->currentRate() }} %</span>
                    </div>
                </div>
                <span class="text-xs text-slate-400">{{ $act->end_date?->format('d/m/Y') }}</span>
                <x-status-badge :status="$act->status" />
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Échéances personnelles --}}
        <x-db.card :title="__('repes.dashboard.my_deadlines')">
            @if($d['echeances']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_deadlines')" />
            @else
            <ul class="space-y-2">
                @foreach($d['echeances'] as $act)
                <li class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                    <time class="font-display text-sm font-bold text-[#C79A00]" datetime="{{ $act->end_date?->toDateString() }}">{{ $act->end_date?->format('d/m') }}</time>
                    <span class="min-w-0 text-xs font-semibold text-slate-600">{{ $act->title }}</span>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Mes réunions --}}
        <x-db.card :title="__('repes.dashboard.my_meetings')" :action="__('repes.nav.meetings')" :actionUrl="route('meetings.index')">
            @if($d['mes_reunions']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_meetings')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['mes_reunions'] as $meeting)
                <li class="py-2.5">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $meeting->title }}</p>
                    <p class="text-xs text-slate-400">{{ $meeting->starts_at?->format('d/m/Y H:i') }} · {{ $meeting->location }}</p>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Mes documents déposés --}}
        <x-db.card :title="__('repes.dashboard.my_documents')" :action="__('repes.nav.documents')" :actionUrl="route('documents.index')">
            @if($d['mes_documents']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_documents')" />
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
            <a href="{{ route('documents.create') }}" class="r-btn-primary mt-3 inline-block !py-2 text-xs">{{ __('repes.dashboard.deposit_document') }}</a>
        </x-db.card>
    </div>

    {{-- Avancements en attente de validation --}}
    <x-db.card :title="__('repes.dashboard.my_pending_advancements')">
        @if($d['avancements_pending']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_pending')" />
        @else
        <ul class="divide-y divide-slate-100">
            @foreach($d['avancements_pending'] as $av)
            <li class="flex items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $av->activite?->title }}</p>
                    <p class="text-xs text-slate-400">{{ $av->created_at?->diffForHumans() }}</p>
                </div>
                <span class="r-badge bg-[#F2C300]/15 text-[#C79A00]">{{ (int) $av->rate }} %</span>
                <x-status-badge status="pending" />
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>
</div>
