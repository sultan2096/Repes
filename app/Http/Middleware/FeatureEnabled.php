<?php

namespace App\Http\Middleware;

use App\Support\Repes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(Repes::enabled($feature), 404);

        return $next($request);
    }
}
