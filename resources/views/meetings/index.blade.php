<x-app-layout>
<x-slot name="header">{{ __('repes.ui.meetings') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    @if(auth()->user()->hasPermission('meetings.manage'))
    <div class="flex justify-end">
        <a href="{{ route('meetings.create') }}" class="r-btn-primary">{{ __('repes.ui.new_meeting') }}</a>
    </div>
    @endif

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($meetings as $meeting)
        <a class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 transition hover:bg-slate-50" href="{{ route('meetings.show',$meeting) }}">
            <div class="min-w-0">
                <p class="min-w-0 font-semibold text-[#0B2D4A]">{{ $meeting->title }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $meeting->starts_at->format('d/m/Y H:i') }} — {{ $meeting->location }}</p>
            </div>
            <div class="flex items-center gap-2">
                <x-status-badge :status="$meeting->status" />
                @if($meeting->minutes)<x-status-badge :status="$meeting->minutes->status" />@endif
            </div>
        </a>
        @empty
        <div class="r-empty m-6">{{ __('repes.ui.no_data') }}</div>
        @endforelse
    </div>
    {{ $meetings->links() }}
</div>
</x-app-layout>
