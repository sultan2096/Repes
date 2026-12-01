{{-- Suivi-évaluation : indicateurs, objectifs, taux d'exécution --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.indicators')" :value="$d['indicateurs_total']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>' />
        <x-db.kpi :label="__('repes.dashboard.indicators_reached')" :value="$d['indicateurs_atteints']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' />
        <x-db.kpi :label="__('repes.dashboard.execution_rate')" :value="$d['taux_execution']['rate'] . ' %'" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>' />
        <x-db.kpi :label="__('repes.dashboard.activities')" :value="$d['activities_total']" accent="text-[#C79A00]" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>' />
    </dl>

    {{-- Indicateurs de performance --}}
    <x-db.card :title="__('repes.dashboard.performance_indicators')">
        @if($d['indicateurs']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_indicators')" />
        @else
        <div class="overflow-x-auto">
            <table class="r-table">
                <thead>
                    <tr>
                        <th>{{ __('repes.dashboard.indicator') }}</th>
                        <th>{{ __('repes.dashboard.result') }}</th>
                        <th class="text-right">{{ __('repes.dashboard.baseline') }}</th>
                        <th class="text-right">{{ __('repes.dashboard.actual') }}</th>
                        <th class="text-right">{{ __('repes.dashboard.target') }}</th>
                        <th class="w-48">{{ __('repes.dashboard.achievement') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($d['indicateurs'] as $ind)
                    <tr>
                        <td class="font-semibold text-slate-700">{{ $ind['label'] }}</td>
                        <td class="text-xs text-slate-400">{{ $ind['resultat'] }}</td>
                        <td class="text-right text-slate-500">{{ $ind['baseline'] }}</td>
                        <td class="text-right font-bold text-[#0B2D4A]">{{ $ind['actual'] }} <span class="text-xs font-normal text-slate-400">{{ $ind['unit'] }}</span></td>
                        <td class="text-right text-slate-500">{{ $ind['target'] }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $ind['rate'] >= 100 ? 'bg-[#00853F]' : ($ind['rate'] >= 50 ? 'bg-[#128C8A]' : 'bg-[#F2C300]') }}" style="width: {{ min(100, $ind['rate']) }}%"></div>
                                </div>
                                <span class="w-12 text-right text-xs font-bold {{ $ind['rate'] >= 100 ? 'text-[#00853F]' : 'text-slate-600' }}">{{ $ind['rate'] }} %</span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Évolution des activités par statut --}}
        <x-db.card :title="__('repes.dashboard.activities_by_status')">
            @php $total = max(1, array_sum($d['by_status'])); @endphp
            @if(empty($d['by_status']))
                <x-db.empty :message="__('repes.dashboard.no_activities')" />
            @else
            <ul class="space-y-3">
                @foreach(['planned' => '#94A3B8', 'in_progress' => '#128C8A', 'in_validation' => '#F2C300', 'completed' => '#00853F', 'late' => '#DC2626', 'cancelled' => '#64748B'] as $status => $color)
                    @php $count = (int) ($d['by_status'][$status] ?? 0); @endphp
                    <li>
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-600">{{ __('repes.status.'.$status) }}</span>
                            <span class="font-bold text-slate-500">{{ $count }} · {{ round($count / $total * 100) }} %</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full" style="width: {{ round($count / $total * 100) }}%; background: {{ $color }}"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 rounded-xl bg-[#128C8A]/5 px-4 py-3 text-sm text-slate-600">
                <span class="font-bold text-[#128C8A]">{{ $d['taux_execution']['completed'] }}/{{ $d['taux_execution']['total'] }}</span>
                {{ __('repes.dashboard.activities_completed_detail') }}
            </p>
            @endif
        </x-db.card>

        {{-- Rapports récents --}}
        <x-db.card :title="__('repes.dashboard.recent_reports')" :action="__('repes.nav.reports')" :actionUrl="route('reports.index')">
            @if($d['rapports_recents']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_reports')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['rapports_recents'] as $rapport)
                <li class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#F2C300]/15 text-[#C79A00]" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l4 4v14H7z"/><path stroke-linecap="round" d="M15 3v4h4"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $rapport->title }}</p>
                        <p class="text-xs text-slate-400">{{ $rapport->generated_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>
</div>
