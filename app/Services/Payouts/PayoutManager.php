<?php

namespace App\Services\Payouts;

use App\Contracts\PayoutGateway;
use RuntimeException;

class PayoutManager
{
    /** @var array<string, PayoutGateway> */
    protected array $resolved = [];

    public function driverName(): string
    {
        return (string) config('payments.payouts.driver', 'manual');
    }

    public function driver(?string $name = null): PayoutGateway
    {
        $name ??= $this->driverName();

        if ($this->shouldFake($name)) {
            return $this->resolved['fake'] ??= new FakePayoutGateway;
        }

        return $this->resolved[$name] ??= match ($name) {
            'cashfree' => new CashfreePayoutGateway,
            'razorpayx' => new RazorpayXPayoutGateway,
            'manual', 'log' => new ManualPayoutGateway,
            'fake' => new FakePayoutGateway,
            default => throw new RuntimeException("Unsupported payout driver [{$name}]."),
        };
    }

    /**
     * Local/testing runs without provider keys fall back to the fake driver so
     * demos and CI never block on real money movement.
     */
    protected function shouldFake(string $name): bool
    {
        if (! app()->environment('local', 'testing')) {
            return false;
        }

        return match ($name) {
            'cashfree' => ! config('payments.payouts.cashfree.client_id') || ! config('payments.payouts.cashfree.client_secret'),
            'razorpayx' => ! config('payments.payouts.razorpayx.key') || ! config('payments.payouts.razorpayx.secret'),
            default => false,
        };
    }
}
