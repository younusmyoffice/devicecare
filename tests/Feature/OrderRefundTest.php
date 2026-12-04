<?php

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;

it('caps partial refunds at capture and treats a repeated request as one refund', function () {
    $order = Order::factory()->paid()->create(['total' => 14000]);
    $order->payments()->create(['gateway' => 'razorpay', 'gateway_id' => 'p1', 'amount' => 12000, 'method' => 'razorpay', 'status' => 'paid']);
    $orders = app(OrderService::class);
    $key = (string) str()->uuid();
    $orders->refund($order, 5000, $key);
    $orders->refund($order, 5000, $key);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($order->payments()->where('method', 'refund')->count())->toBe(1);
    expect(fn () => $orders->refund($order, 7001))->toThrow(ValidationException::class);
    $orders->refund($order);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and((int) $order->payments()->where('method', 'refund')->sum('amount'))->toBe(12000);
});

it('reconciles pending and processed Razorpay callbacks without double counting', function () {
    $order = Order::factory()->paid()->create(['total' => 20000, 'razorpay_payment_id' => 'pay_ref']);
    $order->payments()->create(['method' => 'razorpay', 'gateway' => 'razorpay', 'gateway_id' => 'pay_ref', 'amount' => 20000, 'status' => 'paid']);
    foreach (['created', 'processed', 'processed', 'failed'] as $status) {
        $this->postJson('/webhooks/razorpay', [
            'event' => 'refund.'.$status, 'payload' => ['refund' => ['entity' => [
                'id' => 'rfnd_test', 'payment_id' => 'pay_ref', 'amount' => 4000, 'status' => $status,
            ]]],
        ])->assertOk();
        expect($order->payments()->where('method', 'refund')->count())->toBe(1);
    }
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded);
});
