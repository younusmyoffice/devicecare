<?php

use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;

beforeEach(function () {
    $this->seed();
});

it('redeems points against an order and deducts the balance', function () {
    $user = User::factory()->create(['reward_points' => 800]);
    $product = Product::active()->firstOrFail();
    $product->update(['price' => 1000000, 'stock_qty' => 3]);

    $this->actingAs($user);

    $carts = app(CartService::class);
    $carts->add($product, 1);

    session(['redeem_points' => 500]);

    $totals = $carts->totals();

    expect($totals['points_used'])->toBe(500);
    expect($totals['points_discount'])->toBe(50000);
    expect($totals['total'])->toBe(950000);

    $order = app(OrderService::class)->place($user, $carts->cart(), [
        'payment_method' => 'cod',
        'customer_phone' => '9876500040',
        'shipping_address' => [
            'line1' => '1 Reward Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
            'phone' => '9876500040',
        ],
    ]);

    expect($order->total)->toBe(950000);
    expect($order->discount)->toBe(50000);
    expect($user->fresh()->reward_points)->toBe(300);
    expect($user->rewardTransactions()->where('points', -500)->exists())->toBeTrue();
    expect(session('redeem_points'))->toBeNull();
});

it('caps redemption at half the payable amount and never below zero', function () {
    $user = User::factory()->create(['reward_points' => 100000]);
    $product = Product::active()->firstOrFail();
    $product->update(['price' => 100000, 'stock_qty' => 2]);

    $this->actingAs($user);
    $carts = app(CartService::class);
    $carts->add($product, 1);

    session(['redeem_points' => 100000]);

    $totals = $carts->totals();

    expect($totals['points_used'])->toBe(500);
    expect($totals['total'])->toBe(50000);
});

it('ignores redemption for guests', function () {
    $product = Product::active()->firstOrFail();
    $product->update(['price' => 200000, 'stock_qty' => 1]);

    $carts = app(CartService::class);
    $carts->add($product, 1);

    session(['redeem_points' => 500]);

    expect($carts->totals()['points_used'])->toBe(0);
});
