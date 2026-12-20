<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DemoAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (config('salus.demo')) {
            abort_unless(config('database.default') === 'demo', 503);
            abort_unless($request->isMethodSafe() || $request->routeIs('demo', 'logout'), 403);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
