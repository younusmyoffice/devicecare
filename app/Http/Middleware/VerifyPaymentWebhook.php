<?php

namespace App\Http\Middleware;

use App\Services\Payments\PaymentManager;
use App\Services\Payouts\PayoutManager;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class VerifyPaymentWebhook
{
    public function __construct(private PaymentManager $payments, private PayoutManager $payouts) {}

    public function handle(Request $request, Closure $next, string $provider): Response
    {
        // Block unavailable drivers before parsing or looking up any payment.
        $disabled = response()->json(['ok' => false], 403);
        try {
            if ($provider === 'payouts') {
                $provider = $this->payouts->driverName();
                if (! in_array($provider, ['cashfree', 'razorpayx', 'fake'], true)) {
                    return $disabled;
                }
                $driver = $this->payouts->driver();
                if ($driver->name() !== $provider) {
                    return $disabled;
                }
            } else {
                if ($this->payments->isFakeMode() ? ! PaymentManager::simulationAllowed() : ! $this->payments->enabled($provider)) {
                    return $disabled;
                }
                $driver = $this->payments->gateway($provider);
            }
        } catch (RuntimeException) {
            // Missing provider credentials must never fall back to simulation.
            return $disabled;
        }

        if ($driver->isFake() && ! PaymentManager::simulationAllowed()) {
            return $disabled;
        }

        $header = in_array($provider, ['razorpay', 'razorpayx'], true) ? 'X-Razorpay-Signature' : 'X-Webhook-Signature';
        if (! $driver->verifyWebhook($request->getContent(), (string) $request->header($header), $request->header('X-Webhook-Timestamp'))) {
            return response()->json(['ok' => false], 400);
        }

        return $next($request);
    }
}
