{{-- RAF : situation budgétaire, dépenses, écarts, alertes --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.budget_planned')" :value="number_format($d['budget_planned'], 0, ',', ' ')" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-3 0-5 1.3-5 3s2 3 5 3 5 1.3 5 3-2 3-5 3m0-12V6m0 15v-2"/>' />
        <x-db.kpi :label="__('repes.dashboard.budget_consumed')" :value="number_format($d['budget_consumed'], 0, ',', ' ')" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>' />
        <x-db.kpi :label="__('repes.dashboard.budget_remaining')" :value="number_format($d['budget_remaining'], 0, ',', ' ')" accent="{{ $d['budget_remaining'] < 0 ? 'text-red-600' : 'text-[#00853F]' }}" iconbg="{{ $d['budget_remaining'] < 0 ? 'bg-red-100 text-red-600' : 'bg-[#00853F]/10 text-[#00853F]' }}" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-3 0-5 1.3-5 3s2 3 5 3 5 1.3 5 3-2 3-5 3m0-12V6m0 15v-2"/>' />
        <x-db.kpi :label="__('repes.dashboard.consumption_rate')" :value="$d['budget_ratio'] . ' %'" accent="{{ $d['budget_ratio'] >= 80 ? 'text-red-600' : 'text-[#C79A00]' }}" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>' />
    </dl>

    {{-- Alertes budgétaires --}}
    @if($d['alertes']->isNotEmpty())
    <section class="rounded-[18px] border-2 border-red-200 bg-red-50 p-5" role="alert">
        <h2 class="flex items-center gap-2 font-display text-base font-bold text-red-700">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            {{ __('repes.dashboard.budget_alerts') }}
        </h2>
        <ul class="mt-3 space-y-2">
            @foreach($d['alertes'] as $alerte)
            <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-4 py-2.5 text-sm">
                <span class="font-semibold text-slate-700">{{ $alerte['title'] }}</span>
                <span class="font-bold {{ $alerte['ratio'] >= 100 ? 'text-red-600' : 'text-[#C79A00]' }}">{{ $alerte['ratio'] }} % {{ __('repes.dashboard.consumed') }}</span>
            </li>
            @endforeach
        </ul>
    </section>
    @endif

    {{-- Consommation par activité --}}
    <x-db.card :title="__('repes.dashboard.consumption_by_activity')" :action="__('repes.nav.budget')" :actionUrl="route('budget.index')">
        @if($d['par_activite']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_budget_data')" />
        @else
        <ul class="space-y-4">
            @foreach($d['par_activite'] as $ligne)
            <li>
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-slate-600">{{ $ligne['title'] }}</span>
                    <span class="text-slate-400">
                        {{ number_format($ligne['consumed'], 0, ',', ' ') }} / {{ number_format($ligne['planned'], 0, ',', ' ') }}
                        <span class="ml-1 font-bold {{ $ligne['ratio'] >= 100 ? 'text-red-600' : ($ligne['ratio'] >= 80 ? 'text-[#C79A00]' : 'text-[#128C8A]') }}">{{ $ligne['ratio'] }} %</span>
                    </span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $ligne['ratio'] >= 100 ? 'bg-red-500' : ($ligne['ratio'] >= 80 ? 'bg-[#F2C300]' : 'bg-[#128C8A]') }}" style="width: {{ min(100, $ligne['ratio']) }}%"></div>
                </div>
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Dépenses récentes --}}
        <x-db.card :title="__('repes.dashboard.recent_expenses')">
            @if($d['expenses_recent']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_expenses')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['expenses_recent'] as $expense)
                <li class="flex items-center gap-3 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $expense->label }}</p>
                        <p class="text-xs text-slate-400">{{ $expense->activite?->title }} · {{ $expense->spent_at?->format('d/m/Y') }}</p>
                    </div>
                    <span class="font-display text-sm font-bold text-[#0B2D4A]">{{ number_format((float) $expense->amount, 0, ',', ' ') }}</span>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Synthèse du mois --}}
        <x-db.card :title="__('repes.dashboard.month_summary')">
            <dl class="grid grid-cols-2 gap-4">
                <div class="rounded-xl bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.expenses_this_month') }}</dt>
                    <dd class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ number_format($d['expenses_month'], 0, ',', ' ') }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.expenses_count') }}</dt>
                    <dd class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['expenses_count'] }}</dd>
                </div>
            </dl>
        </x-db.card>
    </div>
</div>
