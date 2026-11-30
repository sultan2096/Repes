<x-app-layout>
<x-slot name="header">{{ __('repes.ui.deposit_document') }}</x-slot>

<div class="mx-auto max-w-3xl">
    @if($errors->any())<div class="r-error mb-6" role="alert">{{ $errors->first() }}</div>@endif

    <form method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="r-card grid gap-5">
        @csrf
        <div class="r-field">
            <label for="title" class="r-label">{{ __('repes.ui.title') }}</label>
            <input id="title" name="title" class="r-input" required>
        </div>
        <div class="grid gap-5 md:grid-cols-2">
            <div class="r-field">
                <label for="category" class="r-label">{{ __('repes.ui.category') }}</label>
                <input id="category" name="category" class="r-input">
            </div>
            <div class="r-field">
                <label for="visibility" class="r-label">{{ __('repes.ui.visibility') }}</label>
                <select id="visibility" name="visibility" class="r-input">
                    <option value="internal">{{ __('repes.ui.internal') }}</option>
                    <option value="parliamentary">{{ __('repes.ui.parliamentary') }}</option>
                    <option value="public">{{ __('repes.ui.public_f') }}</option>
                </select>
            </div>
        </div>
        <div class="r-field">
            <label for="file" class="r-label">{{ __('repes.ui.file') }}</label>
            <input id="file" type="file" name="file" class="r-input file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" required>
        </div>
        <div class="flex justify-end pt-2">
            <button class="r-btn-primary">{{ __('repes.ui.deposit') }}</button>
        </div>
    </form>
</div>
</x-app-layout>
