<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides the whole /api/v1 surface when config('api.enabled') is false.
 *
 * A 404 (rather than 403) keeps a disabled API indistinguishable from a route
 * that does not exist, so no endpoint shape leaks to unauthenticated callers.
 */
class EnsureApiEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('api.enabled'), 404);

        return $next($request);
    }
}
