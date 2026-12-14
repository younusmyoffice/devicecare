<?php

namespace App\Services\Payouts;

use App\Contracts\PayoutGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cashfree Payouts REST API (v1.2). Beneficiaries are registered once, then
 * transfers are requested with an idempotent transferId.
 */
class CashfreePayoutGateway implements PayoutGateway
{
    protected string $baseUrl;

    protected string $clientId;

    protected string $clientSecret;

    protected string $apiVersion;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('payments.payouts.cashfree.base_url'), '/');
        $this->clientId = (string) config('payments.payouts.cashfree.client_id');
        $this->clientSecret = (string) config('payments.payouts.cashfree.client_secret');
        $this->apiVersion = (string) config('payments.payouts.cashfree.api_version', '2024-01-01');

        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new RuntimeException('Cashfree Payouts keys are not configured.');
        }
    }

    public function name(): string
    {
        return 'cashfree';
    }

    public function isFake(): bool
    {
        return false;
    }

    public function createBeneficiary(array $beneficiary): array
    {
        $display = preg_replace('/\D+/', '', (string) ($beneficiary['phone'] ?? '')) ?: '9999999999';
        $beneId = 'bene_'.$display.'_'.substr(md5((string) ($beneficiary['vpa'] ?? $beneficiary['account'] ?? $display)), 0, 8);

        $payload = [
            'beneId' => $beneId,
            'name' => $beneficiary['name'],
            'email' => $beneficiary['email'] ?? ($display.'@example.com'),
            'phone' => $display,
            'address1' => $beneficiary['address'] ?? 'India',
        ];

        if (! empty($beneficiary['vpa'])) {
            $payload['vpa'] = $beneficiary['vpa'];
        } else {
            $payload['bankAccount'] = $beneficiary['account'] ?? '';
            $payload['ifsc'] = $beneficiary['ifsc'] ?? '';
        }

        $response = $this->client()->post('/payout/v1.2/beneficiary', $payload)->throw()->json();

        if (($response['status'] ?? '') === 'ERROR') {
            throw new RuntimeException((string) ($response['message'] ?? 'Cashfree rejected the beneficiary.'));
        }

        return ['id' => (string) ($response['data']['beneficiaryId'] ?? $beneId), 'raw' => $response];
    }

    public function initiatePayout(array $payout): array
    {
        $payload = [
            'beneId' => $payout['beneficiary_id'] ?? '',
            'amount' => round($payout['amount'] / 100, 2),
            'transferId' => $payout['reference'],
            'transferMode' => ! empty($payout['vpa']) ? 'upi' : 'banktransfer',
            'remarks' => $payout['notes'] ?? 'mydeviceservice payout',
        ];

        $response = $this->client()->post('/payout/v1.2/requestTransfer', $payload)->json();

        $status = strtoupper((string) ($response['status'] ?? 'ERROR'));

        if ($status !== 'SUCCESS') {
            return [
                'id' => (string) ($response['data']['referenceId'] ?? ''),
                'status' => 'failed',
                'raw' => $response + ['reason' => $response['message'] ?? 'Cashfree transfer failed'],
            ];
        }

        return [
            'id' => (string) ($response['data']['referenceId'] ?? $payout['reference']),
            'status' => strtoupper((string) ($response['data']['transfer']['status'] ?? 'PENDING')) === 'SUCCESS' ? 'paid' : 'processing',
            'raw' => $response,
        ];
    }

    public function fetchStatus(string $gatewayPayoutId): array
    {
        $response = $this->client()->get('/payout/v1.2/getTransferStatus', ['transferId' => $gatewayPayoutId])->throw()->json();
        $status = strtoupper((string) ($response['data']['transfer']['status'] ?? 'PENDING'));

        return ['id' => $gatewayPayoutId, 'status' => match ($status) {
            'SUCCESS', 'PAID' => 'paid',
            'FAILED', 'REJECTED', 'REVERSED' => 'failed',
            default => 'processing',
        }];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        $secret = (string) config('payments.cashfree.webhook_secret');

        if ($secret === '' || $timestamp === null || $signature === '') {
            return false;
        }

        return hash_equals(base64_encode(hash_hmac('sha256', $timestamp.$body, $secret, true)), $signature);
    }

    protected function client()
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'x-client-id' => $this->clientId,
                'x-client-secret' => $this->clientSecret,
                'x-api-version' => $this->apiVersion,
                'Content-Type' => 'application/json',
            ])
            ->timeout(20)
            ->acceptJson();
    }
}
