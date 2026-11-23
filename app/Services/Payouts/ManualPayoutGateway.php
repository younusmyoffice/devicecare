<?php

namespace App\Services\Payouts;

use App\Contracts\PayoutGateway;
use Illuminate\Support\Str;

/**
 * Records payouts handed out as cash or via a bank app. Nothing is sent to a
 * provider, but the same audit trail and receipt are produced.
 */
class ManualPayoutGateway implements PayoutGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function isFake(): bool
    {
        return false;
    }

    public function createBeneficiary(array $beneficiary): array
    {
        return ['id' => 'manual_'.Str::lower(Str::random(8))];
    }

    public function initiatePayout(array $payout): array
    {
        return ['id' => 'manual_'.Str::lower(Str::random(10)), 'status' => 'manual'];
    }

    public function fetchStatus(string $gatewayPayoutId): array
    {
        return ['id' => $gatewayPayoutId, 'status' => 'manual'];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        return false;
    }
}
