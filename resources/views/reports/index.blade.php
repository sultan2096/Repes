<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.ui.reports') }}</h2></x-slot>
<div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
@if(auth()->user()->hasPermission('reports.generate') && $programmes->isNotEmpty())
<form method="post" action="{{ route('reports.generate',$programmes->first()) }}" class="bg-white p-4 rounded shadow flex gap-2 flex-wrap items-end">@csrf<select name="type" class="border rounded p-2"><option value="semester">{{ __('repes.ui.semiannual') }}</option><option value="annual">{{ __('repes.ui.annual') }}</option></select><input type="date" name="period_start" class="border rounded p-2" required><input type="date" name="period_end" class="border rounded p-2" required><button class="px-4 py-2 bg-[#0B2D4A] text-white rounded">GÃ©nÃ©rer</button></form>
@endif
<div class="bg-white rounded shadow divide-y">@foreach($reports as $report)<div class="p-4 flex justify-between"><div><strong>{{ $report->title }}</strong><br><span class="text-sm text-gray-500">{{ $report->period_start->format('d/m/Y') }} â€” {{ $report->period_end->format('d/m/Y') }}</span></div><div><a class="text-[#128C8A]" href="{{ route('reports.download',[$report,'pdf']) }}">{{ __('repes.ui.pdf') }}</a> Â· <a class="text-[#128C8A]" href="{{ route('reports.download',[$report,'excel']) }}">{{ __('repes.ui.excel') }}</a> · <a class="text-[#128C8A]" href="{{ route('reports.download',[$report,'word']) }}">{{ __('repes.ui.word') }}</a></div></div>@endforeach</div>{{ $reports->links() }}
</div></x-app-layout>
