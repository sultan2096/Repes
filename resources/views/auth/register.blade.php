<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors class="mb-4" />

        @if (! $invitation)
            <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                La création de compte est réservée aux personnes invitées. Ce lien d’invitation est absent, invalide, expiré ou déjà utilisé.
            </div>
        @else
            <div class="mb-4 rounded-md bg-teal-50 p-4 text-sm text-teal-800">
                Invitation valable pour <strong>{{ $invitation->email }}</strong> jusqu’au {{ $invitation->expires_at->format('d/m/Y à H:i') }}.
            </div>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <input type="hidden" name="invitation_token" value="{{ old('invitation_token', $token) }}">

                <div>
                    <x-label for="name" value="Nom complet" />
                    <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
                </div>

                <div class="mt-4">
                    <x-label for="email" value="Email" />
                    <x-input id="email" class="block mt-1 w-full bg-gray-50" type="email" name="email" value="{{ old('email', $invitation->email) }}" required autocomplete="username" />
                </div>

                <div class="mt-4">
                    <x-label for="password" value="Mot de passe (12 caractères minimum)" />
                    <x-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
                </div>

                <div class="mt-4">
                    <x-label for="password_confirmation" value="Confirmation du mot de passe" />
                    <x-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                </div>

                <div class="flex items-center justify-end mt-4">
                    <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md" href="{{ route('login') }}">
                        Déjà inscrit ?
                    </a>

                    <x-button class="ms-4">
                        Créer mon compte
                    </x-button>
                </div>
            </form>
        @endif
    </x-authentication-card>
</x-guest-layout>
