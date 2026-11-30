<x-app-layout>
<x-slot name="header">{{ $meeting->title }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <div class="flex flex-wrap items-center gap-3">
            <x-status-badge :status="$meeting->status" />
            <span class="text-sm text-slate-500">{{ $meeting->starts_at->format('d/m/Y H:i') }} — {{ $meeting->location }}</span>
        </div>
        <p class="mt-4 text-slate-600">{{ $meeting->agenda }}</p>
        <h3 class="mt-6 font-display text-sm font-bold text-[#0B2D4A]">{{ __('repes.ui.participants') }}</h3>
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach($meeting->participants as $participant)
            <li class="r-badge bg-slate-100 text-slate-600">{{ $participant->user?->name ?? $participant->partner?->name ?? $participant->email }}</li>
            @endforeach
        </ul>
    </div>

    <div class="r-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.minutes') }}</h3>
            @if($meeting->minutes)
                <x-status-badge :status="$meeting->minutes->status" />
            @endif
        </div>
        @if($meeting->minutes)
        <div class="mt-4 whitespace-pre-line rounded-2xl bg-slate-50 p-5 text-sm text-slate-700">{{ $meeting->minutes->content }}</div>
        @if($meeting->minutes->status !== 'approved' && auth()->user()->hasPermission('meetings.manage'))
        <form method="post" action="{{ route('minutes.approve',$meeting->minutes) }}" class="mt-4">
            @csrf @method('patch')
            <button class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.ui.approve_lock') }}</button>
        </form>
        @endif
        @endif
        @if(auth()->user()->hasPermission('meetings.manage') && (!$meeting->minutes || $meeting->minutes->status !== 'approved'))
        <form method="post" action="{{ route('meetings.minutes.save',$meeting) }}" class="mt-4 grid gap-3">
            @csrf
            <textarea name="content" rows="8" class="r-input" placeholder="{{ __('repes.ui.minutes') }}" aria-label="{{ __('repes.ui.minutes') }}">{{ old('content',$meeting->minutes?->content) }}</textarea>
            <div><button class="r-btn-primary">{{ __('repes.ui.save') }}</button></div>
        </form>
        @endif
    </div>

    <div class="r-card !p-0 overflow-x-auto">
        <div class="px-6 pt-5">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.decisions_actions') }}</h3>
        </div>
        <table class="r-table mt-4">
            <thead><tr><th>{{ __('repes.ui.action') }}</th><th>{{ __('repes.ui.owner') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($meeting->actions as $action)
                <tr>
                    <td class="font-semibold text-slate-700">{{ $action->title }}</td>
                    <td>{{ $action->owner?->name ?? '—' }}</td>
                    <td class="{{ $action->isOverdue() ? 'font-bold text-[#E31B23]' : '' }}">{{ $action->due_date->format('d/m/Y') }}</td>
                    <td>
                        @if($action->status === 'done')
                            <span class="r-badge bg-emerald-100 text-emerald-700">{{ __('repes.ui.close_action') }}</span>
                        @elseif($action->isOverdue())
                            <x-status-badge status="late" />
                        @else
                            <x-status-badge status="in_progress" />
                        @endif
                    </td>
                    <td>
                        @if($action->status !== 'done' && (auth()->user()->hasPermission('meetings.manage') || auth()->id() === $action->owner_id))
                        <form method="post" action="{{ route('meeting-actions.complete',$action) }}">
                            @csrf @method('patch')
                            <button class="r-link text-xs">{{ __('repes.ui.close_action') }}</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if(auth()->user()->hasPermission('meetings.manage'))
        <form method="post" action="{{ route('meetings.actions.store',$meeting) }}" class="flex flex-wrap items-end gap-3 px-6 pb-6 pt-4">
            @csrf
            <input name="title" placeholder="{{ __('repes.ui.action') }}" class="r-input flex-1" required aria-label="{{ __('repes.ui.action') }}">
            <select name="owner_id" class="r-input w-44" aria-label="{{ __('repes.ui.owner') }}">
                <option value="">—</option>
                @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
            <input type="date" name="due_date" class="r-input w-40" required aria-label="{{ __('repes.ui.deadline') }}">
            <button class="r-btn-primary">{{ __('repes.ui.add') }}</button>
        </form>
        @endif
    </div>
</div>
</x-app-layout>
