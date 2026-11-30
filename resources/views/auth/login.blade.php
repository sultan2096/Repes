<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Connexion') }} — REPES DIGITAL</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B2D4A] font-sans text-slate-800 antialiased">
<div class="flex h-1.5 w-full" aria-hidden="true">
    <div class="w-1/3 bg-[#00853F]"></div>
    <div class="w-1/3 bg-[#FDEF42]"></div>
    <div class="w-1/3 bg-[#E31B23]"></div>
</div>

<main class="flex min-h-[calc(100vh-6px)] items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <a href="{{ route('portal.index') }}" class="inline-block focus-visible:ring-2 focus-visible:ring-[#F2C300] rounded-2xl">
                <img src="{{ asset('assets/repes/logos/repes-logo.jpg') }}" alt="REPES" class="mx-auto h-20 w-20 rounded-2xl bg-white object-contain p-2 shadow-lg">
            </a>
            <h1 class="mt-4 font-display text-2xl font-bold text-white">REPES DIGITAL</h1>
            <p class="mt-1 text-sm text-white/60">{{ __('repes.portal.secure_area') }}</p>
        </div>

        <div class="rounded-[22px] bg-white p-8 shadow-2xl">
            <x-validation-errors class="mb-4" />

            @session('status')
                <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700" role="status">{{ $value }}</div>
            @endsession

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="text-sm font-semibold text-[#0B2D4A]">{{ __('Email') }}</label>
                    <input id="email" class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>
                <div>
                    <label for="password" class="text-sm font-semibold text-[#0B2D4A]">{{ __('Mot de passe') }}</label>
                    <input id="password" class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]" type="password" name="password" required autocomplete="current-password">
                </div>
                <div class="flex items-center justify-between">
                    <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
                        <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-[#128C8A] shadow-sm focus:ring-[#128C8A]">
                        {{ __('Se souvenir de moi') }}
                    </label>
                    @if (Route::has('password.request'))
                        <a class="text-sm font-semibold text-[#128C8A] hover:underline" href="{{ route('password.request') }}">{{ __('Mot de passe oublié ?') }}</a>
                    @endif
                </div>
                <button type="submit" class="w-full rounded-full bg-[#F2C300] px-7 py-3 font-semibold text-[#0B2D4A] shadow transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-[#0B2D4A]">
                    {{ __('Connexion') }}
                </button>
            </form>
        </div>

        <p class="mt-6 text-center">
            <a href="{{ route('portal.index') }}" class="text-sm text-white/60 transition hover:text-white">← {{ __('repes.portal.home') }}</a>
        </p>
    </div>
</main>
</body>
</html>
