<x-app-layout>
<x-slot name="header">{{ $contribution->title }}</x-slot>

<div class="max-w-4xl space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card space-y-4">
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ __('repes.contributions.status.'.$contribution->status) }}</span>
            @if($contribution->activite)
                <span class="text-slate-500">{{ __('repes.contributions.field_activity') }} : {{ $contribution->activite->title }}</span>
            @endif
            <span class="text-slate-400">{{ $contribution->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <p class="text-sm text-slate-500">{{ __('repes.contributions.by_author', ['name' => $contribution->author?->name]) }}</p>
        <div class="prose-sm max-w-none whitespace-pre-line text-slate-700">{{ $contribution->content }}</div>
        @if($contribution->attachment_path)
            <a href="{{ route('contributions.attachment', $contribution) }}" class="r-link">
                {{ __('repes.contributions.download_attachment') }} — {{ $contribution->attachment_original_name }}
            </a>
        @endif
    </div>

    @if($contribution->reviewer)
    <div class="r-card space-y-2">
        <h2 class="font-semibold text-[#0B2D4A]">{{ __('repes.contributions.review_block') }}</h2>
        <p class="text-sm text-slate-500">
            {{ __('repes.contributions.reviewed_by', ['name' => $contribution->reviewer->name]) }}
            — {{ $contribution->reviewed_at?->format('d/m/Y H:i') }}
        </p>
        @if($contribution->review_notes)
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $contribution->review_notes }}</p>
        @endif
    </div>
    @endif

    @if($canReview && in_array($contribution->status, [\App\Models\Contribution::STATUS_SUBMITTED, \App\Models\Contribution::STATUS_UNDER_REVIEW]))
    <div class="r-card">
        <h2 class="mb-4 font-semibold text-[#0B2D4A]">{{ __('repes.contributions.review_action') }}</h2>
        <form method="post" action="{{ route('contributions.review', $contribution) }}" class="space-y-4">
            @csrf
            <div>
                <label for="status" class="r-label">{{ __('repes.contributions.review_decision') }}</label>
                <select id="status" name="status" required class="r-input w-full max-w-xs">
                    <option value="under_review">{{ __('repes.contributions.status.under_review') }}</option>
                    <option value="integrated">{{ __('repes.contributions.status.integrated') }}</option>
                    <option value="rejected">{{ __('repes.contributions.status.rejected') }}</option>
                </select>
            </div>
            <div>
                <label for="review_notes" class="r-label">{{ __('repes.contributions.review_notes') }}</label>
                <textarea id="review_notes" name="review_notes" rows="3" maxlength="5000" class="r-input w-full">{{ old('review_notes') }}</textarea>
                <p class="mt-1 text-xs text-slate-400">{{ __('repes.contributions.reject_reason_hint') }}</p>
                @error('review_notes')<p class="r-error">{{ $message }}</p>@enderror
            </div>
            <button class="r-btn-primary">{{ __('repes.contributions.review_submit') }}</button>
        </form>
    </div>
    @endif

    <a href="{{ route('contributions.index') }}" class="r-link">&larr; {{ __('repes.contributions.back_to_list') }}</a>
</div>
</x-app-layout>
