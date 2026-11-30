<x-app-layout>
<x-slot name="header">{{ __('repes.ui.ptba') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <form method="post" action="{{ route('ptba.store') }}" class="flex flex-wrap items-end gap-4">
            @csrf
            <div class="r-field min-w-56 flex-1">
                <label for="programme_id" class="r-label">{{ __('repes.ui.programme') }}</label>
                <select id="programme_id" name="programme_id" class="r-input">
                    @foreach($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->title }}</option>@endforeach
                </select>
            </div>
            <div class="r-field w-32">
                <label for="year" class="r-label">{{ __('repes.ui.year') }}</label>
                <input id="year" type="number" name="year" value="{{ date('Y') }}" class="r-input">
            </div>
            <button class="r-btn-primary">{{ __('repes.ui.create') }}</button>
        </form>
    </div>

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($ptbas as $ptba)
        <a class="flex items-center justify-between gap-4 px-6 py-4 transition hover:bg-slate-50" href="{{ route('ptba.show',$ptba) }}">
            <span class="font-semibold text-[#0B2D4A]">{{ $ptba->programme->title }} — {{ $ptba->year }}</span>
            <x-status-badge :status="$ptba->status" />
        </a>
        @empty
        <div class="r-empty m-6">{{ __('repes.ui.no_data') }}</div>
        @endforelse
    </div>
    {{ $ptbas->links() }}
</div>
</x-app-layout>
