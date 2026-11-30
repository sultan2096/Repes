<x-app-layout>
<x-slot name="header">{{ __('repes.ui.budget') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="r-error" role="alert">{{ $errors->first() }}</div>@endif

    @if(auth()->user()->hasPermission('budget.manage'))
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.expense_add') }}</h3>
        <form method="post" action="{{ route('budget.expenses.store') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="r-field min-w-52 flex-1">
                <label for="activite_id" class="r-label">{{ __('repes.ui.activity') }}</label>
                <select id="activite_id" name="activite_id" class="r-input">
                    @foreach($activities as $a)<option value="{{ $a->id }}">{{ $a->title }}</option>@endforeach
                </select>
            </div>
            <div class="r-field flex-1">
                <label for="label" class="r-label">{{ __('repes.ui.title') }}</label>
                <input id="label" name="label" class="r-input">
            </div>
            <div class="r-field w-36">
                <label for="amount" class="r-label">{{ __('repes.ui.amount') }}</label>
                <input id="amount" name="amount" type="number" step="0.01" class="r-input">
            </div>
            <div class="r-field w-40">
                <label for="spent_at" class="r-label">{{ __('repes.ui.date') }}</label>
                <input id="spent_at" name="spent_at" type="date" class="r-input">
            </div>
            <button class="r-btn-primary">{{ __('repes.ui.save') }}</button>
        </form>
    </div>
    @endif

    <div class="r-card !p-0 overflow-x-auto">
        <table class="r-table">
            <thead><tr><th>{{ __('repes.ui.activity') }}</th><th>{{ __('repes.ui.planned') }}</th><th>{{ __('repes.ui.consumed') }}</th><th>{{ __('repes.ui.rate') }}</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr class="{{ ($row['rate'] ?? 0) >= 90 ? '!bg-red-50' : '' }}">
                    <td class="font-semibold text-slate-700">{{ $row['activity']->title }}</td>
                    <td>{{ number_format($row['planned'],0,',',' ') }}</td>
                    <td>{{ number_format($row['consumed'],0,',',' ') }}</td>
                    <td>
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-24 overflow-hidden rounded-full bg-slate-100" aria-hidden="true"><span class="block h-full rounded-full {{ ($row['rate'] ?? 0) >= 90 ? 'bg-[#E31B23]' : 'bg-[#128C8A]' }}" style="width: {{ min(100, $row['rate'] ?? 0) }}%"></span></span>
                            <span class="font-bold {{ ($row['rate'] ?? 0) >= 90 ? 'text-[#E31B23]' : 'text-[#0B2D4A]' }}">{{ $row['rate'] ?? 'N/A' }} %</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-slate-400">{{ __('repes.ui.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</x-app-layout>
