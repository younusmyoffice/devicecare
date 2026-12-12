<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    /**
     * Abort with 404 unless at least one of the given features is enabled.
     */
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        foreach ($features as $feature) {
            if (feature_enabled($feature)) {
                return $next($request);
            }
        }

        abort(404);
    }
}
