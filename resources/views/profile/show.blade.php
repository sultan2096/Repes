<x-app-layout>
<x-slot name="header">{{ __('repes.profile.title') }}</x-slot>

@php $user = auth()->user(); @endphp

<div class="mx-auto max-w-3xl space-y-6">

    @if (session('status'))
    <div class="rounded-2xl bg-[#00853F]/10 px-5 py-3 text-sm font-semibold text-[#00853F] ring-1 ring-[#00853F]/20" role="status">
        {{ __('repes.profile.status_' . session('status')) !== 'repes.profile.status_' . session('status') ? __('repes.profile.status_' . session('status')) : session('status') }}
    </div>
    @endif

    {{-- ============ INFORMATIONS DU PROFIL ============ --}}
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100" aria-labelledby="titre-infos">
        <h2 id="titre-infos" class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.profile.info_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('repes.profile.info_intro') }}</p>
        <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                @error('name', 'updateProfileInformation') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                @error('email', 'updateProfileInformation') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-full bg-[#0B2D4A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">{{ __('repes.ui.save') }}</button>
            </div>
        </form>
    </section>

    {{-- ============ MOT DE PASSE ============ --}}
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100" aria-labelledby="titre-mdp">
        <h2 id="titre-mdp" class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.profile.password_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('repes.profile.password_intro') }}</p>
        <form method="POST" action="{{ route('user-password.update') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.current_password') }}</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                @error('current_password', 'updatePassword') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.new_password') }}</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                    @error('password', 'updatePassword') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.password_confirmation') }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-full bg-[#0B2D4A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">{{ __('repes.ui.save') }}</button>
            </div>
        </form>
    </section>

    {{-- ============ DOUBLE AUTHENTIFICATION ============ --}}
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100" aria-labelledby="titre-2fa" id="repes-2fa"
        data-enabled="{{ $user->two_factor_secret ? '1' : '0' }}"
        data-confirmed="{{ $user->two_factor_confirmed_at ? '1' : '0' }}"
        data-requires-2fa="{{ $user->role && $user->role->requires_2fa ? '1' : '0' }}"
        data-msg-password-required="{{ __('repes.profile.js_password_required') }}"
        data-msg-password-incorrect="{{ __('repes.profile.js_password_incorrect') }}"
        data-msg-enable-error="{{ __('repes.profile.js_enable_error') }}"
        data-msg-code-incorrect="{{ __('repes.profile.js_code_incorrect') }}"
        data-msg-enabled="{{ __('repes.profile.js_enabled') }}"
        data-msg-disabled="{{ __('repes.profile.js_disabled') }}"
        data-msg-disable-error="{{ __('repes.profile.js_disable_error') }}">
        <h2 id="titre-2fa" class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.profile.2fa_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('repes.profile.2fa_intro') }}</p>

        <div class="mt-4" id="twofa-status">
            @if($user->two_factor_secret && $user->two_factor_confirmed_at)
                <p class="inline-flex items-center gap-2 rounded-full bg-[#00853F]/10 px-4 py-1.5 text-sm font-semibold text-[#00853F]">
                    <span class="h-2 w-2 rounded-full bg-[#00853F]"></span>{{ __('repes.profile.2fa_active') }}
                </p>
            @elseif($user->two_factor_secret)
                <p class="inline-flex items-center gap-2 rounded-full bg-[#F2C300]/15 px-4 py-1.5 text-sm font-semibold text-[#C79A00]">
                    <span class="h-2 w-2 rounded-full bg-[#F2C300]"></span>{{ __('repes.profile.2fa_pending') }}
                </p>
            @else
                <p class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-4 py-1.5 text-sm font-semibold text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-slate-400"></span>{{ __('repes.profile.2fa_inactive') }}
                </p>
            @endif
            @if($user->role && $user->role->requires_2fa)
                <p class="mt-2 rounded-xl bg-[#128C8A]/5 px-4 py-2.5 text-xs text-slate-600">{{ __('repes.profile.2fa_required_role') }}</p>
            @endif
        </div>

        {{-- Zone d'activation / gestion pilotée en JS --}}
        <div class="mt-5 space-y-4">
            {{-- Étape mot de passe --}}
            <div id="twofa-step-password" class="hidden rounded-2xl border border-slate-200 p-4">
                <label for="twofa-password" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('repes.profile.confirm_with_password') }}</label>
                <div class="flex flex-wrap items-center gap-3">
                    <input id="twofa-password" type="password" autocomplete="current-password"
                        class="w-64 rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                    <button type="button" id="twofa-confirm-password" class="rounded-full bg-[#0B2D4A] px-5 py-2 text-sm font-semibold text-white transition hover:shadow">{{ __('repes.ui.confirm') }}</button>
                    <button type="button" id="twofa-cancel" class="rounded-full px-4 py-2 text-sm font-semibold text-slate-500 transition hover:bg-slate-100">{{ __('repes.ui.cancel') }}</button>
                </div>
                <p id="twofa-password-error" class="mt-2 hidden text-xs font-semibold text-red-600"></p>
            </div>

            {{-- Étape QR code + confirmation --}}
            <div id="twofa-step-qr" class="hidden space-y-4 rounded-2xl border border-slate-200 p-4">
                <p class="text-sm text-slate-600">{{ __('repes.profile.2fa_scan') }}</p>
                <div id="twofa-qr" class="flex justify-center rounded-xl bg-white p-3 [&_svg]:h-44 [&_svg]:w-44"></div>
                <p class="text-center text-xs text-slate-500">{{ __('repes.profile.2fa_manual') }} <code id="twofa-secret" class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-[#0B2D4A]"></code></p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <input id="twofa-code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="000000"
                        class="w-32 rounded-xl border-slate-200 text-center font-mono text-lg tracking-widest shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                    <button type="button" id="twofa-confirm-code" class="rounded-full bg-[#00853F] px-5 py-2 text-sm font-semibold text-white transition hover:shadow">{{ __('repes.profile.2fa_activate') }}</button>
                </div>
                <p id="twofa-code-error" class="hidden text-center text-xs font-semibold text-red-600"></p>
            </div>

            {{-- Codes de récupération --}}
            <div id="twofa-recovery" class="hidden rounded-2xl border border-slate-200 p-4">
                <p class="text-sm font-semibold text-slate-700">{{ __('repes.profile.2fa_recovery_title') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('repes.profile.2fa_recovery_intro') }}</p>
                <div id="twofa-codes" class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-slate-700"></div>
                <button type="button" id="twofa-regenerate" class="mt-3 rounded-full border border-slate-200 px-4 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">{{ __('repes.profile.2fa_regenerate') }}</button>
            </div>

            {{-- Actions principales --}}
            <div class="flex flex-wrap gap-3">
                <button type="button" id="twofa-enable" class="{{ $user->two_factor_confirmed_at ? 'hidden' : '' }} rounded-full bg-[#128C8A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">{{ $user->two_factor_secret ? __('repes.profile.2fa_resume') : __('repes.profile.2fa_enable') }}</button>
                @if($user->two_factor_secret)
                <button type="button" id="twofa-show-codes" class="rounded-full border border-[#128C8A]/30 px-5 py-2 text-sm font-semibold text-[#128C8A] transition hover:bg-[#128C8A]/5">{{ __('repes.profile.2fa_show_codes') }}</button>
                <button type="button" id="twofa-disable" class="rounded-full border border-red-200 px-5 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50">{{ __('repes.profile.2fa_disable') }}</button>
                @endif
            </div>
            <p id="twofa-feedback" class="hidden rounded-xl px-4 py-2.5 text-sm font-semibold"></p>
        </div>
    </section>

    {{-- ============ SESSIONS ============ --}}
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100" aria-labelledby="titre-sessions">
        <h2 id="titre-sessions" class="font-display text-lg font-bold text-[#0B2D4A]">{{ __('repes.profile.sessions_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('repes.profile.sessions_intro') }}</p>
        <form method="POST" action="{{ route('profile.sessions.destroy') }}" class="mt-5" data-confirm="{{ __('repes.profile.sessions_confirm') }}">
            @csrf
            @method('DELETE')
            <div class="flex flex-wrap items-center gap-3">
                <input name="password" type="password" required autocomplete="current-password" placeholder="{{ __('repes.profile.your_password') }}"
                    class="w-64 rounded-xl border-slate-200 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]">
                <button type="submit" class="rounded-full bg-[#0B2D4A] px-5 py-2.5 text-sm font-semibold text-white transition hover:shadow">{{ __('repes.profile.sessions_button') }}</button>
            </div>
            @error('password') <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
        </form>
    </section>

    {{-- ============ SUPPRESSION DU COMPTE ============ --}}
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-red-100" aria-labelledby="titre-danger">
        <h2 id="titre-danger" class="font-display text-lg font-bold text-red-700">{{ __('repes.profile.delete_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('repes.profile.delete_intro') }}</p>
        <form method="POST" action="{{ route('profile.account.destroy') }}" class="mt-5" data-confirm="{{ __('repes.profile.delete_confirm') }}">
            @csrf
            @method('DELETE')
            <div class="flex flex-wrap items-center gap-3">
                <input name="password" type="password" required autocomplete="current-password" placeholder="{{ __('repes.profile.your_password') }}"
                    class="w-64 rounded-xl border-slate-200 text-sm shadow-sm focus:border-red-300 focus:ring-red-300">
                <button type="submit" class="rounded-full bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">{{ __('repes.profile.delete_button') }}</button>
            </div>
            @error('password') <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
        </form>
    </section>
</div>

</x-app-layout>
