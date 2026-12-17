<?php

namespace App\Services\Payouts;

use App\Contracts\PayoutGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * RazorpayX payouts: create a contact + fund account, then a payout against
 * the configured current account.
 */
class RazorpayXPayoutGateway implements PayoutGateway
{
    protected string $baseUrl;

    protected string $key;

    protected string $secret;

    protected string $accountNumber;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('payments.payouts.razorpayx.base_url'), '/');
        $this->key = (string) config('payments.payouts.razorpayx.key');
        $this->secret = (string) config('payments.payouts.razorpayx.secret');
        $this->accountNumber = (string) config('payments.payouts.razorpayx.account_number');

        if ($this->key === '' || $this->secret === '' || $this->accountNumber === '') {
            throw new RuntimeException('RazorpayX payout keys are not configured.');
        }
    }

    public function name(): string
    {
        return 'razorpayx';
    }

    public function isFake(): bool
    {
        return false;
    }

    public function createBeneficiary(array $beneficiary): array
    {
        $contact = $this->client()->post('/contacts', [
            'name' => $beneficiary['name'],
            'email' => $beneficiary['email'] ?? 'payouts@example.com',
            'contact' => preg_replace('/\D+/', '', (string) ($beneficiary['phone'] ?? '')) ?: '9999999999',
            'type' => 'customer',
            'reference_id' => 'dc_'.Str::lower(Str::random(10)),
        ])->throw()->json();

        $fund = ['contact_id' => $contact['id']];

        if (! empty($beneficiary['vpa'])) {
            $fund['account_type'] = 'vpa';
            $fund['vpa'] = ['address' => $beneficiary['vpa']];
        } else {
            $fund['account_type'] = 'bank_account';
            $fund['bank_account'] = [
                'name' => $beneficiary['name'],
                'ifsc' => $beneficiary['ifsc'] ?? '',
                'account_number' => $beneficiary['account'] ?? '',
            ];
        }

        $response = $this->client()->post('/fund_accounts', $fund)->throw()->json();

        return ['id' => (string) $response['id'], 'raw' => $response];
    }

    public function initiatePayout(array $payout): array
    {
        $response = $this->client()->post('/payouts', [
            'account_number' => $this->accountNumber,
            'fund_account_id' => $payout['beneficiary_id'] ?? '',
            'amount' => $payout['amount'],
            'currency' => 'INR',
            'mode' => ! empty($payout['vpa']) ? 'UPI' : 'NEFT',
            'purpose' => 'payout',
            'queue' => false,
            'reference_id' => $payout['reference'],
            'narration' => 'mydeviceservice payout',
            'notes' => ['code' => $payout['reference']],
        ])->json();

        $status = (string) ($response['status'] ?? 'failed');

        return [
            'id' => (string) ($response['id'] ?? ''),
            'status' => match ($status) {
                'processed' => 'paid',
                'queued', 'pending', 'initiated' => 'processing',
                default => 'failed',
            },
            'raw' => $response,
        ];
    }

    public function fetchStatus(string $gatewayPayoutId): array
    {
        $response = $this->client()->get('/payouts/'.rawurlencode($gatewayPayoutId))->throw()->json();

        return ['id' => $gatewayPayoutId, 'status' => match ((string) ($response['status'] ?? '')) {
            'processed' => 'paid',
            'failed', 'reversed', 'cancelled' => 'failed',
            default => 'processing',
        }];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        $secret = (string) config('payments.payouts.razorpayx.webhook_secret');

        return filled($secret) && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    protected function client()
    {
        return Http::baseUrl($this->baseUrl)
            ->withBasicAuth($this->key, $this->secret)
            ->timeout(20)
            ->acceptJson();
    }
}
