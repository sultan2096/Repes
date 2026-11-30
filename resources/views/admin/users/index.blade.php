<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('repes.ui.users_invitations') }}</h2>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center px-4 py-2 bg-teal-700 rounded-md text-white text-sm">{{ __('repes.ui.invite_user') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if (session('status'))
                <div class="rounded-md bg-teal-50 p-4 text-sm text-teal-800">{{ session('status') }}</div>
            @endif

            <section class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium mb-4">{{ __('repes.ui.accounts') }}</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2 pe-4">{{ __('repes.ui.name') }}</th><th class="py-2 pe-4">{{ __('repes.ui.email') }}</th><th class="py-2 pe-4">{{ __('repes.ui.role') }}</th><th class="py-2 pe-4">{{ __('repes.ui.two_factor') }}</th><th class="py-2 pe-4">{{ __('repes.ui.status') }}</th><th class="py-2">{{ __('repes.ui.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $user)
                                <tr>
                                    <td class="py-2 pe-4">{{ $user->name }}</td>
                                    <td class="py-2 pe-4">{{ $user->email }}</td>
                                    <td class="py-2 pe-4">{{ $user->role?->label ?? '—' }}</td>
                                    <td class="py-2 pe-4">{{ $user->hasConfirmedTwoFactor() ? 'Activée' : 'Non configurée' }}</td>
                                    <td class="py-2 pe-4">{{ $user->active ? 'Actif' : 'Désactivé' }}</td>
                                    <td class="py-2 flex gap-3">
                                        <a class="text-teal-700 underline" href="{{ route('admin.users.edit', $user) }}">{{ __('repes.ui.edit') }}</a>
                                        @if ($user->hasConfirmedTwoFactor())
                                            <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" onsubmit="return confirm('Réinitialiser la 2FA ?')">
                                                @csrf @method('PATCH')
                                                <button class="text-amber-700 underline">{{ __('repes.ui.reset_2fa') }}</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Désactiver ce compte ?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 underline">{{ __('repes.ui.deactivate') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $users->links() }}
            </section>

            <section class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium mb-4">{{ __('repes.ui.pending_invitations') }}</h3>
                <ul class="space-y-2 text-sm">
                    @forelse ($invitations as $invitation)
                        <li>{{ $invitation->email }} — {{ $invitation->role->label }} — expire le {{ $invitation->expires_at->format('d/m/Y H:i') }}</li>
                    @empty
                        <li class="text-gray-500">{{ __('repes.ui.no_pending_invitations') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
