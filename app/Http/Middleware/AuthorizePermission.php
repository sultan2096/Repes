<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        // « a|b » = l'utilisateur doit posséder au moins l'une des permissions.
        $alternatives = explode('|', $permission);
        $granted = false;
        foreach ($alternatives as $alternative) {
            if ($request->user()?->hasPermission($alternative)) {
                $granted = true;
                break;
            }
        }
        abort_unless($granted, 403);

        return $next($request);
    }
}
