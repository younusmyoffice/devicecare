<?php

namespace App\Contracts;

interface PayoutGateway
{
    public function name(): string;

    public function isFake(): bool;

    /**
     * Register (or look up) the beneficiary.
     *
     * @param  array{name: string, phone?: string, email?: string, vpa?: string, account?: string, ifsc?: string}  $beneficiary
     * @return array{id: string, raw?: array<string, mixed>}
     */
    public function createBeneficiary(array $beneficiary): array;

    /**
     * Send money to the beneficiary.
     *
     * @param  array{id: string, amount: int, reference: string, beneficiary_id?: string, vpa?: string, account?: string, ifsc?: string, name?: string, phone?: string, email?: string, notes?: string}  $payout
     * @return array{id: string, status: string, raw?: array<string, mixed>}
     */
    public function initiatePayout(array $payout): array;

    /**
     * @return array{id: string, status: string}
     */
    public function fetchStatus(string $gatewayPayoutId): array;

    public function verifyWebhook(string $body, string $signature, ?string $timestamp = null): bool;
}
