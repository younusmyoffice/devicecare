<?php

namespace App\Services\Payments;

final class CashfreeSignature
{
    public static function verified(string $body, string $signature, ?string $timestamp, string $secret): bool
    {
        if (blank($secret) || $signature === '' || $timestamp === null
            || ! preg_match('/^([0-9]{10})(?:[0-9]{3})?$/D', $timestamp, $parts)
            || abs(now()->timestamp - (int) $parts[1]) > 300) {
            return false;
        }

        return hash_equals(base64_encode(hash_hmac('sha256', $timestamp.$body, $secret, true)), $signature);
    }
}
