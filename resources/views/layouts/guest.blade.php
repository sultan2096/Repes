<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/repes/logos/favicon-32.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/repes/logos/favicon-180.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/repes/logos/favicon-192.png') }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Styles -->
        
    </head>
    <body>
        <div class="font-sans text-gray-900 antialiased">
            {{ $slot }}
        </div>

        
    </body>
</html>
