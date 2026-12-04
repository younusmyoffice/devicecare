<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\FakePaymentGateway;

beforeEach(function () {
    $this->seed();
});

function webhookOrder(): Order
{
    $user = User::factory()->create();

    $order = Order::create([
        'code' => 'ORD-WH'.fake()->unique()->numerify('####'),
        'user_id' => $user->id,
        'status' => OrderStatus::Placed,
        'payment_status' => PaymentStatus::Pending,
        'payment_method' => 'razorpay',
        'subtotal' => 100000, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 100000,
        'razorpay_order_id' => 'order_wh_'.fake()->unique()->numerify('####'),
        'customer_name' => 'Test Buyer',
        'customer_phone' => '9876543210',
        'customer_email' => 'buyer@example.com',
        'shipping_address' => ['name' => 'Test', 'phone' => '9876543210', 'line1' => 'Road', 'pincode' => '560038'],
    ]);

    $order->payments()->create([
        'gateway' => 'razorpay', 'amount' => $order->total, 'method' => 'razorpay', 'status' => PaymentStatus::Pending,
    ]);

    return $order;
}

it('marks an order paid from a captured payment webhook', function () {
    $order = webhookOrder();

    $payload = [
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => [
            'id' => 'pay_wh_1', 'order_id' => $order->razorpay_order_id, 'amount' => $order->total,
        ]]],
    ];

    $this->postJson('/webhooks/razorpay', $payload)->assertOk();

    $order->refresh();
    expect($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->razorpay_payment_id)->toBe('pay_wh_1');
});

it('ignores a replayed payment webhook', function () {
    $order = webhookOrder();

    $payload = [
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => [
            'id' => 'pay_wh_2', 'order_id' => $order->razorpay_order_id, 'amount' => $order->total,
        ]]],
    ];

    $this->postJson('/webhooks/razorpay', $payload)->assertOk();
    $paidAt = $order->fresh()->paid_at;

    $this->postJson('/webhooks/razorpay', $payload)->assertOk();

    expect($order->fresh()->paid_at->equalTo($paidAt))->toBeTrue()
        ->and($order->payments()->count())->toBe(1);
});

it('records a failed payment without changing order status', function () {
    $order = webhookOrder();

    $this->postJson('/webhooks/razorpay', [
        'event' => 'payment.failed',
        'payload' => ['payment' => ['entity' => [
            'id' => 'pay_fail_1', 'order_id' => $order->razorpay_order_id, 'amount' => $order->total,
        ]]],
    ])->assertOk();

    $order->refresh();
    expect($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->status)->toBe(OrderStatus::Placed)
        ->and($order->payments()->latest('id')->first()->status)->toBe(PaymentStatus::Failed);
});

it('does not duplicate a refund webhook', function () {
    $order = webhookOrder();
    $order->update(['payment_status' => PaymentStatus::Paid, 'razorpay_payment_id' => 'pay_ref_1', 'paid_at' => now()]);

    $payload = [
        'event' => 'refund.processed',
        'payload' => ['refund' => ['entity' => [
            'id' => 'rfnd_1', 'payment_id' => 'pay_ref_1', 'amount' => $order->total, 'status' => 'processed',
        ]]],
    ];

    $this->postJson('/webhooks/razorpay', $payload)->assertOk();
    $this->postJson('/webhooks/razorpay', $payload)->assertOk();

    expect($order->payments()->where('method', 'refund')->count())->toBe(1)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded);
});

it('rejects a payment signature that does not match the order', function () {
    $order = webhookOrder();
    $user = User::findOrFail($order->user_id);
    $this->actingAs($user);

    $this->post(route('checkout.verify', $order->code), [
        'razorpay_order_id' => $order->razorpay_order_id,
        'razorpay_payment_id' => 'pay_bad',
        'razorpay_signature' => 'invalid',
    ])->assertRedirect();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('accepts a signature produced by the fake gateway for the matching order', function () {
    $order = webhookOrder();
    $user = User::findOrFail($order->user_id);
    $this->actingAs($user);

    $signature = app(FakePaymentGateway::class)->signatureFor([
        'razorpay_order_id' => $order->razorpay_order_id,
        'razorpay_payment_id' => 'pay_good',
    ]);

    $this->post(route('checkout.verify', $order->code), [
        'razorpay_order_id' => $order->razorpay_order_id,
        'razorpay_payment_id' => 'pay_good',
        'razorpay_signature' => $signature,
    ])->assertRedirect(route('orders.thank-you', $order->code));

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('redirects an already paid order away from the payment page', function () {
    $order = webhookOrder();
    $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()]);
    $this->actingAs(User::findOrFail($order->user_id));

    $this->get(route('checkout.pay', $order->code))
        ->assertRedirect(route('orders.thank-you', $order->code));
});

it('creates the payment record when an online payment order is opened', function () {
    $order = webhookOrder();
    $this->actingAs(User::findOrFail($order->user_id));

    $this->get(route('checkout.pay', $order->code))->assertSuccessful();

    expect($order->fresh()->razorpay_order_id)->not->toBeNull();
});

it('revisits markPaid without double counting', function () {
    $order = webhookOrder();
    $orders = app(OrderService::class);

    $orders->markPaid($order, 'pay_idem', ['id' => 'pay_idem']);
    $first = $order->fresh()->paid_at;
    $orders->markPaid($order->fresh(), 'pay_idem', ['id' => 'pay_idem']);

    expect($order->fresh()->paid_at->equalTo($first))->toBeTrue()
        ->and($order->payments()->count())->toBe(1);
});

it('opens one urgent refund ticket for a cancelled order with a captured payment', function (bool $late) {
    $order = webhookOrder();
    $orders = app(OrderService::class);
    if (! $late) {
        $orders->markPaid($order, 'pay_cancelled');
    }
    $orders->transition($order, OrderStatus::Cancelled);
    $orders->markPaid($order, 'pay_cancelled');
    $orders->markPaid($order, 'pay_cancelled');
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(Ticket::where('subject', 'like', '%'.$order->code.'%')->where('priority', 'urgent')->count())->toBe(1)
        ->and($order->payments()->where('gateway_id', 'pay_cancelled')->where('status', 'paid')->count())->toBe(1);
})->with([true, false]);
