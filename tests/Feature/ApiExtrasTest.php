<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('registers and removes device tokens for the signed-in user', function () {
    $user = User::where('phone', '9000000001')->firstOrFail();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/me/devices', ['token' => 'fcm-token-1', 'platform' => 'android'])
        ->assertCreated();

    expect(DeviceToken::where('user_id', $user->id)->count())->toBe(1);

    $this->deleteJson('/api/v1/me/devices/fcm-token-1')->assertOk();
    expect(DeviceToken::count())->toBe(0);
});

it('lists notifications and AMC contracts only for the owner', function () {
    $user = User::where('phone', '9000000001')->firstOrFail();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me/notifications')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/me/amc')->assertOk()->assertJsonStructure(['data']);
});

it('accepts a review for a product and keeps it unapproved', function () {
    $user = User::where('phone', '9000000001')->firstOrFail();
    $product = Product::where('is_active', true)->firstOrFail();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/reviews', [
        'product_slug' => $product->slug,
        'rating' => 5,
        'comment' => 'Works great',
    ])->assertCreated();

    expect(Review::where('user_id', $user->id)->where('is_approved', false)->count())->toBe(1);
});

it('initialises and verifies an order payment without leaking another order', function () {
    $user = User::where('phone', '9000000001')->firstOrFail();
    $other = User::where('phone', '9000000002')->firstOrFail();
    $order = Order::create([
        'code' => 'ORD-API'.fake()->unique()->numerify('#####'),
        'user_id' => $user->id,
        'status' => OrderStatus::Placed,
        'payment_status' => PaymentStatus::Pending,
        'payment_method' => 'razorpay',
        'subtotal' => 150000, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 150000,
        'customer_name' => $user->name,
        'customer_phone' => $user->phone,
        'shipping_address' => ['name' => $user->name, 'phone' => $user->phone, 'line1' => 'Road', 'pincode' => '560038'],
    ]);
    Sanctum::actingAs($other);

    $this->postJson('/api/v1/orders/'.$order->code.'/payments')->assertForbidden();

    Sanctum::actingAs($user);
    $this->postJson('/api/v1/orders/'.$order->code.'/payments', ['gateway' => 'razorpay'])
        ->assertOk()
        ->assertJsonPath('data.gateway', 'razorpay');
});

it('rejects unverified razorpay callbacks', function () {
    $user = User::where('phone', '9000000001')->firstOrFail();
    $order = Order::create([
        'code' => 'ORD-VER'.fake()->unique()->numerify('#####'),
        'user_id' => $user->id,
        'status' => OrderStatus::Placed,
        'payment_status' => PaymentStatus::Pending,
        'payment_method' => 'razorpay',
        'payment_gateway' => 'razorpay',
        'gateway_order_id' => 'order_test_'.fake()->unique()->numerify('#####'),
        'subtotal' => 150000, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 150000,
        'customer_name' => $user->name,
        'customer_phone' => $user->phone,
        'shipping_address' => ['name' => $user->name, 'phone' => $user->phone, 'line1' => 'Road', 'pincode' => '560038'],
    ]);

    config(['payments.driver' => 'razorpay', 'services.razorpay.driver' => 'razorpay', 'services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'secret']);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/orders/'.$order->code.'/payments/verify', [
        'gateway' => 'razorpay',
        'gateway_payment_id' => 'pay_fake',
        'signature' => 'bad-signature',
    ])->assertStatus(422);
});
