<?php

use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Order;
use App\Models\Payout;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Http::preventStrayRequests();
    Mail::fake();
    config(['payments.mode' => 'fake', 'payments.payouts.driver' => 'fake']);
});

function guardedOrder(string $gateway = 'cashfree'): Order
{
    $order = Order::factory()->create([
        'payment_method' => $gateway, 'payment_gateway' => $gateway,
        'gateway_order_id' => 'order_test', 'total' => 12345,
    ]);
    $order->payments()->create([
        'method' => $gateway, 'gateway' => $gateway, 'gateway_order_id' => 'order_test',
        'amount' => 12345, 'status' => 'pending',
    ]);

    return $order;
}

function guardedPayout(string $gateway = 'fake'): Payout
{
    return Payout::create([
        'payable_type' => RepairJob::class, 'payable_id' => 123, 'method' => 'upi',
        'amount' => 12345, 'gateway' => $gateway, 'reference' => 'ref_test',
        'idempotency_key' => 'payment-guard-test', 'status' => 'processing',
    ]);
}

function guardedCapture(string $gateway): array
{
    return $gateway === 'cashfree'
        ? ['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => 'order_test'],
            'payment' => ['cf_payment_id' => 'test_capture', 'payment_currency' => 'INR', 'payment_status' => 'SUCCESS', 'payment_amount' => 123.45]]]
        : ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'order_id' => 'order_test', 'id' => 'test_capture', 'amount' => 12345, 'currency' => 'INR',
        ]]]];
}

it('rejects simulated captures, failures, refunds and payouts before parsing on hosted sites', function (string $environment) {
    $order = guardedOrder();
    $payout = guardedPayout();
    $this->app['env'] = $environment;
    config(['app.e2e_mode' => true]);
    foreach (['cashfree', 'razorpay'] as $gateway) {
        $body = guardedCapture($gateway);
        $this->postJson('/webhooks/'.$gateway, $body, [
            'X-Webhook-Signature' => hash_hmac('sha256', json_encode($body), 'fake-secret'),
        ])->assertForbidden();
        $this->postJson('/webhooks/'.$gateway, ['type' => 'PAYMENT_FAILED_WEBHOOK', 'event' => 'refund.processed'])->assertForbidden();
    }
    $transfer = ['data' => ['transfer' => ['transferId' => 'ref_test', 'status' => 'SUCCESS']]];
    $this->postJson('/webhooks/payouts', $transfer, [
        'X-Webhook-Signature' => hash_hmac('sha256', json_encode($transfer), 'fake-payout-secret'),
    ])->assertForbidden();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Pending)
        ->and($payout->fresh()->status)->toBe(PayoutStatus::Processing);
    Mail::assertNothingOutgoing();
})->with(['staging', 'production', 'preview']);

it('rejects unsigned simulated events even in the test process', function (string $gateway) {
    $this->postJson('/webhooks/'.$gateway, [])->assertStatus(400);
    $this->postJson('/webhooks/'.$gateway, [], ['X-Webhook-Signature' => 'invalid', 'X-Razorpay-Signature' => 'invalid'])->assertStatus(400);
})->with(['cashfree', 'razorpay', 'payouts']);

it('blocks simulated callbacks on ordinary local servers', function () {
    $this->app['env'] = 'local';
    config(['app.e2e_mode' => false]);
    $this->postJson('/webhooks/cashfree', [])->assertForbidden();
    $this->postJson('/webhooks/razorpay', [])->assertForbidden();
    $this->postJson('/webhooks/payouts', [])->assertForbidden();
});

it('refuses callbacks for disabled or unconfigured live gateways without making a provider request', function () {
    Setting::set('payments.active_gateways', ['cashfree'], 'payments', 'json');
    config(['payments.mode' => 'live', 'payments.cashfree.client_id' => '', 'payments.payouts.driver' => 'manual']);
    $this->postJson('/webhooks/razorpay', [])->assertForbidden();
    $this->postJson('/webhooks/cashfree', [])->assertForbidden();
    $this->postJson('/webhooks/payouts', [])->assertForbidden();
});

it('does not create or settle repair payments from a disabled direct checkout', function (string $environment, bool $links) {
    $owner = User::factory()->create();
    $job = RepairJob::factory()->for($owner, 'user')->create([
        'status' => 'delivered', 'quote_amount' => 12345, 'approved_at' => now(),
        'amount_paid' => 0, 'payment_status' => 'pending', 'rejected_at' => null,
    ]);
    $this->app['env'] = $environment;
    config(['payments.show_online_links' => $links]);
    $url = route('payables.pay', ['repair', $job->code]);
    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->get('/account/repairs/'.$job->code)->assertOk()->assertDontSee('Pay online now');
    $this->post($url, ['_token' => session()->token()])->assertForbidden();
    expect($job->fresh()->amount_paid)->toBe(0)->and($job->payments()->count())->toBe(0);
})->with([['testing', false], ['staging', true]]);

it('blocks fake order verification in hosted API and browser checkouts even if online links are enabled', function () {
    $order = guardedOrder();
    $this->app['env'] = 'staging';
    config(['payments.show_online_links' => true]);
    $this->actingAs($order->user)->get(route('checkout.pay', $order))->assertForbidden();
    $this->post(route('checkout.verify', $order), ['_token' => session()->token(), 'cf_payment_id' => 'test_capture'])->assertForbidden();
    Sanctum::actingAs($order->user);
    $this->postJson('/api/v1/orders/'.$order->code.'/payments/verify', ['gateway' => 'cashfree', 'gateway_payment_id' => 'test_capture'])->assertForbidden();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
});

it('checks the Razorpay signature against the unmodified bytes and the order gateway', function () {
    config(['payments.mode' => 'live', 'services.razorpay.key' => 'test', 'services.razorpay.secret' => 'test',
        'services.razorpay.webhook_secret' => 'test-hook']);
    Setting::set('payments.active_gateways', ['razorpay'], 'payments', 'json');
    $order = guardedOrder('razorpay');
    $data = guardedCapture('razorpay');
    $headers = ['X-Razorpay-Signature' => hash_hmac('sha256', json_encode($data), 'test-hook')];
    $this->postJson('/webhooks/razorpay', $data + ['changed' => true], $headers)->assertStatus(400);
    $foreign = $data;
    $foreign['payload']['payment']['entity']['currency'] = 'USD';
    $this->postJson('/webhooks/razorpay', $foreign, ['X-Razorpay-Signature' => hash_hmac('sha256', json_encode($foreign), 'test-hook')])->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
    $this->postJson('/webhooks/razorpay', $data, $headers)->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('ignores signed captures with the wrong provider, currency, precision or state', function (string $case) {
    $order = guardedOrder($case === 'gateway' ? 'razorpay' : 'cashfree');
    config(['payments.mode' => 'live', 'payments.cashfree.client_id' => 'fixture', 'payments.cashfree.client_secret' => 'fixture', 'payments.cashfree.webhook_secret' => 'test-hook']);
    $payload = guardedCapture('cashfree');
    $payload['data']['payment'] = array_replace($payload['data']['payment'], match ($case) {
        'currency' => ['payment_currency' => 'USD'],
        'state' => ['payment_status' => 'FAILED'],
        'precision' => ['payment_amount' => '123.451'],
        'id' => ['cf_payment_id' => ['bad']],
        default => [],
    });
    $stamp = (string) time();
    $this->postJson('/webhooks/cashfree', $payload, [
        'x-webhook-signature' => base64_encode(hash_hmac('sha256', $stamp.json_encode($payload), 'test-hook', true)), 'x-webhook-timestamp' => $stamp,
    ])->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Pending);
})->with(['gateway', 'currency', 'state', 'precision', 'id']);

it('requires an exact payout reference and makes replays harmless', function () {
    $payout = guardedPayout();
    $send = function (array $fields) {
        $body = ['data' => ['transfer' => $fields]];
        $this->postJson('/webhooks/payouts', $body, [
            'X-Webhook-Signature' => hash_hmac('sha256', json_encode($body), 'fake-payout-secret'),
        ])->assertOk();
    };
    $send(['status' => 'SUCCESS']);
    $send(['transferId' => 'unknown', 'status' => 'SUCCESS']);
    expect($payout->fresh()->status)->toBe(PayoutStatus::Processing);
    $data = ['transferId' => $payout->reference, 'referenceId' => 'transfer_test', 'status' => 'SUCCESS'];
    $send($data);
    $paid = $payout->fresh()->paid_at;
    expect($paid)->not->toBeNull();
    $this->travel(1)->minute();
    $send($data);
    $send(['status' => 'PROCESSING'] + $data);
    expect($payout->fresh()->paid_at->equalTo($paid))->toBeTrue()->and($payout->fresh()->status)->toBe(PayoutStatus::Paid);
});

it('rejects stale signed payout events', function () {
    config(['payments.payouts.driver' => 'cashfree', 'payments.payouts.cashfree.client_id' => 'fixture',
        'payments.payouts.cashfree.client_secret' => 'fixture', 'payments.payouts.cashfree.webhook_secret' => 'test-hook']);
    $payout = guardedPayout('cashfree');
    $data = ['data' => ['transfer' => ['transferId' => $payout->reference, 'status' => 'SUCCESS']]];
    $this->freezeTime();
    foreach ([-301, 301, 0] as $offset) {
        $stamp = now()->timestamp + $offset;
        $response = $this->postJson('/webhooks/payouts', $data, [
            'x-webhook-signature' => base64_encode(hash_hmac('sha256', $stamp.json_encode($data), 'test-hook', true)), 'x-webhook-timestamp' => (string) $stamp,
        ]);
        if ($offset === 0) {
            $response->assertOk();
        } else {
            $response->assertStatus(400);
            expect($payout->fresh()->status)->toBe(PayoutStatus::Processing);
        }
    }
    expect($payout->fresh()->status)->toBe(PayoutStatus::Paid);
});

it('fails production boot and preflight on a mismatched Cashfree environment or URL', function (string $env, string $url) {
    Setting::set('payments.active_gateways', ['cashfree'], 'payments', 'json');
    config(['payments.cashfree.environment' => $env, 'payments.cashfree.base_url' => $url]);
    Artisan::call('app:go-live-check');
    expect(Artisan::output())->toMatch('/Cashfree production endpoint[^\n]*FAIL/');
    $guard = new ReflectionMethod(AppServiceProvider::class, 'guardProductionServices');
    expect(fn () => $guard->invoke(new AppServiceProvider(app())))->toThrow(RuntimeException::class, 'CASHFREE_BASE_URL');
})->with([['sandbox', 'https://api.cashfree.com/pg'], ['production', 'https://sandbox.cashfree.com/pg'], ['production', 'https://api.cashfree.com/pg?bad']]);

it('recognises the production endpoint without contacting it', function () {
    config(['payments.cashfree.environment' => 'production', 'payments.cashfree.base_url' => 'https://api.cashfree.com/pg/']);
    Artisan::call('app:go-live-check');
    expect(Artisan::output())->toMatch('/Cashfree production endpoint[^\n]*PASS/');
});

it('does not reserve or simulate order refunds outside the test environment', function () {
    $order = guardedOrder();
    $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
    $order->payments()->update(['status' => 'paid', 'gateway_id' => 'test_paid']);
    $this->app['env'] = 'staging';
    expect(fn () => app(OrderService::class)->refund($order, 1000))
        ->toThrow(HttpException::class);
    expect($order->payments()->count())->toBe(1)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('uses a dedicated payout signing key and refuses mismatched transfer IDs and gateway names', function () {
    config(['payments.payouts.driver' => 'razorpayx', 'payments.payouts.razorpayx.key' => 'fixture',
        'payments.payouts.razorpayx.secret' => 'api-fixture', 'payments.payouts.razorpayx.account_number' => 'fixture',
        'payments.payouts.razorpayx.webhook_secret' => 'hook-fixture']);
    $payout = guardedPayout('cashfree');
    $payout->update(['gateway_payout_id' => 'stored-id']);
    $send = function ($id, $secret = 'hook-fixture', $status = 'processed') {
        $body = ['payload' => ['payout' => ['entity' => ['reference_id' => 'ref_test', 'id' => $id, 'status' => $status]]]];

        return $this->postJson('/webhooks/payouts', $body, [
            'X-Razorpay-Signature' => hash_hmac('sha256', json_encode($body), $secret),
        ]);
    };
    $send('stored-id', 'api-fixture')->assertStatus(400);
    $send('stored-id')->assertOk();
    expect($payout->fresh()->status)->toBe(PayoutStatus::Processing);
    $payout->update(['gateway' => 'razorpayx']);
    $send('other-id')->assertOk();
    expect($payout->fresh()->status)->toBe(PayoutStatus::Processing);
    $send('stored-id')->assertOk();
    expect($payout->fresh()->status)->toBe(PayoutStatus::Paid);
    $send('stored-id', 'hook-fixture', 'reversed')->assertOk();
    $send('stored-id')->assertOk();
    expect($payout->fresh()->status)->toBe(PayoutStatus::Reversed);
});

it('reports a missing dedicated payout secret only for the selected online payout driver', function (string $name) {
    config(['payments.payouts.driver' => $name, "payments.payouts.$name.webhook_secret" => null]);
    Artisan::call('app:go-live-check');
    expect(Artisan::output())->toMatch('/Payout signing key[^\n]*FAIL/');
    config(["payments.payouts.$name.webhook_secret" => 'hook-fixture']);
    Artisan::call('app:go-live-check');
    expect(Artisan::output())->toMatch('/Payout signing key[^\n]*PASS/');
})->with(['cashfree', 'razorpayx']);

it('ignores a signed refund if the provider payment is not the capture for this order', function () {
    $order = guardedOrder();
    $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
    $order->payments()->update(['status' => 'paid', 'gateway_id' => 'original']);
    config(['payments.mode' => 'live', 'payments.cashfree.client_id' => 'fixture', 'payments.cashfree.client_secret' => 'fixture', 'payments.cashfree.webhook_secret' => 'test-hook']);
    $stamp = (string) time();
    $body = ['type' => 'REFUND_STATUS_WEBHOOK', 'data' => ['refund' => [
        'order_id' => $order->gateway_order_id, 'cf_payment_id' => 'wrong-id', 'refund_id' => 'refund_test', 'refund_amount' => 10, 'refund_status' => 'SUCCESS',
    ]]];
    $this->postJson('/webhooks/cashfree', $body, [
        'x-webhook-signature' => base64_encode(hash_hmac('sha256', $stamp.json_encode($body), 'test-hook', true)), 'x-webhook-timestamp' => $stamp,
    ])->assertOk();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->payments()->count())->toBe(1);
});
