<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;

function makeProduct(): Product
{
    $category = DeviceCategory::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
    $brand = Brand::create(['name' => 'TestBook', 'slug' => 'testbook', 'is_active' => true]);
    $model = DeviceModel::create([
        'category_id' => $category->id, 'brand_id' => $brand->id,
        'name' => 'TB 14', 'slug' => 'tb-14', 'is_active' => true,
    ]);

    return Product::create([
        'slug' => 'testbook-tb-14', 'title' => 'TestBook TB 14', 'brand_id' => $brand->id,
        'device_model_id' => $model->id, 'condition_type' => 'refurbished', 'grade' => 'a',
        'cpu' => 'Intel i5', 'ram' => '16GB', 'storage' => '512GB', 'storage_type' => 'SSD',
        'price' => 3000000, 'mrp' => 6000000, 'stock_qty' => 2, 'is_active' => true,
        'warranty_months' => 6,
    ]);
}

it('places an order, reserves stock and clears the cart', function () {
    $user = User::factory()->create();
    $product = makeProduct();
    $carts = app(CartService::class);
    $orders = app(OrderService::class);

    $this->actingAs($user);

    $carts->add($product, 1);
    $this->assertSame(3000000, $carts->totals()['total']);

    $order = $orders->place($user, $carts->cart(), [
        'shipping_address' => ['name' => $user->name, 'line1' => '1 Test Street', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
        'customer_name' => $user->name,
        'customer_phone' => '9876500000',
        'payment_method' => 'razorpay',
        'delivery_type' => 'shipping',
    ]);

    expect($order->code)->toStartWith('ORD-')
        ->and($order->status)->toBe(OrderStatus::Placed)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->total)->toBe(3000000)
        ->and($order->items)->toHaveCount(1);

    expect($product->fresh()->stock_qty)->toBe(1)
        ->and($carts->cart()->items()->count())->toBe(0);
});

it('marks an order paid once and confirms it', function () {
    $user = User::factory()->create();
    $product = makeProduct();
    $carts = app(CartService::class);
    $orders = app(OrderService::class);

    $this->actingAs($user);
    $carts->add($product, 1);

    $order = $orders->place($user, $carts->cart(), [
        'shipping_address' => ['name' => $user->name, 'line1' => '1 Test Street'],
        'customer_name' => $user->name, 'customer_phone' => '9876500000',
        'payment_method' => 'razorpay',
    ]);

    $orders->markPaid($order, 'pay_test_123');
    $orders->markPaid($order->fresh(), 'pay_test_123');

    $order->refresh();

    expect($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Confirmed)
        ->and($order->payments()->count())->toBe(1);
});

it('rejects cash on delivery above the configured limit', function () {
    config(['brand.cod_max_amount' => 100000]);
    $user = User::factory()->create();
    $product = makeProduct();
    $carts = app(CartService::class);

    $this->actingAs($user);
    $carts->add($product, 1);

    expect(fn () => app(OrderService::class)->place($user, $carts->cart(), [
        'shipping_address' => ['name' => $user->name],
        'customer_name' => $user->name, 'customer_phone' => '9876500000',
        'payment_method' => 'cod',
    ]))->toThrow(ValidationException::class);
});
