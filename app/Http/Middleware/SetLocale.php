<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', config('app.locale', 'fr'));
        abort_unless(in_array($locale, ['fr', 'en'], true), 404);
        app()->setLocale($locale);
        return $next($request);
    }
}
