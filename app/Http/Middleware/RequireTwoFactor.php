<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactor
{
    private const ALLOWED_PATHS = [
        'logout',
        'user/profile',
        'user/two-factor-authentication',
        'user/confirmed-two-factor-authentication',
        'user/two-factor-recovery-codes',
        'user/two-factor-qr-code',
        'user/two-factor-secret-key',
        'user/confirm-password',
        'user/confirmed-password-status',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->requiresTwoFactor() && ! $user->hasConfirmedTwoFactor() && ! $this->allowed($request)) {
            if ($request->expectsJson()) {
                abort(403, 'La double authentification doit être configurée avant d’utiliser la plateforme.');
            }

            return redirect()->route('profile.show')
                ->with('error', 'Configurez la double authentification pour continuer.');
        }

        return $next($request);
    }

    private function allowed(Request $request): bool
    {
        foreach (self::ALLOWED_PATHS as $path) {
            if ($request->is($path)) {
                return true;
            }
        }

        return false;
    }
}
