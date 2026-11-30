<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.ui.activities') }}</h2></x-slot>
<div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
<a class="inline-block px-4 py-2 bg-[#0B2D4A] text-white rounded" href="{{ route('activites.create') }}">{{ __('repes.ui.new_activity') }}</a>
<div class="bg-white rounded shadow overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-gray-100"><th class="p-2 text-left">{{ __('repes.ui.title') }}</th><th>{{ __('repes.ui.programme_year') }}</th><th>{{ __('repes.ui.owner') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.rate') }}</th></tr></thead><tbody>@foreach($activities as $activity)<tr class="border-t"><td class="p-2"><a class="text-[#128C8A]" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a></td><td>{{ $activity->ptba->programme->title }} / {{ $activity->ptba->year }}</td><td>{{ $activity->owner?->name }}</td><td>{{ $activity->end_date->format('d/m/Y') }}</td><td>{{ $activity->status }}</td><td>{{ $activity->currentRate() }} %</td></tr>@endforeach</tbody></table></div>{{ $activities->links() }}
</div></x-app-layout>
