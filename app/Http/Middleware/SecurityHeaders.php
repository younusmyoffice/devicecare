<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(self)');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Filament, Livewire and Alpine rely on inline scripts and styles; the policy keeps
        // network access constrained while avoiding the 500s a strict nonce policy would cause.
        // Cashfree's JS SDK loads from sdk.cashfree.com and talks to its sandbox/production hosts.
        $cashfree = 'https://sdk.cashfree.com https://sandbox.cashfree.com https://api.cashfree.com';

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://checkout.razorpay.com https://cdn.jsdelivr.net {$cashfree}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            "connect-src 'self' https://api.razorpay.com https://lumberjack.razorpay.com {$cashfree}",
            "frame-src 'self' https://api.razorpay.com https://checkout.razorpay.com {$cashfree}",
            "form-action 'self' https://api.razorpay.com {$cashfree}",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));

        return $response;
    }
}
