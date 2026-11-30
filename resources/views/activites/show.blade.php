<x-app-layout>
<x-slot name="header">{{ $activity->title }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-slate-600">{{ $activity->description }}</p>
                <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                    <div><dt class="inline text-slate-400">{{ __('repes.ui.owner') }} : </dt><dd class="inline font-semibold text-slate-700">{{ $activity->owner?->name }}</dd></div>
                    <div><dt class="inline text-slate-400">{{ __('repes.ui.deadline') }} : </dt><dd class="inline font-semibold text-slate-700">{{ $activity->end_date->format('d/m/Y') }}</dd></div>
                    <div><dt class="inline text-slate-400">{{ __('repes.ui.validated_rate') }} </dt><dd class="inline font-display text-lg font-bold text-[#128C8A]">{{ $activity->currentRate() }} %</dd></div>
                </dl>
            </div>
            <div class="flex items-center gap-3">
                <x-status-badge :status="$activity->status" />
                <a class="r-btn-ghost !px-4 !py-2 text-xs" href="{{ route('activites.edit',$activity) }}">{{ __('repes.ui.edit') }}</a>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="r-card">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.submit_progress') }}</h3>
            <form method="post" action="{{ route('avancements.store',$activity) }}" class="mt-4 grid gap-4">
                @csrf
                <div class="r-field">
                    <label for="rate" class="r-label">{{ __('repes.ui.rate_ph') }}</label>
                    <input id="rate" type="number" step="0.01" min="0" max="100" name="rate" class="r-input" placeholder="0 – 100">
                </div>
                <div class="r-field">
                    <label for="comment" class="r-label">{{ __('repes.ui.comment_ph') }}</label>
                    <textarea id="comment" name="comment" rows="3" class="r-input"></textarea>
                </div>
                @error('rate')<div class="text-sm font-semibold text-[#E31B23]">{{ $message }}</div>@enderror
                <div><button class="r-btn-accent">{{ __('repes.ui.submit') }}</button></div>
            </form>
        </div>

        <div class="r-card">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.history') }}</h3>
            <ul class="mt-4 space-y-4">
                @forelse($activity->avancements->sortByDesc('created_at') as $progress)
                <li class="rounded-2xl border border-slate-100 p-4 text-sm">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="font-display text-lg font-bold text-[#0B2D4A]">{{ $progress->rate }} %</span>
                        <x-status-badge :status="$progress->status" />
                        <span class="text-slate-400">{{ $progress->author->name }}</span>
                    </div>
                    @if($progress->comment)<p class="mt-2 text-slate-600">{{ $progress->comment }}</p>@endif
                    @if($progress->rejection_reason)<p class="mt-2 font-semibold text-[#E31B23]">{{ __('repes.ui.reject') }} : {{ $progress->rejection_reason }}</p>@endif
                    @if($progress->status==='pending' && auth()->user()->hasPermission('advancements.validate'))
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <form method="post" action="{{ route('avancements.validate',$progress) }}">
                            @csrf @method('patch')
                            <button class="r-btn-accent !px-3 !py-1.5 text-xs">{{ __('repes.ui.validate') }}</button>
                        </form>
                        <form method="post" action="{{ route('avancements.reject',$progress) }}" class="flex items-center gap-2">
                            @csrf @method('patch')
                            <input name="rejection_reason" placeholder="{{ __('repes.ui.rejection_reason_ph') }}" class="r-input !w-44 !py-1.5 text-xs" aria-label="{{ __('repes.ui.rejection_reason_ph') }}">
                            <button class="r-btn-danger !px-3 !py-1.5 text-xs">{{ __('repes.ui.reject') }}</button>
                        </form>
                    </div>
                    @endif
                </li>
                @empty
                <li class="r-empty">{{ __('repes.ui.no_data') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
</x-app-layout>
