<x-app-layout>
<x-slot name="header">{{ __('repes.contributions.new') }}</x-slot>

<div class="max-w-3xl">
    <form method="post" action="{{ route('contributions.store') }}" enctype="multipart/form-data" class="r-card space-y-5">
        @csrf
        <div>
            <label for="title" class="r-label">{{ __('repes.contributions.field_title') }}</label>
            <input id="title" name="title" value="{{ old('title') }}" required maxlength="255" class="r-input w-full">
            @error('title')<p class="r-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="activite_id" class="r-label">{{ __('repes.contributions.field_activity') }}</label>
            <select id="activite_id" name="activite_id" class="r-input w-full">
                <option value="">{{ __('repes.contributions.no_activity') }}</option>
                @foreach($activites as $activite)
                    <option value="{{ $activite->id }}" @selected((string) old('activite_id') === (string) $activite->id)>{{ $activite->title }}</option>
                @endforeach
            </select>
            @error('activite_id')<p class="r-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="content" class="r-label">{{ __('repes.contributions.field_content') }}</label>
            <textarea id="content" name="content" rows="8" required maxlength="20000" class="r-input w-full">{{ old('content') }}</textarea>
            @error('content')<p class="r-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="attachment" class="r-label">{{ __('repes.contributions.field_attachment') }}</label>
            <input id="attachment" type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" class="r-input w-full">
            <p class="mt-1 text-xs text-slate-400">{{ __('repes.contributions.attachment_help') }}</p>
            @error('attachment')<p class="r-error">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center gap-3">
            <button class="r-btn-primary">{{ __('repes.contributions.submit') }}</button>
            <a href="{{ route('contributions.index') }}" class="r-link">{{ __('repes.ui.cancel') }}</a>
        </div>
    </form>
</div>
</x-app-layout>
