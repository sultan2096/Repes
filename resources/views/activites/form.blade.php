<x-app-layout>
<x-slot name="header">{{ $activity->exists ? __('repes.ui.edit') . ' — ' . $activity->title : __('repes.ui.new_activity') }}</x-slot>

<div class="mx-auto max-w-3xl">
    @if($errors->any())<div class="r-error mb-6" role="alert">{{ $errors->first() }}</div>@endif

    <form method="post" action="{{ $activity->exists ? route('activites.update',$activity) : route('activites.store') }}" class="r-card grid gap-5">
        @csrf @if($activity->exists)@method('put')@endif

        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="ptba_id" class="r-label">{{ __('repes.ui.ptba') }}</label>
                <select id="ptba_id" name="ptba_id" class="r-input">
                    @foreach($ptbas as $ptba)<option value="{{ $ptba->id }}" @selected(old('ptba_id',$activity->ptba_id ?? request('ptba_id'))==$ptba->id)>{{ $ptba->programme->title }} — {{ $ptba->year }}</option>@endforeach
                </select>
            </div>
            <div class="r-field">
                <label for="resultat_id" class="r-label">{{ __('repes.ui.result') }}</label>
                <select id="resultat_id" name="resultat_id" class="r-input">
                    @foreach($resultats as $resultat)<option value="{{ $resultat->id }}" @selected(old('resultat_id',$activity->resultat_id)==$resultat->id)>{{ $resultat->code }} — {{ $resultat->label }}</option>@endforeach
                </select>
            </div>
        </div>

        <div class="r-field">
            <label for="title" class="r-label">{{ __('repes.ui.title') }}</label>
            <input id="title" name="title" value="{{ old('title',$activity->title) }}" class="r-input">
        </div>

        <div class="r-field">
            <label for="description" class="r-label">{{ __('repes.ui.description') }}</label>
            <textarea id="description" name="description" rows="4" class="r-input">{{ old('description',$activity->description) }}</textarea>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="start_date" class="r-label">{{ __('repes.ui.start') }}</label>
                <input id="start_date" type="date" name="start_date" value="{{ old('start_date',$activity->start_date?->format('Y-m-d')) }}" class="r-input">
            </div>
            <div class="r-field">
                <label for="end_date" class="r-label">{{ __('repes.ui.end') }}</label>
                <input id="end_date" type="date" name="end_date" value="{{ old('end_date',$activity->end_date?->format('Y-m-d')) }}" class="r-input">
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="budget" class="r-label">{{ __('repes.ui.budget') }}</label>
                <input id="budget" type="number" step="0.01" name="budget" value="{{ old('budget',$activity->budget ?? 0) }}" class="r-input">
            </div>
            <div class="r-field">
                <label for="owner_id" class="r-label">{{ __('repes.ui.owner') }}</label>
                <select id="owner_id" name="owner_id" class="r-input">
                    @foreach($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id',$activity->owner_id)==$owner->id)>{{ $owner->name }}</option>@endforeach
                </select>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <button class="r-btn-primary">{{ __('repes.ui.save') }}</button>
        </div>
    </form>
</div>
</x-app-layout>
