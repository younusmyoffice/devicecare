<?php

namespace App\Http\Middleware;

use App\Services\StaffFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStaffFactor
{
    public function __construct(private StaffFactor $factor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $request->routeIs('factor.*', 'logout', '*.auth.logout')) {
            return $next($request);
        }
        abort_unless($user->is_active, 403);
        // Resolve the current factor state for each request, including long-lived workers.
        $enrolled = $this->factor->enrolled($user);
        if (! $enrolled && ! $this->factor->due($user)) {
            return $next($request);
        }
        if ($request->is('api/*')) {
            $token = $user->currentAccessToken();
            abort_unless($enrolled && $token && in_array('factor-verified', $token->abilities ?? [], true), 403);
        } elseif (! $enrolled || ! hash_equals($this->factor->marker($user), (string) $request->session()->get('factor_verified'))) {
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->guest(route('factor.show'));
        }

        return $next($request);
    }
}
