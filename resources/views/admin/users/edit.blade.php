<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Modifier {{ $user->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                @csrf @method('PATCH')
                <x-validation-errors />

                <div>
                    <x-label for="name" value="Nom complet" />
                    <x-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <x-label for="role_id" value="Rôle principal" />
                        <select id="role_id" name="role_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="locale" value="Langue" />
                        <select id="locale" name="locale" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="fr" @selected(old('locale', $user->locale) === 'fr')>{{ __('repes.ui.french') }}</option>
                            <option value="en" @selected(old('locale', $user->locale) === 'en')>{{ __('repes.ui.english') }}</option>
                        </select>
                    </div>
                    <label class="flex items-end gap-2 pb-2">
                        <input type="checkbox" name="active" value="1" class="rounded" @checked(old('active', $user->active))>
                        <span>{{ __('repes.ui.active_account') }}</span>
                    </label>
                </div>

                <fieldset>
                    <legend class="font-medium text-gray-800 mb-2">{{ __('repes.ui.extra_permissions') }}</legend>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($permissions as $module => $modulePermissions)
                            <div class="border rounded-md p-3">
                                <h3 class="font-semibold text-sm mb-2">{{ $module }}</h3>
                                @foreach ($modulePermissions as $permission)
                                    <label class="flex gap-2 text-sm py-1">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="rounded" @checked($user->extraPermissions->contains($permission->id))>
                                        <span>{{ $permission->label }} <span class="text-gray-400">({{ $permission->code }})</span></span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2 text-sm text-gray-700">{{ __('repes.ui.cancel') }}</a>
                    <x-button>{{ __('repes.ui.save') }}</x-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
