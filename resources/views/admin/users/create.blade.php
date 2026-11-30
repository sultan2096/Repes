<x-app-layout>
<x-slot name="header">{{ __('repes.ui.invite_user') }}</x-slot>

<div class="mx-auto max-w-2xl">
    <form method="POST" action="{{ route('admin.users.store') }}" class="r-card grid gap-5">
        @csrf
        <x-validation-errors />

        <div class="r-field">
            <label for="email" class="r-label">Email</label>
            <input id="email" name="email" type="email" class="r-input" value="{{ old('email') }}" required>
        </div>

        <div class="r-field">
            <label for="role_id" class="r-label">{{ __('repes.ui.role') }}</label>
            <select id="role_id" name="role_id" class="r-input" required>
                @foreach($roles as $role)
                <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('admin.users.index') }}" class="r-btn-ghost">{{ __('repes.ui.cancel') }}</a>
            <button class="r-btn-primary">{{ __('repes.ui.send_invitation') }}</button>
        </div>
    </form>
</div>
</x-app-layout>
