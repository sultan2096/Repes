<x-app-layout>
<x-slot name="header">{{ __('repes.ui.ai_assistance') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="rounded-2xl border border-[#F2C300]/50 bg-[#F2C300]/10 px-5 py-4 text-sm font-semibold text-[#6b5300]" role="note">
        {{ __('repes.ui.ai_disclaimer') }}
    </div>

    <form method="post" action="{{ route('ai.store') }}" class="r-card grid gap-5">
        @csrf
        <div class="r-field max-w-sm">
            <label for="feature" class="r-label">{{ __('repes.ui.type') }}</label>
            <select id="feature" name="feature" class="r-input">
                <option value="summary">{{ __('repes.ui.automatic_summary') }}</option>
                <option value="assistant">{{ __('repes.ui.question_documents') }}</option>
                <option value="report">{{ __('repes.ui.report_help') }}</option>
                <option value="translation">{{ __('repes.ui.assisted_translation') }}</option>
            </select>
        </div>
        <div class="r-field">
            <label for="prompt" class="r-label">{{ __('repes.ui.your_request') }}</label>
            <textarea id="prompt" name="prompt" class="r-input" rows="4"></textarea>
        </div>
        <div><button class="r-btn-primary">{{ __('repes.ui.generate_proposal') }}</button></div>
    </form>

    <div class="space-y-4">
        @foreach($requests as $request)
        <div class="r-card">
            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-400">
                <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $request->feature }}</span>
                <x-status-badge :status="$request->status" />
                <span>{{ __('repes.ui.sources') }} : {{ count($request->sources ?? []) }}</span>
            </div>
            <div class="mt-3 whitespace-pre-line rounded-2xl bg-slate-50 p-5 text-sm text-slate-700">{{ $request->output_text }}</div>
            @if($request->status==='proposed' && auth()->user()->hasPermission('ai.validate'))
            <div class="mt-4 flex gap-3">
                <form method="post" action="{{ route('ai.validate',$request) }}">
                    @csrf @method('patch')
                    <button class="r-btn-accent !px-4 !py-2 text-xs">{{ __('repes.ui.validate') }}</button>
                </form>
                <form method="post" action="{{ route('ai.reject',$request) }}">
                    @csrf @method('patch')
                    <button class="r-btn-danger !px-4 !py-2 text-xs">{{ __('repes.ui.reject') }}</button>
                </form>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    {{ $requests->links() }}
</div>
</x-app-layout>
