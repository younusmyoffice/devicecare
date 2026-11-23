<?php

namespace App\Contracts;

interface PaymentGateway
{
    /**
     * Create a gateway order for the given amount in paise.
     *
     * @param  array<string, mixed>  $notes
     * @return array{id: string, amount: int, currency: string, key?: string}
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload, string $signature): bool;

    /**
     * @return array{id: string, status: string, amount: int}
     */
    public function refund(string $gatewayPaymentId, int $amountPaise, array $notes = []): array;

    public function capture(string $gatewayPaymentId, int $amountPaise): array;
}
