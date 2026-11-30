<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('repes.ui.invite_user') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.users.store') }}" class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                @csrf
                <x-validation-errors />

                <div>
                    <x-label for="email" value="Email" />
                    <x-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                </div>

                <div>
                    <x-label for="role_id" value="Rôle principal" />
                    <select id="role_id" name="role_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2 text-sm text-gray-700">{{ __('repes.ui.cancel') }}</a>
                    <x-button>{{ __('repes.ui.send_invitation') }}</x-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
