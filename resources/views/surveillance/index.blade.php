<x-app-layout>
<x-slot name="header">{{ __('repes.ui.participatory_reports') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <div class="r-field w-48">
                <label for="status" class="r-label">{{ __('repes.ui.status') }}</label>
                <select id="status" name="status" class="r-input">
                    <option value="">—</option>
                    @foreach(['pending','validated','rejected'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach
                </select>
            </div>
            <button class="r-btn-ghost">{{ __('repes.ui.filter') }}</button>
        </form>

        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <div id="surveillance-map" style="height:340px" class="z-0 mt-4 rounded-2xl"></div>
        <script type="application/json" id="surveillance-reports-data">{{ Illuminate\Support\Js::from($mapReports) }}</script>
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script src="{{ asset('js/surveillance-map.js') }}"></script>
        <p class="mt-2 text-xs text-slate-400">{{ __('repes.ui.map_legend') }}</p>
    </div>

    @forelse($reports as $report)
    <div class="r-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="font-display font-bold text-[#0B2D4A]">{{ $report->type }}</span>
            <x-status-badge :status="$report->status" />
        </div>
        <p class="mt-3 text-sm text-slate-600">{{ $report->description }}</p>
        <p class="mt-2 text-xs text-slate-400">GPS : {{ $report->latitude }}, {{ $report->longitude }} — {{ __('repes.ui.anonymized') }} : {{ $report->anonymized ? __('repes.ui.yes') : __('repes.ui.no') }}</p>
        @if($report->photo_path)<a class="r-link mt-2 inline-block text-xs" href="{{ asset('storage/'.$report->photo_path) }}">{{ __('repes.ui.photo') }}</a>@endif
        @if($report->status==='pending')
        <div class="mt-4 flex flex-wrap gap-3">
            <form method="post" action="{{ route('surveillance.validate',$report) }}" class="flex flex-wrap items-center gap-2">
                @csrf @method('patch')
                <input name="validation_comment" class="r-input !w-52 !py-1.5 text-xs" placeholder="{{ __('repes.ui.comment_ph') }}" aria-label="{{ __('repes.ui.comment_ph') }}">
                <button class="r-btn-accent !px-3 !py-1.5 text-xs">{{ __('repes.ui.validate') }}</button>
            </form>
            <form method="post" action="{{ route('surveillance.reject',$report) }}" class="flex flex-wrap items-center gap-2">
                @csrf @method('patch')
                <input name="validation_comment" class="r-input !w-52 !py-1.5 text-xs" placeholder="{{ __('repes.ui.rejection_reason_ph') }}" aria-label="{{ __('repes.ui.rejection_reason_ph') }}">
                <button class="r-btn-danger !px-3 !py-1.5 text-xs">{{ __('repes.ui.reject') }}</button>
            </form>
        </div>
        @endif
    </div>
    @empty
    <div class="r-empty">{{ __('repes.ui.no_data') }}</div>
    @endforelse
    {{ $reports->links() }}
</div>
</x-app-layout>
