<?php

namespace App\Services\Payouts;

use App\Contracts\PayoutGateway;
use Illuminate\Support\Str;

class FakePayoutGateway implements PayoutGateway
{
    /** Simulate transient gateway failures in tests. */
    public static bool $failNext = false;

    public function name(): string
    {
        return 'fake';
    }

    public function isFake(): bool
    {
        return true;
    }

    public function createBeneficiary(array $beneficiary): array
    {
        return ['id' => 'ben_fake_'.Str::lower(Str::random(10))];
    }

    public function initiatePayout(array $payout): array
    {
        if (static::$failNext) {
            static::$failNext = false;

            return ['id' => 'pout_fake_failed_'.Str::lower(Str::random(6)), 'status' => 'failed', 'raw' => ['reason' => 'Simulated bank failure']];
        }

        return ['id' => 'pout_fake_'.Str::lower(Str::random(10)), 'status' => 'paid', 'raw' => ['simulated' => true]];
    }

    public function fetchStatus(string $gatewayPayoutId): array
    {
        return ['id' => $gatewayPayoutId, 'status' => 'paid'];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        return hash_equals(hash_hmac('sha256', $body, 'fake-payout-secret'), $signature);
    }
}
