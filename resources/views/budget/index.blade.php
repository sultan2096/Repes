<x-app-layout>
<x-slot name="header">{{ __('repes.ui.budget') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="r-error" role="alert">{{ $errors->first() }}</div>@endif

    @if($canManage)
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.expense_add') }}</h3>
        <form method="post" action="{{ route('budget.expenses.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="r-field min-w-52 flex-1">
                <label for="activite_id" class="r-label">{{ __('repes.ui.activity') }}</label>
                <select id="activite_id" name="activite_id" class="r-input">
                    @foreach($activities as $a)<option value="{{ $a->id }}">{{ $a->title }}</option>@endforeach
                </select>
            </div>
            <div class="r-field flex-1">
                <label for="label" class="r-label">{{ __('repes.ui.title') }}</label>
                <input id="label" name="label" class="r-input" required maxlength="255">
            </div>
            <div class="r-field w-36">
                <label for="amount" class="r-label">{{ __('repes.ui.amount') }}</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01" class="r-input" required>
            </div>
            <div class="r-field w-40">
                <label for="spent_at" class="r-label">{{ __('repes.ui.date') }}</label>
                <input id="spent_at" name="spent_at" type="date" class="r-input" required>
            </div>
            <div class="r-field w-52">
                <label for="receipt" class="r-label">{{ __('repes.ui.receipt') }}</label>
                <input id="receipt" name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="r-input !py-2 text-xs">
            </div>
            <button class="r-btn-primary">{{ __('repes.ui.save') }}</button>
        </form>
        <p class="mt-3 text-xs text-slate-400">{{ __('repes.ui.expense_pending_help') }}</p>
    </div>
    @endif

    <div class="r-card !p-0 overflow-x-auto">
        <h3 class="px-6 pt-5 font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.budget_by_activity') }}</h3>
        <table class="r-table mt-3">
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

    <div class="r-card !p-0 overflow-x-auto">
        <div class="flex items-center justify-between px-6 pt-5">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.expenses_list') }}</h3>
            @if($pendingCount > 0)
            <span class="rounded-full bg-[#F2C300]/15 px-3 py-1 text-xs font-bold text-[#B45309]">{{ __('repes.ui.expenses_pending', ['count' => $pendingCount]) }}</span>
            @endif
        </div>
        <table class="r-table mt-3">
            <thead><tr>
                <th>{{ __('repes.ui.date') }}</th><th>{{ __('repes.ui.activity') }}</th><th>{{ __('repes.ui.title') }}</th>
                <th class="text-right">{{ __('repes.ui.amount') }}</th><th>{{ __('repes.ui.status') }}</th>
                <th>{{ __('repes.ui.receipt') }}</th><th>{{ __('repes.ui.created_by') }}</th><th></th>
            </tr></thead>
            <tbody>
            @forelse($expenses as $e)
                <tr class="{{ $e->status === 'cancelled' ? 'opacity-50' : '' }}">
                    <td class="whitespace-nowrap">{{ $e->spent_at->format('d/m/Y') }}</td>
                    <td class="max-w-56 truncate">{{ $e->activite?->title ?? '—' }}</td>
                    <td>
                        <span class="font-semibold text-slate-700">{{ $e->label }}</span>
                        @if($e->cancel_reason)<span class="block text-xs text-[#B3261E]">{{ $e->cancel_reason }}</span>@endif
                    </td>
                    <td class="text-right font-bold tabular-nums">{{ number_format((float) $e->amount, 0, ',', ' ') }}</td>
                    <td>
                        @php
                            $styles = ['recorded' => 'bg-[#F2C300]/15 text-[#B45309]', 'validated' => 'bg-[#00853F]/10 text-[#00853F]', 'cancelled' => 'bg-[#B3261E]/10 text-[#B3261E]'];
                            $labels = ['recorded' => __('repes.ui.expense_status_recorded'), 'validated' => __('repes.ui.expense_status_validated'), 'cancelled' => __('repes.ui.expense_status_cancelled')];
                        @endphp
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $styles[$e->status] ?? '' }}">{{ $labels[$e->status] ?? $e->status }}</span>
                        @if($e->validated_at)<span class="block text-[10px] text-slate-400">{{ $e->validator?->name }}</span>@endif
                    </td>
                    <td>
                        @if($e->hasReceipt())
                        <a class="r-link text-xs" href="{{ route('budget.expenses.receipt', $e) }}">{{ __('repes.ui.download') }}</a>
                        @else<span class="text-xs text-slate-300">—</span>@endif
                    </td>
                    <td class="text-xs text-slate-500">{{ $e->creator?->name ?? '—' }}</td>
                    <td class="text-right">
                        @if($canManage && $e->status === 'recorded')
                        <div class="flex items-center justify-end gap-2">
                            <form method="post" action="{{ route('budget.expenses.validate', $e) }}">
                                @csrf @method('PATCH')
                                <button class="r-btn-primary !px-3 !py-1 text-xs">{{ __('repes.ui.validate') }}</button>
                            </form>
                            <form method="post" action="{{ route('budget.expenses.cancel', $e) }}" class="flex items-center gap-1">
                                @csrf @method('PATCH')
                                <input type="text" name="cancel_reason" placeholder="{{ __('repes.ui.cancel_reason') }}" required minlength="3" class="r-input !w-40 !px-2 !py-1 text-xs">
                                <button class="r-btn-danger !px-3 !py-1 text-xs">{{ __('repes.ui.cancel') }}</button>
                            </form>
                        </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-400">{{ __('repes.ui.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</x-app-layout>
