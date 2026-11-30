<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">PTBA {{ $ptba->year }} — {{ $ptba->programme->title }}</h2></x-slot>
<div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
<div class="bg-white p-4 rounded shadow">{{ __('repes.ui.status_colon') }} <strong>{{ $ptba->status }}</strong>
@if(!$ptba->isValidated() && auth()->user()->hasPermission('ptba.validate'))
<form class="inline" method="post" action="{{ route('ptba.validate',$ptba) }}">@csrf @method('patch')<button class="ml-4 px-3 py-1 bg-[#128C8A] text-white rounded">{{ __('repes.ui.validate_lock') }}</button></form>
@endif
<form method="post" action="{{ route('ptba.change-requests.store',$ptba) }}" class="mt-4 flex gap-2">@csrf<input name="reason" class="border rounded p-2 flex-1" placeholder="Motif de la demande de changement"><button class="px-3 py-1 border rounded">{{ __('repes.ui.request_change') }}</button></form>
@foreach($ptba->changeRequests as $change)<div class="mt-3 border rounded p-2 text-sm">{{ $change->status }} — {{ $change->reason }}
@if($change->status==='pending' && auth()->user()->hasPermission('ptba.validate'))<form method="post" action="{{ route('ptba.change-requests.review',$change) }}" class="inline ml-2">@csrf @method('patch')<button name="decision" value="approved">{{ __('repes.ui.approve') }}</button><button name="decision" value="rejected">{{ __('repes.ui.reject') }}</button></form>@endif</div>@endforeach
</div>
<div class="bg-white rounded shadow overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-gray-100"><th class="p-2 text-left">{{ __('repes.ui.activity') }}</th><th>{{ __('repes.ui.result') }}</th><th>{{ __('repes.ui.owner') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.rate') }}</th></tr></thead><tbody>@foreach($ptba->activites as $activity)<tr class="border-t"><td class="p-2"><a class="text-[#128C8A]" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a></td><td>{{ $activity->resultat?->code }}</td><td>{{ $activity->owner?->name }}</td><td>{{ $activity->end_date->format('d/m/Y') }}</td><td>{{ $activity->status }}</td><td>{{ $activity->currentRate() }} %</td></tr>@endforeach</tbody></table></div>
<a class="inline-block px-4 py-2 bg-[#0B2D4A] text-white rounded" href="{{ route('activites.create',['ptba_id'=>$ptba->id]) }}">{{ __('repes.ui.new_activity') }}</a>
<div class="bg-white p-4 rounded shadow"><h3 class="font-semibold">{{ __('repes.ui.period_execution') }}</h3>
<table class="w-full text-sm"><thead><tr class="text-left"><th>{{ __('repes.ui.period') }}</th><th>{{ __('repes.ui.planned') }}</th><th>{{ __('repes.ui.actual') }}</th><th>{{ __('repes.ui.gap') }}</th></tr></thead><tbody>
@foreach($periods as $period)<tr class="border-t"><td class="py-1">{{ $period['label'] }}</td><td>{{ $period['planned'] !== null ? $period['planned'].' %' : '—' }}</td><td>{{ $period['realized'] !== null ? $period['realized'].' %' : '—' }}</td><td class="{{ ($period['realized'] ?? 0) < ($period['planned'] ?? 0) ? 'text-red-600' : 'text-green-700' }}">{{ $period['planned'] !== null && $period['realized'] !== null ? round($period['realized'] - $period['planned'], 2).' %' : '—' }}</td></tr>@endforeach
</tbody></table></div>
</div></x-app-layout>
