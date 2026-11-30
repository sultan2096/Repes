<x-app-layout>
<x-slot name="header">PTBA {{ $ptba->year }} — {{ $ptba->programme->title }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <div class="flex flex-wrap items-center gap-4">
            <span class="text-sm text-slate-500">{{ __('repes.ui.status_colon') }}</span>
            <x-status-badge :status="$ptba->status" />
            @if(!$ptba->isValidated() && auth()->user()->hasPermission('ptba.validate'))
            <form method="post" action="{{ route('ptba.validate',$ptba) }}">
                @csrf @method('patch')
                <button class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.ui.validate_lock') }}</button>
            </form>
            @endif
        </div>

        <form method="post" action="{{ route('ptba.change-requests.store',$ptba) }}" class="mt-5 flex flex-wrap gap-3">
            @csrf
            <input name="reason" class="r-input flex-1" placeholder="{{ __('repes.ui.change_reason_ph') }}" aria-label="{{ __('repes.ui.change_reason_ph') }}">
            <button class="r-btn-ghost">{{ __('repes.ui.request_change') }}</button>
        </form>

        @foreach($ptba->changeRequests as $change)
        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 px-4 py-3 text-sm">
            <x-status-badge :status="$change->status" />
            <span class="flex-1 text-slate-600">{{ $change->reason }}</span>
            @if($change->status==='pending' && auth()->user()->hasPermission('ptba.validate'))
            <form method="post" action="{{ route('ptba.change-requests.review',$change) }}" class="flex gap-2">
                @csrf @method('patch')
                <button name="decision" value="approved" class="r-btn-accent !px-3 !py-1.5 text-xs">{{ __('repes.ui.approve') }}</button>
                <button name="decision" value="rejected" class="r-btn-danger !px-3 !py-1.5 text-xs">{{ __('repes.ui.reject') }}</button>
            </form>
            @endif
        </div>
        @endforeach
    </div>

    <div class="r-card !p-0 overflow-x-auto">
        <table class="r-table">
            <thead><tr>
                <th>{{ __('repes.ui.activity') }}</th><th>{{ __('repes.ui.result') }}</th><th>{{ __('repes.ui.owner') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.rate') }}</th>
            </tr></thead>
            <tbody>
            @foreach($ptba->activites as $activity)
                <tr>
                    <td><a class="r-link" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a></td>
                    <td><span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $activity->resultat?->code }}</span></td>
                    <td>{{ $activity->owner?->name }}</td>
                    <td>{{ $activity->end_date->format('d/m/Y') }}</td>
                    <td><x-status-badge :status="$activity->status" /></td>
                    <td class="font-bold text-[#0B2D4A]">{{ $activity->currentRate() }} %</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div>
        <a class="r-btn-primary" href="{{ route('activites.create',['ptba_id'=>$ptba->id]) }}">{{ __('repes.ui.new_activity') }}</a>
    </div>

    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.period_execution') }}</h3>
        <table class="r-table mt-4">
            <thead><tr><th>{{ __('repes.ui.period') }}</th><th>{{ __('repes.ui.planned') }}</th><th>{{ __('repes.ui.actual') }}</th><th>{{ __('repes.ui.gap') }}</th></tr></thead>
            <tbody>
            @foreach($periods as $period)
                <tr>
                    <td class="font-semibold text-slate-700">{{ $period['label'] }}</td>
                    <td>{{ $period['planned'] !== null ? $period['planned'].' %' : '—' }}</td>
                    <td>{{ $period['realized'] !== null ? $period['realized'].' %' : '—' }}</td>
                    <td class="font-bold {{ ($period['realized'] ?? 0) < ($period['planned'] ?? 0) ? 'text-[#E31B23]' : 'text-emerald-700' }}">{{ $period['planned'] !== null && $period['realized'] !== null ? round($period['realized'] - $period['planned'], 2).' %' : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
</x-app-layout>
