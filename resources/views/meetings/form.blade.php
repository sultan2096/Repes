<x-app-layout>
<x-slot name="header">{{ __('repes.ui.new_meeting') }}</x-slot>

<div class="mx-auto max-w-3xl">
    @if($errors->any())<div class="r-error mb-6" role="alert">{{ $errors->first() }}</div>@endif

    <form method="post" action="{{ route('meetings.store') }}" class="r-card grid gap-5">
        @csrf
        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="title" class="r-label">{{ __('repes.ui.title') }}</label>
                <input id="title" name="title" class="r-input" required>
            </div>
            <div class="r-field">
                <label for="type" class="r-label">{{ __('repes.ui.type') }}</label>
                <input id="type" name="type" value="comite" class="r-input">
            </div>
        </div>
        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="starts_at" class="r-label">{{ __('repes.ui.date_time') }}</label>
                <input id="starts_at" type="datetime-local" name="starts_at" class="r-input">
            </div>
            <div class="r-field">
                <label for="location" class="r-label">{{ __('repes.ui.location') }}</label>
                <input id="location" name="location" class="r-input">
            </div>
        </div>
        <div class="r-field">
            <label for="agenda" class="r-label">{{ __('repes.ui.agenda') }}</label>
            <textarea id="agenda" name="agenda" rows="4" class="r-input"></textarea>
        </div>
        <div class="r-field">
            <label for="participants" class="r-label">{{ __('repes.ui.participants') }}</label>
            <select id="participants" multiple name="participants[]" class="r-input" size="6">
                @foreach($users as $user)<option value="user:{{ $user->id }}">{{ $user->name }}</option>@endforeach
                @foreach($partners as $partner)<option value="partner:{{ $partner->id }}">{{ $partner->name }} ({{ __('repes.nav.partners') }})</option>@endforeach
            </select>
        </div>
        <div class="flex justify-end pt-2">
            <button class="r-btn-primary">{{ __('repes.ui.create') }}</button>
        </div>
    </form>
</div>
</x-app-layout>
