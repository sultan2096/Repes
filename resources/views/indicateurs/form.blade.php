<x-app-layout>
<x-slot name="header">{{ $indicateur->exists ? __('repes.ui.edit') : __('repes.ui.create') }} — {{ __('repes.ui.indicator') }}</x-slot>

<div class="mx-auto max-w-3xl space-y-6">
    <form method="post" action="{{ $indicateur->exists ? route('indicateurs.update', $indicateur) : route('indicateurs.store') }}" class="r-card space-y-5">
        @csrf
        @if($indicateur->exists) @method('PUT') @endif

        <div class="r-field">
            <label for="resultat_id" class="r-label">{{ __('repes.ui.result') }}</label>
            <select id="resultat_id" name="resultat_id" class="r-input" required>
                @foreach($resultats as $r)<option value="{{ $r->id }}" @selected(old('resultat_id', $indicateur->resultat_id) == $r->id)>{{ $r->code }} — {{ $r->label }}</option>@endforeach
            </select>
            @error('resultat_id')<p class="r-error">{{ $message }}</p>@enderror
        </div>

        <div class="r-field">
            <label for="label" class="r-label">{{ __('repes.ui.indicator') }}</label>
            <input id="label" name="label" class="r-input" value="{{ old('label', $indicateur->label) }}" required maxlength="255">
            @error('label')<p class="r-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="r-field">
                <label for="unit" class="r-label">{{ __('repes.ui.unit') }}</label>
                <input id="unit" name="unit" class="r-input" value="{{ old('unit', $indicateur->unit) }}" maxlength="50">
                @error('unit')<p class="r-error">{{ $message }}</p>@enderror
            </div>
            <div class="r-field">
                <label for="frequency" class="r-label">{{ __('repes.ui.frequency') }}</label>
                <select id="frequency" name="frequency" class="r-input">
                    <option value="">—</option>
                    @foreach(['mensuelle', 'trimestrielle', 'semestrielle', 'annuelle'] as $f)
                    <option value="{{ $f }}" @selected(old('frequency', $indicateur->frequency) === $f)>{{ __('repes.ui.freq_'.$f) }}</option>
                    @endforeach
                </select>
                @error('frequency')<p class="r-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div class="r-field">
                <label for="baseline" class="r-label">{{ __('repes.ui.baseline') }}</label>
                <input id="baseline" type="number" step="0.01" min="0" name="baseline" class="r-input" value="{{ old('baseline', $indicateur->baseline) }}">
                @error('baseline')<p class="r-error">{{ $message }}</p>@enderror
            </div>
            <div class="r-field">
                <label for="target" class="r-label">{{ __('repes.ui.target') }}</label>
                <input id="target" type="number" step="0.01" min="0" name="target" class="r-input" value="{{ old('target', $indicateur->target) }}" required>
                @error('target')<p class="r-error">{{ $message }}</p>@enderror
            </div>
            <div class="r-field">
                <label for="actual" class="r-label">{{ __('repes.ui.actual') }}</label>
                <input id="actual" type="number" step="0.01" min="0" name="actual" class="r-input" value="{{ old('actual', $indicateur->actual) }}">
                @error('actual')<p class="r-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 pt-2">
            <a href="{{ route('indicateurs.index') }}" class="r-btn-ghost">{{ __('repes.ui.cancel') }}</a>
            <button class="r-btn-primary">{{ __('repes.ui.save') }}</button>
        </div>
    </form>

    @if($indicateur->exists)
    <form method="post" action="{{ route('indicateurs.destroy', $indicateur) }}" class="r-card flex items-center justify-between gap-4" data-confirm="{{ __('repes.ui.confirm_delete') }}">
        @csrf @method('DELETE')
        <p class="text-sm text-slate-500">{{ __('repes.ui.delete_indicator_help') }}</p>
        <button class="r-btn-danger">{{ __('repes.ui.delete') }}</button>
    </form>
    @endif
</div>
</x-app-layout>
