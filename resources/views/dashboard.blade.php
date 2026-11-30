<x-app-layout>
<x-slot name="header">{{ __('repes.nav.dashboard') }}</x-slot>

@php
$rate = $dashboard['global_rate'] ?? 0;
$total = max(1, $dashboard['activities_total']);
$kpis = [
    ['label' => __('repes.dashboard.activities'), 'value' => $dashboard['activities_total'], 'color' => '#0B2D4A', 'bg' => 'bg-white', 'accent' => 'text-[#0B2D4A]', 'iconbg' => 'bg-[#0B2D4A]/10 text-[#0B2D4A]', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>'],
    ['label' => __('repes.dashboard.completed'), 'value' => $dashboard['activities_completed'], 'color' => '#00853F', 'bg' => 'bg-white', 'accent' => 'text-[#00853F]', 'iconbg' => 'bg-[#00853F]/10 text-[#00853F]', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>'],
    ['label' => __('repes.dashboard.late'), 'value' => $dashboard['activities_late'], 'color' => '#F2C300', 'bg' => 'bg-white', 'accent' => 'text-[#C79A00]', 'iconbg' => 'bg-[#F2C300]/15 text-[#C79A00]', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>'],
    ['label' => __('repes.dashboard.global_rate'), 'value' => ($dashboard['global_rate'] ?? 'N/A') . (is_numeric($dashboard['global_rate']) ? ' %' : ''), 'color' => '#128C8A', 'bg' => 'bg-white', 'accent' => 'text-[#128C8A]', 'iconbg' => 'bg-[#128C8A]/10 text-[#128C8A]', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>'],
];
@endphp

<div class="space-y-6">
    {{-- Cartes KPI --}}
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach($kpis as $kpi)
        <div class="flex items-center gap-4 rounded-[18px] {{ $kpi['bg'] }} p-5 shadow-md transition hover:-translate-y-0.5 hover:shadow-lg">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $kpi['iconbg'] }}" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $kpi['icon'] !!}</svg>
            </span>
            <span>
                <dt class="text-xs font-medium text-slate-500">{{ $kpi['label'] }}</dt>
                <dd class="font-display text-2xl font-bold {{ $kpi['accent'] }}">{{ $kpi['value'] }}</dd>
            </span>
        </div>
        @endforeach
    </dl>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Donut avancement global --}}
        <div class="rounded-[18px] bg-white p-6 shadow-md">
            <h2 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.dashboard.global_progress') }}</h2>
            <div class="mt-6 flex items-center justify-center">
                <div class="relative flex h-44 w-44 items-center justify-center rounded-full" style="background: conic-gradient(#128C8A {{ min(100, $rate) * 3.6 }}deg, #E9EEF2 0deg)" role="img" aria-label="{{ __('repes.dashboard.global_rate') }} : {{ $rate }} %">
                    <div class="flex h-32 w-32 flex-col items-center justify-center rounded-full bg-white">
                        <span class="font-display text-4xl font-bold text-[#0B2D4A]">{{ $rate }}<span class="text-xl">%</span></span>
                        <span class="text-xs text-slate-400">{{ __('repes.dashboard.global_rate') }}</span>
                    </div>
                </div>
            </div>
            @if($roleView === 'coordination')
            <div class="mt-6 flex items-center justify-between rounded-xl bg-[#F2C300]/10 px-4 py-3">
                <span class="text-sm font-medium text-slate-600">{{ __('repes.dashboard.pending_validations') }}</span>
                <span class="font-display text-xl font-bold text-[#C79A00]">{{ $dashboard['validations_pending'] }}</span>
            </div>
            @endif
        </div>

        {{-- Activités par statut --}}
        <div class="rounded-[18px] bg-white p-6 shadow-md lg:col-span-2">
            <h2 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.dashboard.by_status') }}</h2>
            @php
            $statusMeta = [
                'planned' => ['label' => __('repes.dashboard.status_planned'), 'color' => '#94A3B8'],
                'in_progress' => ['label' => __('repes.dashboard.status_in_progress'), 'color' => '#128C8A'],
                'in_validation' => ['label' => __('repes.dashboard.in_validation'), 'color' => '#F2C300'],
                'completed' => ['label' => __('repes.dashboard.completed'), 'color' => '#00853F'],
                'late' => ['label' => __('repes.dashboard.late'), 'color' => '#E31B23'],
                'cancelled' => ['label' => __('repes.dashboard.cancelled'), 'color' => '#CBD5E1'],
            ];
            $maxStatus = max(1, collect($dashboard['by_status'])->max());
            @endphp
            <ul class="mt-5 space-y-3">
                @foreach($statusMeta as $key => $meta)
                @php $v = (int) ($dashboard['by_status'][$key] ?? 0); @endphp
                <li class="flex items-center gap-3 text-sm">
                    <span class="w-32 shrink-0 text-slate-600">{{ $meta['label'] }}</span>
                    <span class="h-5 flex-1 overflow-hidden rounded-full bg-slate-100">
                        <span class="block h-full rounded-full transition-all" style="width:{{ round($v / $maxStatus * 100) }}%;background:{{ $meta['color'] }}"></span>
                    </span>
                    <span class="w-8 text-right font-semibold text-slate-700">{{ $v }}</span>
                </li>
                @endforeach
            </ul>

            {{-- Échéances --}}
            <h2 class="mt-8 font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.dashboard.deadlines') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse($dashboard['upcoming_deadlines'] as $activity)
                <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <a class="font-medium text-[#0B2D4A] hover:text-[#128C8A]" href="{{ route('activites.show', $activity) }}">{{ str()->limit($activity->title, 45) }}</a>
                    <span class="flex shrink-0 items-center gap-2">
                        <time class="rounded-full bg-[#F2C300]/15 px-2.5 py-0.5 text-xs font-semibold text-[#8a6d00]" datetime="{{ $activity->end_date->toDateString() }}">{{ $activity->end_date->format('d/m/Y') }}</time>
                        <span class="w-10 text-right text-xs font-semibold text-slate-500">{{ $activity->currentRate() }} %</span>
                    </span>
                </li>
                @empty
                <li class="py-3 text-sm italic text-slate-400">{{ __('repes.dashboard.no_deadline') }}</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Budget (coordination / finance) --}}
    @if(in_array($roleView, ['coordination', 'finance']))
    @php $max = max(1, collect($dashboard['budget_by_activity'])->max('planned')); @endphp
    <div class="rounded-[18px] bg-white p-6 shadow-md">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.dashboard.budget_by_activity') }}</h2>
            <p class="text-sm text-slate-500">{{ __('repes.dashboard.budget_planned') }} : <strong class="text-[#0B2D4A]">{{ number_format($dashboard['budget_planned'], 0, ',', ' ') }}</strong> — {{ __('repes.dashboard.budget_consumed') }} : <strong class="text-[#C79A00]">{{ number_format($dashboard['budget_consumed'], 0, ',', ' ') }}</strong></p>
        </div>
        <ul class="mt-5 space-y-4">
            @foreach($dashboard['budget_by_activity'] as $row)
            <li>
                <div class="mb-1 flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-700">{{ $row['title'] }}</span>
                    <span class="text-xs text-slate-400">{{ number_format($row['consumed'], 0, ',', ' ') }} / {{ number_format($row['planned'], 0, ',', ' ') }}</span>
                </div>
                <div class="flex h-3 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full bg-[#0B2D4A]" style="width:{{ round($row['planned'] / $max * 100) }}%"></span>
                </div>
                <div class="mt-1 flex h-2 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full bg-[#F2C300]" style="width:{{ round($row['consumed'] / $max * 100) }}%"></span>
                </div>
            </li>
            @endforeach
        </ul>
        <p class="mt-4 flex items-center gap-4 text-xs text-slate-400">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#0B2D4A]"></span>{{ __('repes.dashboard.budget_planned') }}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#F2C300]"></span>{{ __('repes.dashboard.budget_consumed') }}</span>
        </p>
    </div>
    @endif
</div>
</x-app-layout>
