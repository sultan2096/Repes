<x-app-layout>
<x-slot name="header">{{ __('repes.ui.activities') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="flex justify-end">
        <a class="r-btn-primary" href="{{ route('activites.create') }}">{{ __('repes.ui.new_activity') }}</a>
    </div>

    <div class="r-card !p-0 overflow-x-auto">
        <table class="r-table">
            <thead><tr>
                <th>{{ __('repes.ui.title') }}</th><th>{{ __('repes.ui.programme_year') }}</th><th>{{ __('repes.ui.owner') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.rate') }}</th>
            </tr></thead>
            <tbody>
            @forelse($activities as $activity)
                <tr>
                    <td><a class="r-link" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a></td>
                    <td class="text-slate-500">{{ $activity->ptba->programme->title }} / {{ $activity->ptba->year }}</td>
                    <td>{{ $activity->owner?->name }}</td>
                    <td>{{ $activity->end_date->format('d/m/Y') }}</td>
                    <td><x-status-badge :status="$activity->status" /></td>
                    <td>
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-20 overflow-hidden rounded-full bg-slate-100" aria-hidden="true"><span class="block h-full rounded-full bg-[#128C8A]" style="width: {{ min(100, $activity->currentRate()) }}%"></span></span>
                            <span class="font-bold text-[#0B2D4A]">{{ $activity->currentRate() }} %</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-400">{{ __('repes.ui.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $activities->links() }}
</div>
</x-app-layout>
