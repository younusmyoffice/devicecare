<?php

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\ScrapPickup;
use App\Services\Payments\RazorpayPaymentGateway;
use App\Services\Payouts\PayoutService;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

it('signs and submits the exact Razorpay refund amount and retry key', function () {
    config(['services.razorpay.key' => 'test-key', 'services.razorpay.secret' => 'test-secret', 'services.razorpay.webhook_secret' => 'test-hook']);
    Http::preventStrayRequests();
    Http::fake(['*/payments/payment/refund' => Http::response(['id' => 'rfnd', 'status' => 'pending', 'amount' => 1205])]);
    $gateway = new RazorpayPaymentGateway;
    $data = ['razorpay_order_id' => 'order', 'razorpay_payment_id' => 'payment'];
    expect($gateway->verifySignature($data, hash_hmac('sha256', 'order|payment', 'test-secret')))->toBeTrue()
        ->and($gateway->verifySignature($data, 'wrong'))->toBeFalse()
        ->and($gateway->verifyWebhook('payload', hash_hmac('sha256', 'payload', 'test-hook')))->toBeTrue();
    $result = $gateway->refund('payment', 1205, ['refund_key' => 'retry-key']);
    expect($result)->toBe(['id' => 'rfnd', 'status' => 'pending', 'amount' => 1205]);
    Http::assertSent(fn ($request) => $request->hasHeader('X-Refund-Idempotency', 'retry-key') && $request['amount'] === 1205 && $request['receipt'] === 'retry-key');
});

it('persists a rejected beneficiary and settles its retry through the payout poller', function () {
    config(['payments.payouts.driver' => 'cashfree', 'payments.payouts.cashfree.base_url' => 'https://payout.test',
        'payments.payouts.cashfree.client_id' => 'test-id', 'payments.payouts.cashfree.client_secret' => 'test-secret']);
    Http::preventStrayRequests();
    Http::fake(['*/beneficiary' => Http::sequence()->push(['status' => 'ERROR', 'message' => 'Account rejected'])->push(['status' => 'SUCCESS', 'data' => ['beneficiaryId' => 'B1']]),
        '*/requestTransfer' => Http::response(['status' => 'SUCCESS', 'data' => ['referenceId' => 'transfer']]),
        '*getTransferStatus*' => Http::response(['data' => ['transfer' => ['status' => 'SUCCESS']]])]);
    $pickup = ScrapPickup::factory()->create();
    $service = app(PayoutService::class);
    expect(fn () => $service->send($pickup, 12550, PayoutMethod::Upi, ['name' => 'Seller', 'vpa' => 'seller@upi']))->toThrow(ValidationException::class);
    $payout = Payout::sole();
    expect($payout->status)->toBe(PayoutStatus::Failed)->and($payout->failure_reason)->toContain('Account rejected');
    expect($service->retry($payout)->status)->toBe(PayoutStatus::Processing);
    expect($service->poll())->toBe(1)->and($payout->fresh()->status)->toBe(PayoutStatus::Paid)->and($payout->fresh()->attempts)->toBe(2);
    expect($service->poll())->toBe(0);
    expect(fn () => $service->retry($payout->fresh()))->toThrow(ValidationException::class);
});
