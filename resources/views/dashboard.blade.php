<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('repes.nav.dashboard') }}</h2></x-slot>
@php $max = max(1, collect($dashboard['budget_by_activity'])->max('planned')); @endphp
<div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
<div class="grid md:grid-cols-4 gap-4">
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">{{ __('repes.dashboard.activities') }}</div><div class="text-2xl font-bold">{{ $dashboard['activities_total'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">{{ __('repes.dashboard.late') }}</div><div class="text-2xl font-bold text-red-600">{{ $dashboard['activities_late'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">{{ __('repes.dashboard.completed') }}</div><div class="text-2xl font-bold text-green-700">{{ $dashboard['activities_completed'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">{{ __('repes.dashboard.global_rate') }}</div><div class="text-2xl font-bold">{{ $dashboard['global_rate'] ?? 'N/A' }} %</div></div>
</div>

@if($roleView === 'coordination')
<div class="grid md:grid-cols-2 gap-4">
<div class="bg-white rounded shadow p-4"><h3 class="font-semibold mb-3">{{ __('repes.dashboard.by_status') }}</h3>
@foreach(['planned'=>__('Planned'),'in_progress'=>__('In progress'),'in_validation'=>__('In validation'),'completed'=>__('Completed'),'late'=>__('Late'),'cancelled'=>__('Cancelled')] as $key=>$label)
@php $v=$dashboard['by_status'][$key] ?? 0; $pct=$dashboard['activities_total']>0?round($v/$dashboard['activities_total']*100):0; @endphp
<div class="flex items-center gap-2 py-1 text-sm"><span class="w-28">{{ $label }}</span><div class="flex-1 bg-gray-100 rounded h-4"><div class="h-4 rounded @if($key==='late')bg-red-500 @elseif($key==='completed')bg-green-600 @else bg-[#128C8A] @endif" style="width:{{ $pct }}%"></div></div><span class="w-10 text-right">{{ $v }}</span></div>
@endforeach</div>
<div class="bg-white rounded shadow p-4"><h3 class="font-semibold">{{ __('repes.dashboard.pending_validations') }}</h3><div class="text-3xl font-bold text-[#F2C300]">{{ $dashboard['validations_pending'] }}</div></div>
</div>
@endif

@if(in_array($roleView, ['coordination','finance']))
<div class="bg-white rounded shadow p-4"><h3 class="font-semibold mb-3">{{ __('repes.dashboard.budget_by_activity') }}</h3>
<div class="mb-2 text-sm">Total prévu : {{ number_format($dashboard['budget_planned'],0,',',' ') }} — consommé : {{ number_format($dashboard['budget_consumed'],0,',',' ') }}</div>
@foreach($dashboard['budget_by_activity'] as $row)
<div class="py-1"><div class="text-sm">{{ $row['title'] }}</div>
<div class="flex items-center gap-2"><div class="flex-1 bg-gray-100 rounded h-3"><div class="h-3 bg-[#0B2D4A] rounded" style="width:{{ round($row['planned']/$max*100) }}%"></div></div><span class="text-xs w-24 text-right">{{ number_format($row['planned'],0,',',' ') }}</span></div>
<div class="flex items-center gap-2"><div class="flex-1 bg-gray-100 rounded h-3"><div class="h-3 bg-[#F2C300] rounded" style="width:{{ round($row['consumed']/$max*100) }}%"></div></div><span class="text-xs w-24 text-right">{{ number_format($row['consumed'],0,',',' ') }}</span></div>
</div>
@endforeach</div>
@endif

<div class="bg-white rounded shadow p-4"><h3 class="font-semibold">{{ __('repes.dashboard.deadlines') }}</h3>@forelse($dashboard['upcoming_deadlines'] as $activity)<div class="border-b py-2"><a class="text-[#128C8A]" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a> — {{ $activity->end_date->format('d/m/Y') }} — {{ $activity->currentRate() }} %</div>@empty<p class="text-gray-500 mt-2">{{ __('repes.dashboard.no_deadline') }}</p>@endforelse</div>
</div></div>
</x-app-layout>
