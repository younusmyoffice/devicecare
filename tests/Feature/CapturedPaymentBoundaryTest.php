<?php

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderRefunds;
use App\Services\OrderService;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

it('verifies the Cashfree captured status and exact amount through the customer API', function () {
    config(['services.razorpay.driver' => 'razorpay', 'payments.cashfree.client_id' => 'fixture',
        'payments.cashfree.client_secret' => 'fixture', 'payments.cashfree.base_url' => 'https://gateway.test']);
    $order = Order::factory()->create([
        'payment_gateway' => 'cashfree', 'payment_method' => 'cashfree', 'gateway_order_id' => 'cf_boundary', 'total' => 150000,
    ]);
    $order->payments()->create(['method' => 'cashfree', 'gateway' => 'cashfree', 'amount' => 150000, 'status' => 'pending']);
    Sanctum::actingAs($order->user);
    Http::preventStrayRequests();
    Http::fakeSequence()->push(['cf_payment_id' => 'pay', 'order_id' => 'another-order', 'payment_amount' => 1500, 'payment_status' => 'SUCCESS'])
        ->push(['cf_payment_id' => 'pay', 'order_id' => $order->gateway_order_id, 'payment_amount' => 10, 'payment_status' => 'SUCCESS'])
        ->push(['cf_payment_id' => 'pay', 'order_id' => $order->gateway_order_id, 'payment_amount' => 1500, 'payment_status' => 'SUCCESS']);
    $data = ['gateway' => 'cashfree', 'gateway_payment_id' => 'pay'];
    $path = '/api/v1/orders/'.$order->code.'/payments/verify';
    $this->postJson($path, $data)->assertUnprocessable();
    $this->postJson($path, $data)->assertUnprocessable();
    $this->postJson($path, $data)->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('ignores an order-only Razorpay notice without a payment reference', function () {
    $order = Order::factory()->create(['payment_method' => 'razorpay', 'razorpay_order_id' => null, 'gateway_order_id' => null]);
    $this->postJson('/webhooks/razorpay', ['event' => 'order.paid', 'payload' => ['order' => ['entity' => [
        'id' => 'order_unknown', 'amount_paid' => $order->total,
    ]]]])->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('keeps a mismatched web capture amount out of the paid ledger', function () {
    config(['services.razorpay.driver' => 'razorpay', 'payments.cashfree.client_id' => 'fixture',
        'payments.cashfree.client_secret' => 'fixture', 'payments.cashfree.base_url' => 'https://gateway.test']);
    $order = Order::factory()->create(['payment_method' => 'cashfree', 'payment_gateway' => 'cashfree', 'gateway_order_id' => 'cf_boundary', 'total' => 10000]);
    Http::preventStrayRequests();
    Http::fake(['*/payments/pay' => Http::response(['cf_payment_id' => 'pay', 'payment_status' => 'SUCCESS', 'payment_amount' => 10, 'order_id' => 'cf_boundary'])]);
    $this->actingAs($order->user)->post(route('checkout.verify', $order->code), ['cf_payment_id' => 'pay'])->assertSessionHas('error');
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('retains a refundable capture for a legacy cancelled order without a payment row', function () {
    $order = Order::factory()->create(['status' => 'cancelled', 'payment_method' => 'cashfree', 'payment_gateway' => 'cashfree']);
    $orders = app(OrderService::class);
    $orders->markPaid($order, 'late_reference');
    $orders->markPaid($order, 'late_reference');
    $capture = app(OrderRefunds::class)->captured($order);
    expect($capture?->gateway_id)->toBe('late_reference')->and($capture?->amount)->toBe($order->total);
    $orders->refund($order);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded);
});
