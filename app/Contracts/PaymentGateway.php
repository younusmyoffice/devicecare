<?php

namespace App\Contracts;

interface PaymentGateway
{
    /**
     * Machine name stored on payments ("razorpay", "cashfree", "fake").
     */
    public function name(): string;

    /**
     * True for the local/test driver so callers can auto-approve.
     */
    public function isFake(): bool;

    /**
     * Create a gateway order for the given amount in paise.
     *
     * @param  array<string, mixed>  $notes
     * @return array{id: string, amount: int, currency: string, key?: string, payment_session_id?: string}
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array;

    /**
     * Verify the browser callback signature.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload, string $signature): bool;

    /**
     * Fetch the authoritative payment status from the gateway API.
     *
     * @return array{id: string, status: string, amount: int, order_id?: string}
     */
    public function fetchPayment(string $gatewayOrderId, string $gatewayPaymentId): array;

    /** @return array{id: string, status: string, amount: int, order_id?: string} */
    public function latestPayment(string $gatewayOrderId): array;

    /**
     * @param  array<string, mixed>  $notes
     * @return array{id: string, status: string, amount: int}
     */
    public function refund(string $gatewayPaymentId, int $amountPaise, array $notes = [], ?string $gatewayOrderId = null): array;

    public function capture(string $gatewayPaymentId, int $amountPaise): array;

    /**
     * Verify a webhook. Cashfree signs timestamp + raw body, Razorpay signs the body.
     */
    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool;
}
