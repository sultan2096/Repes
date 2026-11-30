<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Utilisateurs et invitations</h2>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center px-4 py-2 bg-teal-700 rounded-md text-white text-sm">Inviter un utilisateur</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if (session('status'))
                <div class="rounded-md bg-teal-50 p-4 text-sm text-teal-800">{{ session('status') }}</div>
            @endif

            <section class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium mb-4">Comptes</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2 pe-4">Nom</th><th class="py-2 pe-4">Email</th><th class="py-2 pe-4">Rôle</th><th class="py-2 pe-4">2FA</th><th class="py-2 pe-4">Statut</th><th class="py-2">Actions</th>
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
                                        <a class="text-teal-700 underline" href="{{ route('admin.users.edit', $user) }}">Modifier</a>
                                        @if ($user->hasConfirmedTwoFactor())
                                            <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" onsubmit="return confirm('Réinitialiser la 2FA ?')">
                                                @csrf @method('PATCH')
                                                <button class="text-amber-700 underline">Réinitialiser 2FA</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Désactiver ce compte ?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 underline">Désactiver</button>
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
                <h3 class="text-lg font-medium mb-4">Invitations en attente</h3>
                <ul class="space-y-2 text-sm">
                    @forelse ($invitations as $invitation)
                        <li>{{ $invitation->email }} — {{ $invitation->role->label }} — expire le {{ $invitation->expires_at->format('d/m/Y H:i') }}</li>
                    @empty
                        <li class="text-gray-500">Aucune invitation en attente.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
