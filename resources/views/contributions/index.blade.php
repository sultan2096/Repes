<x-app-layout>
<x-slot name="header">{{ __('repes.contributions.title') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <form class="flex flex-wrap items-center gap-3">
            <select name="status" class="r-input" aria-label="{{ __('repes.contributions.filter_status') }}">
                <option value="">{{ __('repes.contributions.all_statuses') }}</option>
                @foreach(\App\Models\Contribution::statuses() as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('repes.contributions.status.'.$status) }}</option>
                @endforeach
            </select>
            <button class="r-btn-ghost">{{ __('repes.ui.filter') }}</button>
        </form>
        @if(auth()->user()->hasPermission('contributions.submit'))
            <a href="{{ route('contributions.create') }}" class="r-btn-primary">{{ __('repes.contributions.new') }}</a>
        @endif
    </div>

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($contributions as $contribution)
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4">
            <div class="min-w-0">
                <p class="min-w-0 font-semibold text-[#0B2D4A]">{{ $contribution->title }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                    <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ __('repes.contributions.status.'.$contribution->status) }}</span>
                    @if($contribution->activite)<span>{{ $contribution->activite->title }}</span>@endif
                    <span>{{ $contribution->created_at->format('d/m/Y') }}</span>
                    @if($canReview)<span>{{ $contribution->author?->name }}</span>@endif
                </p>
            </div>
            <a class="r-link" href="{{ route('contributions.show', $contribution) }}">{{ __('repes.ui.details') }}</a>
        </div>
        @empty
        <div class="r-empty m-6">{{ __('repes.contributions.empty') }}</div>
        @endforelse
    </div>
    {{ $contributions->links() }}
</div>
</x-app-layout>
