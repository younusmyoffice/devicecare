<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Razorpay\Api\Api;
use RuntimeException;

class RazorpayPaymentGateway implements PaymentGateway
{
    protected Api $api;

    protected string $webhookSecret;

    public function __construct()
    {
        $key = config('services.razorpay.key');
        $secret = config('services.razorpay.secret');

        if (! $key || ! $secret) {
            throw new RuntimeException('Razorpay keys are not configured.');
        }

        $this->api = new Api($key, $secret);
        $this->webhookSecret = (string) config('services.razorpay.webhook_secret');
    }

    public function name(): string
    {
        return 'razorpay';
    }

    public function isFake(): bool
    {
        return false;
    }

    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        $order = $this->api->order->create([
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $receipt,
            'notes' => $notes,
        ]);

        return [
            'id' => $order['id'],
            'amount' => (int) $order['amount'],
            'currency' => $order['currency'] ?? 'INR',
            'key' => config('services.razorpay.key'),
        ];
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $expected = hash_hmac(
            'sha256',
            ($payload['razorpay_order_id'] ?? '').'|'.($payload['razorpay_payment_id'] ?? ''),
            (string) config('services.razorpay.secret')
        );

        return hash_equals($expected, $signature);
    }

    public function fetchPayment(string $gatewayOrderId, string $gatewayPaymentId): array
    {
        $payment = $this->api->payment->fetch($gatewayPaymentId);

        return [
            'id' => (string) $payment['id'],
            'status' => (string) $payment['status'],
            'amount' => (int) $payment['amount'],
            'order_id' => (string) ($payment['order_id'] ?? $gatewayOrderId),
        ];
    }

    public function latestPayment(string $gatewayOrderId): array
    {
        $payments = $this->api->order->fetch($gatewayOrderId)->payments()->toArray();
        foreach ($payments['items'] as $payment) {
            if ($payment['status'] === 'captured') {
                return [
                    'id' => (string) $payment['id'], 'status' => 'captured',
                    'amount' => (int) $payment['amount'], 'order_id' => (string) $payment['order_id'],
                ];
            }
        }

        return ['id' => '', 'status' => 'pending', 'amount' => 0];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        if (! $this->webhookSecret) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $this->webhookSecret), $signature);
    }

    public function refund(string $gatewayPaymentId, int $amountPaise, array $notes = [], ?string $gatewayOrderId = null): array
    {
        $refund = Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->withHeaders(['X-Refund-Idempotency' => $notes['refund_key']])
            ->timeout(20)->post('https://api.razorpay.com/v1/payments/'.rawurlencode($gatewayPaymentId).'/refund', [
                'amount' => $amountPaise, 'receipt' => $notes['refund_key'], 'notes' => $notes,
            ])->throw()->json();

        return ['id' => $refund['id'], 'status' => (string) $refund['status'], 'amount' => (int) $refund['amount']];
    }

    public function capture(string $gatewayPaymentId, int $amountPaise): array
    {
        $payment = $this->api->payment->fetch($gatewayPaymentId)->capture(['amount' => $amountPaise]);

        return ['id' => (string) $payment['id'], 'status' => (string) $payment['status'], 'amount' => (int) $payment['amount']];
    }
}
