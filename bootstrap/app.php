<?php

use App\Http\Middleware\AuthorizePermission;
use App\Http\Middleware\FeatureEnabled;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SetLocale::class, SecurityHeaders::class]);
        $middleware->api(append: [SecurityHeaders::class]);
        $middleware->alias([
            'permission' => AuthorizePermission::class,
            'feature' => FeatureEnabled::class,
            '2fa.configured' => RequireTwoFactor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Erreurs métier (DomainException) : retour utilisateur avec message, jamais de 500.
        $exceptions->render(function (\DomainException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['business' => $e->getMessage()]);
        });
    })->create();
