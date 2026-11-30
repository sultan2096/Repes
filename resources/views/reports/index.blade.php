<x-app-layout>
<x-slot name="header">{{ __('repes.ui.reports') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    @if(auth()->user()->hasPermission('reports.generate') && $programmes->isNotEmpty())
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.generate') }}</h3>
        <form method="post" action="{{ route('reports.generate',$programmes->first()) }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="r-field w-44">
                <label for="type" class="r-label">{{ __('repes.ui.type') }}</label>
                <select id="type" name="type" class="r-input">
                    <option value="semester">{{ __('repes.ui.semiannual') }}</option>
                    <option value="annual">{{ __('repes.ui.annual') }}</option>
                </select>
            </div>
            <div class="r-field w-44">
                <label for="period_start" class="r-label">{{ __('repes.ui.start') }}</label>
                <input id="period_start" type="date" name="period_start" class="r-input" required>
            </div>
            <div class="r-field w-44">
                <label for="period_end" class="r-label">{{ __('repes.ui.end') }}</label>
                <input id="period_end" type="date" name="period_end" class="r-input" required>
            </div>
            <button class="r-btn-primary">{{ __('repes.ui.generate') }}</button>
        </form>
    </div>
    @endif

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($reports as $report)
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4">
            <div class="min-w-0">
                <p class="truncate font-semibold text-[#0B2D4A]">{{ $report->title }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $report->period_start->format('d/m/Y') }} — {{ $report->period_end->format('d/m/Y') }}</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a class="r-link" href="{{ route('reports.download',[$report,'pdf']) }}">{{ __('repes.ui.pdf') }}</a>
                <a class="r-link" href="{{ route('reports.download',[$report,'excel']) }}">{{ __('repes.ui.excel') }}</a>
                <a class="r-link" href="{{ route('reports.download',[$report,'word']) }}">{{ __('repes.ui.word') }}</a>
            </div>
        </div>
        @empty
        <div class="r-empty m-6">{{ __('repes.ui.no_reports') }}</div>
        @endforelse
    </div>
    {{ $reports->links() }}
</div>
</x-app-layout>
