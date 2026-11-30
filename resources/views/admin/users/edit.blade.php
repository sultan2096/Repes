<x-app-layout>
<x-slot name="header">{{ __('repes.ui.edit') }} — {{ $user->name }}</x-slot>

<div class="mx-auto max-w-4xl">
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="r-card grid gap-6">
        @csrf @method('PATCH')
        <x-validation-errors />

        <div class="r-field">
            <label for="name" class="r-label">{{ __('repes.ui.name') }}</label>
            <input id="name" name="name" class="r-input" value="{{ old('name', $user->name) }}" required>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            <div class="r-field">
                <label for="role_id" class="r-label">{{ __('repes.ui.role') }}</label>
                <select id="role_id" name="role_id" class="r-input" required>
                    @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="r-field">
                <label for="locale" class="r-label">{{ __('repes.ui.language') }}</label>
                <select id="locale" name="locale" class="r-input">
                    <option value="fr" @selected(old('locale', $user->locale) === 'fr')>{{ __('repes.ui.french') }}</option>
                    <option value="en" @selected(old('locale', $user->locale) === 'en')>{{ __('repes.ui.english') }}</option>
                </select>
            </div>
            <label class="flex items-end gap-2 pb-2 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="active" value="1" class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]" @checked(old('active', $user->active))>
                {{ __('repes.ui.active_account') }}
            </label>
        </div>

        <fieldset>
            <legend class="font-display text-sm font-bold text-[#0B2D4A]">{{ __('repes.ui.extra_permissions') }}</legend>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach($permissions as $module => $modulePermissions)
                <div class="rounded-2xl border border-slate-200 p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $module }}</h3>
                    @foreach($modulePermissions as $permission)
                    <label class="flex items-center gap-2 py-1.5 text-sm text-slate-600">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]" @checked($user->extraPermissions->contains($permission->id))>
                        <span>{{ $permission->label }} <span class="text-slate-400">({{ $permission->code }})</span></span>
                    </label>
                    @endforeach
                </div>
                @endforeach
            </div>
        </fieldset>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('admin.users.index') }}" class="r-btn-ghost">{{ __('repes.ui.cancel') }}</a>
            <button class="r-btn-primary">{{ __('repes.ui.save') }}</button>
        </div>
    </form>
</div>
</x-app-layout>
