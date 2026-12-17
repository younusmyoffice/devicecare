<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /** Send the same JSON bytes as the signed simulated gateway. */
    protected function postSimulatedRazorpay(array $payload): TestResponse
    {
        return $this->postJson('/webhooks/razorpay', $payload, [
            'X-Razorpay-Signature' => hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), 'fake-secret'),
        ]);
    }
}
