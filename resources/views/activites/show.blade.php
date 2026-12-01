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
            <form method="post" action="{{ route('avancements.store',$activity) }}" enctype="multipart/form-data" class="mt-4 grid gap-4">
                @csrf
                <div class="r-field">
                    <label for="rate" class="r-label">{{ __('repes.ui.rate_ph') }}</label>
                    <input id="rate" type="number" step="0.01" min="0" max="100" name="rate" class="r-input" placeholder="0 – 100">
                </div>
                <div class="r-field">
                    <label for="comment" class="r-label">{{ __('repes.ui.comment_ph') }}</label>
                    <textarea id="comment" name="comment" rows="3" class="r-input"></textarea>
                </div>
                <div class="r-field">
                    <label for="attachments" class="r-label">{{ __('repes.ui.attachments_ph') }}</label>
                    <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="r-input !py-2 text-xs">
                    <p class="mt-1 text-xs text-slate-400">{{ __('repes.ui.attachments_help') }}</p>
                </div>
                @error('rate')<div class="text-sm font-semibold text-[#E31B23]">{{ $message }}</div>@enderror
                @error('attachments.*')<div class="text-sm font-semibold text-[#E31B23]">{{ $message }}</div>@enderror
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
                    @if($progress->attachments->isNotEmpty())
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach($progress->attachments as $att)
                        <li><a class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-[#0B2D4A] transition hover:bg-[#128C8A]/10" href="{{ route('avancements.attachments.download', [$progress, $att]) }}">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            {{ $att->original_name }}
                        </a></li>
                        @endforeach
                    </ul>
                    @endif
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
