{{-- Coordonnateur : pilotage du programme — frise chronologique, validations, échéances --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.validations_pending')" :value="$d['validations_pending']" accent="text-[#C79A00]" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.late')" :value="$d['late_count']" accent="text-red-600" iconbg="bg-red-100 text-red-600" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.activities')" :value="$d['total']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>' />
        <x-db.kpi :label="__('repes.nav.meetings')" :value="$d['meetings_upcoming']->count()" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/>' />
    </dl>

    {{-- Frise chronologique des activités --}}
    <x-db.card :title="__('repes.dashboard.timeline')" :action="__('repes.nav.activities')" :actionUrl="route('activites.index')">
        @if($d['timeline']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_activities')" />
        @else
        <div class="overflow-x-auto">
            <div class="min-w-[640px]">
                <div class="mb-2 flex justify-between text-[11px] font-semibold text-slate-400">
                    <span>{{ $d['timeline_bounds']['min']?->format('m/Y') }}</span>
                    <span>{{ $d['timeline_bounds']['max']?->format('m/Y') }}</span>
                </div>
                <ul class="space-y-2.5">
                    @foreach($d['timeline'] as $item)
                    <li>
                        <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                            <span class="min-w-0 font-semibold text-slate-600">{{ $item['title'] }}</span>
                            <span class="shrink-0 font-bold text-slate-400">{{ $item['rate'] }} %</span>
                        </div>
                        <div class="relative h-4 rounded-full bg-slate-100">
                            <span class="absolute top-0 h-4 rounded-full {{ $item['status'] === 'late' ? 'bg-red-400' : ($item['status'] === 'completed' ? 'bg-[#00853F]' : 'bg-[#128C8A]') }} opacity-80" style="left: {{ $item['left'] }}%; width: {{ $item['width'] }}%"></span>
                            <span class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-white/80" style="left: {{ $item['left'] }}%; width: {{ $item['width'] * $item['rate'] / 100 }}%"></span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                <p class="mt-3 flex flex-wrap gap-4 text-[11px] text-slate-400">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#128C8A]"></span>{{ __('repes.status.in_progress') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#00853F]"></span>{{ __('repes.status.completed') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>{{ __('repes.status.late') }}</span>
                    <span class="italic">{{ __('repes.dashboard.timeline_hint') }}</span>
                </p>
            </div>
        </div>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Validations en attente --}}
        <x-db.card :title="__('repes.dashboard.validations_to_review')" :action="__('repes.nav.activities')" :actionUrl="route('activites.index')">
            @if($d['validations_list']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_pending_validations')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['validations_list'] as $av)
                <li class="flex flex-wrap items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F2C300]/15 font-display text-xs font-bold text-[#C79A00]">{{ strtoupper(substr($av->author?->name ?? '?', 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $av->activite?->title }}</p>
                        <p class="text-xs text-slate-400">{{ $av->author?->name }} · {{ $av->created_at?->diffForHumans() }}</p>
                    </div>
                    <span class="r-badge bg-[#128C8A]/10 text-[#128C8A]">{{ (int) $av->rate }} %</span>
                    <x-status-badge status="pending" />
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Activités en retard --}}
        <x-db.card :title="__('repes.dashboard.late_activities')">
            @if($d['late_activities']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_late_activities')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['late_activities'] as $act)
                <li class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $act->title }}</p>
                        <p class="text-xs text-slate-400">{{ $act->owner?->name }} · {{ __('repes.dashboard.deadline') }} {{ $act->end_date?->format('d/m/Y') }}</p>
                    </div>
                    <span class="text-sm font-bold text-red-600">{{ $act->currentRate() }} %</span>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Échéances à 30 jours --}}
        <x-db.card :title="__('repes.dashboard.deadlines_30d')">
            @if($d['deadlines']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_deadlines')" />
            @else
            <ul class="space-y-2">
                @foreach($d['deadlines'] as $act)
                <li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3">
                    <time class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-[#0B2D4A] text-white" datetime="{{ $act->end_date?->toDateString() }}">
                        <span class="font-display text-sm font-bold leading-none">{{ $act->end_date?->format('d') }}</span>
                        <span class="text-[9px] uppercase">{{ $act->end_date?->format('M') }}</span>
                    </time>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $act->title }}</p>
                        <p class="text-xs text-slate-400">{{ $act->owner?->name }}</p>
                    </div>
                    <span class="text-xs font-bold text-[#C79A00]">{{ __('repes.dashboard.days_left', ['count' => (int) now()->diffInDays($act->end_date)]) }}</span>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Réunions à venir --}}
        <x-db.card :title="__('repes.dashboard.upcoming_meetings')" :action="__('repes.nav.meetings')" :actionUrl="route('meetings.index')">
            @if($d['meetings_upcoming']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_meetings')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['meetings_upcoming'] as $meeting)
                <li class="flex items-center gap-3 py-3">
                    <time class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-[#128C8A] text-white" datetime="{{ $meeting->starts_at?->toDateString() }}">
                        <span class="font-display text-sm font-bold leading-none">{{ $meeting->starts_at?->format('d') }}</span>
                        <span class="text-[9px] uppercase">{{ $meeting->starts_at?->format('M') }}</span>
                    </time>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $meeting->title }}</p>
                        <p class="text-xs text-slate-400">{{ $meeting->starts_at?->format('H:i') }} · {{ $meeting->location }}</p>
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>
</div>
