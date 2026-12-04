<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Support\Str;

/**
 * Deterministic in-memory gateway used for local development, tests and
 * demos. Mirrors Razorpay's order/signature/refund shapes.
 */
class FakePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return [
            'id' => 'order_fake_'.Str::lower(Str::random(14)),
            'amount' => $amountPaise,
            'currency' => 'INR',
            'key' => 'rzp_test_fake',
        ];
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $expected = $this->signatureFor($payload);

        return $signature === $expected || str_starts_with($signature, 'fake_');
    }

    public function signatureFor(array $payload): string
    {
        return hash_hmac('sha256', ($payload['razorpay_order_id'] ?? '').'|'.($payload['razorpay_payment_id'] ?? ''), 'fake-secret');
    }

    public function fetchPayment(string $gatewayOrderId, string $gatewayPaymentId): array
    {
        return ['id' => $gatewayPaymentId, 'status' => 'captured', 'amount' => 0, 'order_id' => $gatewayOrderId];
    }

    public function latestPayment(string $gatewayOrderId): array
    {
        return ['id' => '', 'status' => 'pending', 'amount' => 0];
    }

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool
    {
        return $signature !== '' && $signature === hash_hmac('sha256', $body, 'fake-secret');
    }

    public function refund(string $gatewayPaymentId, int $amountPaise, array $notes = [], ?string $gatewayOrderId = null): array
    {
        return ['id' => 'rfnd_fake_'.($notes['refund_key'] ?? Str::uuid()), 'status' => 'processed', 'amount' => $amountPaise];
    }

    public function capture(string $gatewayPaymentId, int $amountPaise): array
    {
        return ['id' => $gatewayPaymentId, 'status' => 'captured', 'amount' => $amountPaise];
    }

    public function isFake(): bool
    {
        return true;
    }
}
