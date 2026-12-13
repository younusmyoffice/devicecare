<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed();

    config([
        'payments.mode' => 'live',
        'payments.cashfree.client_id' => 'cf_test_client',
        'payments.cashfree.client_secret' => 'cf_test_secret',
        'payments.cashfree.webhook_secret' => 'cf_webhook_secret',
        'payments.cashfree.base_url' => 'https://sandbox.cashfree.com/pg',
        'payments.cashfree.environment' => 'sandbox',
    ]);
});

function cashfreeOrder(array $overrides = []): Order
{
    $user = User::factory()->create();

    $order = Order::create(array_merge([
        'code' => 'ORD-CF'.fake()->unique()->numerify('#####'),
        'user_id' => $user->id,
        'status' => OrderStatus::Placed,
        'payment_status' => PaymentStatus::Pending,
        'payment_method' => 'cashfree',
        'payment_gateway' => 'cashfree',
        'subtotal' => 150000, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 150000,
        'gateway_order_id' => 'cf_order_'.fake()->unique()->numerify('#####'),
        'customer_name' => 'Cashfree Buyer',
        'customer_phone' => '9876543210',
        'customer_email' => 'cf@example.com',
        'shipping_address' => ['name' => 'Buyer', 'phone' => '9876543210', 'line1' => 'Road', 'pincode' => '560038'],
    ], $overrides));

    $order->payments()->create([
        'gateway' => 'cashfree', 'gateway_order_id' => $order->gateway_order_id,
        'amount' => $order->total, 'method' => 'cashfree', 'status' => PaymentStatus::Pending,
    ]);

    return $order;
}

function cashfreeWebhookSignature(string $body, string $timestamp): string
{
    return base64_encode(hash_hmac('sha256', $timestamp.$body, 'cf_webhook_secret', true));
}

it('creates a Cashfree order with a payment session', function () {
    Http::fake([
        'sandbox.cashfree.com/pg/orders' => Http::response([
            'cf_order_id' => '12345',
            'order_id' => 'ORD-1000-abc123',
            'payment_session_id' => 'session_test_123',
            'order_status' => 'ACTIVE',
        ], 200),
    ]);

    $result = app(PaymentManager::class)->gateway('cashfree')->createOrder(150000, 'ORD-1000', [
        'user_id' => '7', 'phone' => '9876543210', 'email' => 'buyer@example.com',
    ]);

    expect($result['payment_session_id'])->toBe('session_test_123')
        ->and($result['amount'])->toBe(150000)
        ->and($result['currency'])->toBe('INR')
        ->and($result['key'])->toBe('cf_test_client');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/orders')
        && $request['order_amount'] === 1500.0
        && $request['customer_details']['customer_phone'] === '9876543210');
});

it('verifies the authoritative Cashfree payment status before marking paid', function () {
    $order = cashfreeOrder();

    Http::fake([
        'sandbox.cashfree.com/pg/orders/'.$order->gateway_order_id.'/payments/*' => Http::response([
            'cf_payment_id' => 'cf_pay_777',
            'payment_status' => 'SUCCESS',
            'payment_amount' => 1500,
            'order_id' => $order->gateway_order_id,
        ], 200),
    ]);

    $this->actingAs($order->user)
        ->post(route('checkout.verify', $order->code), ['cf_payment_id' => 'cf_pay_777'])
        ->assertRedirect(route('orders.thank-you', $order->code));

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->payments()->latest('id')->first()->gateway_id)->toBe('cf_pay_777');
});

it('does not mark an order paid when Cashfree reports a pending payment', function () {
    $order = cashfreeOrder();

    Http::fake([
        'sandbox.cashfree.com/pg/orders/*/payments/*' => Http::response([
            'cf_payment_id' => 'cf_pay_pending', 'payment_status' => 'PENDING', 'payment_amount' => 1500,
        ], 200),
    ]);

    $this->actingAs($order->user)
        ->post(route('checkout.verify', $order->code), ['cf_payment_id' => 'cf_pay_pending'])
        ->assertSessionHas('error');

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('accepts a validly signed Cashfree webhook and ignores replays', function () {
    $order = cashfreeOrder();
    $payload = [
        'type' => 'PAYMENT_SUCCESS_WEBHOOK',
        'data' => [
            'order' => ['order_id' => $order->gateway_order_id],
            'payment' => ['cf_payment_id' => 'cf_pay_999', 'payment_status' => 'SUCCESS', 'payment_amount' => 1500],
        ],
    ];
    $body = json_encode($payload);
    $timestamp = (string) time();
    $signature = cashfreeWebhookSignature($body, $timestamp);

    $this->call('POST', '/webhooks/cashfree', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
    ], $body)->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);

    $this->call('POST', '/webhooks/cashfree', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
    ], $body)->assertOk();

    expect($order->fresh()->payments()->where('status', PaymentStatus::Paid->value)->count())->toBe(1);
});

it('rejects a Cashfree webhook with an invalid signature', function () {
    $order = cashfreeOrder();
    $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => $order->gateway_order_id]]]);

    $this->call('POST', '/webhooks/cashfree', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => 'not-valid',
        'HTTP_X_WEBHOOK_TIMESTAMP' => (string) time(),
    ], $body)->assertStatus(400);

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('records a Cashfree refund webhook once', function () {
    $order = cashfreeOrder(['payment_status' => PaymentStatus::Paid]);
    $payload = [
        'type' => 'REFUND_STATUS_WEBHOOK',
        'data' => [
            'order' => ['order_id' => $order->gateway_order_id],
            'refund' => ['cf_refund_id' => 'rfnd_cf_1', 'refund_status' => 'SUCCESS', 'refund_amount' => 500],
        ],
    ];
    $body = json_encode($payload);
    $timestamp = (string) time();

    $headers = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => cashfreeWebhookSignature($body, $timestamp),
        'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
    ];

    $this->call('POST', '/webhooks/cashfree', [], [], [], $headers, $body)->assertOk();
    $this->call('POST', '/webhooks/cashfree', [], [], [], $headers, $body)->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($order->payments()->where('gateway_id', 'rfnd_cf_1')->count())->toBe(1);
});

it('offers only gateways enabled in settings and rejects disabled ones', function () {
    Setting::set('payments.active_gateways', ['cashfree'], 'payments', 'json');

    expect(app(PaymentManager::class)->active())->toBe(['cashfree'])
        ->and(app(PaymentManager::class)->default())->toBe('cashfree')
        ->and(app(PaymentManager::class)->enabled('razorpay'))->toBeFalse()
        ->and(app(PaymentManager::class)->options())->toBe([['name' => 'cashfree', 'label' => 'Cashfree']]);
});

it('reconciles a captured Cashfree order and expires only the unpaid one', function () {
    $paid = cashfreeOrder();
    $unpaid = cashfreeOrder();
    Order::whereKey([$paid->id, $unpaid->id])->update(['created_at' => now()->subHours(2)]);
    Http::preventStrayRequests();
    $base = 'sandbox.cashfree.com/pg/orders/';
    Http::fake([
        $base.$paid->gateway_order_id.'/payments' => Http::response([['cf_payment_id' => 'cf_captured', 'payment_status' => 'SUCCESS']]),
        $base.$paid->gateway_order_id.'/payments/cf_captured' => Http::response([
            'cf_payment_id' => 'cf_captured', 'payment_status' => 'SUCCESS', 'payment_amount' => 1500,
            'order_id' => $paid->gateway_order_id,
        ]),
        $base.$unpaid->gateway_order_id.'/payments' => Http::response([]),
    ]);
    $this->artisan('orders:expire-pending')->assertSuccessful();
    expect($paid->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($unpaid->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('matches a merchant refund reply to later Cashfree status notifications', function () {
    $order = cashfreeOrder();
    $service = app(OrderService::class);
    $service->markPaid($order, 'cf_cap');
    $key = (string) str()->uuid();
    $reference = str_replace('-', '', $key);
    Http::preventStrayRequests();
    Http::fake(['*/refunds' => Http::response(['refund_id' => $reference, 'refund_status' => 'PENDING', 'refund_amount' => 500])]);
    $service->refund($order, 50000, $key);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
    foreach (['SUCCESS', 'SUCCESS'] as $status) {
        $body = json_encode(['type' => 'REFUND_STATUS_WEBHOOK', 'data' => ['refund' => [
            'order_id' => $order->gateway_order_id, 'refund_id' => $reference, 'cf_refund_id' => 'cf_other',
            'refund_status' => $status, 'refund_amount' => 500,
        ]]]);
        $timestamp = (string) time();
        $this->call('POST', '/webhooks/cashfree', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => cashfreeWebhookSignature($body, $timestamp),
            'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
        ], $body)->assertOk();
    }
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($order->payments()->where('method', 'refund')->count())->toBe(1);
});

it('can retry a lost refund acknowledgement with identical provider keys and releases a failed reservation', function () {
    $order = cashfreeOrder();
    $service = app(OrderService::class);
    $service->markPaid($order, 'cf_retry');
    $key = (string) str()->uuid();
    $reference = str_replace('-', '', $key);
    Http::preventStrayRequests();
    Http::fakeSequence()->push([], 503)->push([
        'refund_id' => $reference, 'refund_status' => 'FAILED', 'refund_amount' => 100,
    ]);
    expect(fn () => $service->refund($order, 10000, $key))->toThrow(RequestException::class);
    $service->refund($order, 10000, $key);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->payments()->where('refund_key', $key)->firstOrFail()->status)->toBe(PaymentStatus::Failed);
    Http::assertSentCount(2);
    foreach (Http::recorded() as [$request]) {
        expect($request->header('x-idempotency-key'))->toBe([$key])
            ->and($request['refund_id'])->toBe($reference);
    }
});

it('sends the return and webhook URLs when it creates a Cashfree order', function () {
    Http::fake(['sandbox.cashfree.com/pg/orders' => Http::response([
        'order_id' => 'ORD-RET-1', 'payment_session_id' => 'session_ret',
    ], 200)]);

    app(PaymentManager::class)->gateway('cashfree')->createOrder(50000, 'ORD-RET', [
        'return_url' => 'https://example.test/pay/repair/JOB-1',
        'notify_url' => 'https://example.test/webhooks/cashfree',
    ]);

    Http::assertSent(fn ($request) => $request['order_meta']['return_url'] === 'https://example.test/pay/repair/JOB-1'
        && $request['order_meta']['notify_url'] === 'https://example.test/webhooks/cashfree');
});

it('records a failed Cashfree payment without marking the order paid', function () {
    $order = cashfreeOrder();
    $body = json_encode([
        'type' => 'PAYMENT_FAILED_WEBHOOK',
        'data' => [
            'order' => ['order_id' => $order->gateway_order_id],
            'payment' => ['cf_payment_id' => 'cf_failed_1', 'payment_status' => 'FAILED', 'payment_amount' => 1500],
        ],
    ]);
    $timestamp = (string) time();

    $this->call('POST', '/webhooks/cashfree', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => cashfreeWebhookSignature($body, $timestamp),
        'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
    ], $body)->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->payments()->latest('id')->first()->status)->toBe(PaymentStatus::Failed)
        ->and($order->payments()->latest('id')->first()->gateway_id)->toBe('cf_failed_1');
});

it('returns an advance for work not done once, even if staff submit it twice', function () {
    $order = cashfreeOrder();
    $service = app(OrderService::class);
    $service->markPaid($order, 'cf_advance');
    $key = (string) str()->uuid();

    Http::preventStrayRequests();
    Http::fake(['*/refunds' => Http::response([
        'refund_id' => str_replace('-', '', $key),
        'refund_status' => 'SUCCESS',
        'refund_amount' => 1500,
    ])]);

    $service->refund($order, $order->total, $key, 'Advance returned: work not done');
    $service->refund($order, $order->total, $key, 'Advance returned: work not done');

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and($order->payments()->where('method', 'refund')->count())->toBe(1);
});
