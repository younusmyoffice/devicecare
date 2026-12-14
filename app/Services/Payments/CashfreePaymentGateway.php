<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cashfree Payment Gateway (PG API v2023-08-01).
 *
 * Orders are created server-side; the browser opens the Cashfree JS SDK v3
 * with the returned payment_session_id. Webhooks are signed as
 * base64(HMAC-SHA256(timestamp . rawBody, secret)).
 */
class CashfreePaymentGateway implements PaymentGateway
{
    protected string $clientId;

    protected string $clientSecret;

    protected string $webhookSecret;

    protected string $apiVersion;

    protected string $baseUrl;

    public function __construct()
    {
        $this->clientId = (string) config('payments.cashfree.client_id');
        $this->clientSecret = (string) config('payments.cashfree.client_secret');
        $this->webhookSecret = (string) config('payments.cashfree.webhook_secret');
        $this->apiVersion = (string) config('payments.cashfree.api_version', '2023-08-01');
        $this->baseUrl = rtrim((string) config('payments.cashfree.base_url'), '/');

        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new RuntimeException('Cashfree keys are not configured.');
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

    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        $response = $this->client()->post('/orders', [
            'order_id' => $receipt.'-'.Str::lower(Str::random(6)),
            'order_amount' => round($amountPaise / 100, 2),
            'order_currency' => 'INR',
            'customer_details' => [
                'customer_id' => (string) ($notes['user_id'] ?? $receipt),
                'customer_name' => $notes['name'] ?? null,
                'customer_phone' => (string) ($notes['phone'] ?? '9999999999'),
                'customer_email' => $notes['email'] ?? null,
            ],
            'order_meta' => [
                'return_url' => $notes['return_url'] ?? url('/'),
                'notify_url' => $notes['notify_url'] ?? url('/webhooks/cashfree'),
            ],
            'order_note' => $notes['note'] ?? 'Order '.$receipt,
        ])->throw()->json();

        return [
            'id' => (string) ($response['order_id'] ?? $receipt),
            'amount' => $amountPaise,
            'currency' => 'INR',
            'payment_session_id' => (string) ($response['payment_session_id'] ?? ''),
            'key' => $this->clientId,
        ];
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        // The JS SDK does not sign the callback; the server always re-queries
        // the payment. Accept only a non-empty reference here so the caller
        // can perform the authoritative fetchPayment() check.
        return isset($payload['order_id']) && $signature !== '';
    }

    public function fetchPayment(string $gatewayOrderId, string $gatewayPaymentId): array
    {
        $response = $this->client()
            ->get('/orders/'.rawurlencode($gatewayOrderId).'/payments/'.rawurlencode($gatewayPaymentId))
            ->throw()
            ->json();

        $status = strtoupper((string) ($response['payment_status'] ?? 'PENDING'));
        $map = [
            'SUCCESS' => 'captured',
            'PAID' => 'captured',
            'PENDING' => 'pending',
            'FAILED' => 'failed',
            'USER_DROPPED' => 'failed',
            'CANCELLED' => 'failed',
            'VOID' => 'failed',
            'REFUNDED' => 'refunded',
        ];

        return [
            'id' => (string) ($response['cf_payment_id'] ?? $gatewayPaymentId),
            'status' => $map[$status] ?? strtolower($status),
            'amount' => (int) round(((float) ($response['payment_amount'] ?? 0)) * 100),
            'order_id' => (string) ($response['order_id'] ?? $gatewayOrderId),
            'raw' => $response,
        ];
    }

    /**
     * Latest successful payment for an order (used after the JS SDK redirects back).
     *
     * @return array{id: string, status: string, amount: int, order_id?: string}
     */
    public function latestPayment(string $gatewayOrderId): array
    {
        $payments = $this->client()->get('/orders/'.rawurlencode($gatewayOrderId).'/payments')->throw()->json();

        foreach ((array) $payments as $payment) {
            if (in_array(strtoupper((string) ($payment['payment_status'] ?? '')), ['SUCCESS', 'PAID'], true)) {
                return $this->fetchPayment($gatewayOrderId, (string) $payment['cf_payment_id']);
            }
        }

        return ['id' => '', 'status' => 'pending', 'amount' => 0];
    }

    public function refund(string $gatewayPaymentId, int $amountPaise, array $notes = [], ?string $gatewayOrderId = null): array
    {
        if (! $gatewayOrderId) {
            throw new RuntimeException('Cashfree refunds require the gateway order id.');
        }

        $response = $this->client()->withHeaders(['x-idempotency-key' => $notes['refund_key']])->post('/orders/'.rawurlencode($gatewayOrderId).'/refunds', [
            'refund_id' => str_replace('-', '', $notes['refund_key']),
            'refund_amount' => round($amountPaise / 100, 2),
            'refund_note' => $notes['note'] ?? 'Refund',
        ])->throw()->json();

        return [
            'id' => (string) ($response['refund_id'] ?? ''),
            'status' => strtolower((string) ($response['refund_status'] ?? 'pending')),
            'amount' => (int) round(((float) ($response['refund_amount'] ?? 0)) * 100),
        ];
    }

    public function capture(string $gatewayPaymentId, int $amountPaise): array
    {
        // Cashfree authorises and captures in one step for standard orders.
        return ['id' => $gatewayPaymentId, 'status' => 'captured', 'amount' => $amountPaise];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        if ($this->webhookSecret === '' || $timestamp === null || $signature === '') {
            return false;
        }

        if (! preg_match('/^([0-9]{10})(?:[0-9]{3})?$/D', $timestamp, $parts) || abs(time() - (int) $parts[1]) > 300) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $timestamp.$body, $this->webhookSecret, true));

        return hash_equals($expected, $signature);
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
