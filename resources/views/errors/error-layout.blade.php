<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — REPES DIGITAL</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #0B2D4A 0%, #0e3a5e 55%, #128C8A 130%);
            color: #1e293b;
        }
        .card {
            width: 100%;
            max-width: 30rem;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, .35);
            padding: 2.75rem 2.25rem 2.25rem;
            text-align: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: 2rem;
        }
        .brand-mark {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 12px;
            background: #0B2D4A;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #F2C300;
            font-weight: 800;
            font-size: 1.1rem;
        }
        .brand-name { font-weight: 800; color: #0B2D4A; letter-spacing: .04em; font-size: .95rem; }
        .code {
            font-size: 4.5rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(90deg, #0B2D4A, #128C8A);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        h1 { font-size: 1.3rem; color: #0B2D4A; margin: 1rem 0 .6rem; }
        p { color: #64748b; font-size: .92rem; line-height: 1.6; }
        .actions { margin-top: 2rem; display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; }
        .btn {
            display: inline-block;
            padding: .7rem 1.4rem;
            border-radius: 12px;
            font-size: .88rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11, 45, 74, .25); }
        .btn-primary { background: #0B2D4A; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #0B2D4A; }
        .flag { margin-top: 2rem; height: .3rem; border-radius: 99px; background: linear-gradient(90deg, #00853F 33%, #F2C300 33%, #F2C300 66%, #E31B23 66%); }
        @media (max-width: 480px) {
            .card { padding: 2rem 1.4rem 1.6rem; }
            .code { font-size: 3.5rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .btn { transition: none; }
            .btn:hover { transform: none; }
        }
    </style>
</head>
<body>
    <main class="card" role="alert">
        <div class="brand" aria-hidden="true">
            <span class="brand-mark">R</span>
            <span class="brand-name">REPES DIGITAL</span>
        </div>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @auth
                <a class="btn btn-primary" href="{{ url('/dashboard') }}">{{ __('repes.errors.back_to_space') }}</a>
            @else
                <a class="btn btn-primary" href="{{ url('/') }}">{{ __('repes.errors.back_home') }}</a>
            @endauth
            <a class="btn btn-ghost" href="{{ url('/') }}">{{ __('repes.errors.portal') }}</a>
        </div>
        <div class="flag" aria-hidden="true"></div>
    </main>
</body>
</html>
