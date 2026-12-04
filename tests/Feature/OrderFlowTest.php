<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Coupon;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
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

function placeFor(User $user, CartService $carts): Order
{
    return app(OrderService::class)->place($user, $carts->cart(), [
        'shipping_address' => ['name' => $user->name, 'line1' => '1 Test Street', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
        'customer_name' => $user->name,
        'customer_phone' => '9876500000',
        'payment_method' => 'razorpay',
        'delivery_type' => 'shipping',
    ]);
}

it('never oversells when another checkout takes the last unit mid-checkout', function () {
    $user = User::factory()->create();
    $product = makeProduct();
    $product->update(['stock_qty' => 1]);
    $carts = app(CartService::class);
    $this->actingAs($user);
    $carts->add($product, 1);

    // Simulate a concurrent order committing after our pre-check read stock = 1.
    $sold = false;
    Product::retrieved(function (Product $p) use (&$sold) {
        if (! $sold) {
            $sold = true;
            Product::whereKey($p->id)->update(['stock_qty' => 0]);
        }
    });

    expect(fn () => placeFor($user, $carts))->toThrow(ValidationException::class);
    expect($product->fresh()->stock_qty)->toBe(0)
        ->and(Order::count())->toBe(0)
        ->and($carts->cart()->items()->count())->toBe(1);
});

it('rolls back stock when a coupon hits its usage limit during checkout', function () {
    $user = User::factory()->create();
    $product = makeProduct();
    $coupon = Coupon::create([
        'code' => 'LAST1', 'type' => 'flat', 'value' => 10000, 'usage_limit' => 1, 'used_count' => 0, 'is_active' => true,
    ]);
    $this->actingAs($user);
    app(CartService::class)->add($product, 1);

    // Totals were priced with the coupon, but another customer used its last slot before commit.
    $carts = Mockery::mock(CartService::class)->makePartial();
    $carts->shouldReceive('totalsFor')->andReturnUsing(fn ($cart) => array_merge(
        app(CartService::class)->totalsFor($cart), ['coupon' => $coupon]
    ));
    $coupon->update(['used_count' => 1]);
    $orders = new OrderService($carts, app(PaymentManager::class));

    expect(fn () => $orders->place($user, app(CartService::class)->cart(), [
        'shipping_address' => ['line1' => 'x', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
        'payment_method' => 'razorpay',
    ]))->toThrow(ValidationException::class);

    expect($product->fresh()->stock_qty)->toBe(2)
        ->and($coupon->fresh()->used_count)->toBe(1)
        ->and(Order::count())->toBe(0);
});

it('refuses to redeem more reward points than the balance at commit time', function () {
    $user = User::factory()->create(['reward_points' => 100]);
    $product = makeProduct();
    $carts = Mockery::mock(CartService::class)->makePartial();
    $carts->shouldReceive('totalsFor')->andReturnUsing(fn ($cart) => array_merge(
        app(CartService::class)->totalsFor($cart), ['points_used' => 500, 'points_discount' => 50000]
    ));
    $this->actingAs($user);
    app(CartService::class)->add($product, 1);
    $orders = new OrderService($carts, app(PaymentManager::class));

    expect(fn () => $orders->place($user, app(CartService::class)->cart(), [
        'shipping_address' => ['line1' => 'x', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
        'payment_method' => 'razorpay',
    ]))->toThrow(ValidationException::class);

    expect($user->fresh()->reward_points)->toBe(100)
        ->and($product->fresh()->stock_qty)->toBe(2);
});

it('requires price confirmation before charging the new catalog price', function () {
    $this->actingAs($user = User::factory()->create());
    $product = makeProduct();
    $carts = app(CartService::class);
    $carts->add($product, 1);
    $product->update(['price' => 3200000]);
    expect(fn () => placeFor($user, $carts))->toThrow(ValidationException::class);
    expect(Order::count())->toBe(0)->and($carts->cart()->items()->first()->price)->toBe(3200000);
    expect(placeFor($user, $carts)->total)->toBe(3200000);
});

it('reserves and sells every serialized unit in a multiple quantity line', function () {
    $this->actingAs($user = User::factory()->create());
    $product = makeProduct();
    foreach (['SERIAL-A', 'SERIAL-B'] as $serial) {
        ProductUnit::create(['product_id' => $product->id, 'serial_no' => $serial, 'status' => 'available']);
    }
    $carts = app(CartService::class);
    $carts->add($product, 2);
    $order = placeFor($user, $carts);
    $units = ProductUnit::where('order_id', $order->id);
    expect((clone $units)->where('status', 'reserved')->count())->toBe(2);
    foreach ([OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered] as $next) {
        $order = app(OrderService::class)->transition($order, $next);
    }
    expect($units->where('status', 'sold')->count())->toBe(2);
});

it('restores the coupon and redeemed rewards once even with stale cancellation requests', function () {
    $user = User::factory()->create(['reward_points' => 50]);
    $product = makeProduct();
    $coupon = Coupon::create(['code' => 'ONCE', 'type' => 'flat', 'value' => 100, 'used_count' => 0, 'is_active' => true]);
    $this->actingAs($user);
    $carts = app(CartService::class);
    $carts->add($product, 1);
    $carts->cart()->update(['coupon_code' => $coupon->code]);
    session(['redeem_points' => 10]);
    $order = placeFor($user, $carts);
    $stale = $order->fresh();
    expect($coupon->refresh()->used_count)->toBe(1)->and($user->refresh()->reward_points)->toBe(40);
    app(OrderService::class)->transition($order, OrderStatus::Cancelled);
    app(OrderService::class)->transition($stale, OrderStatus::Cancelled);
    expect($coupon->refresh()->used_count)->toBe(0)->and($user->refresh()->reward_points)->toBe(50)
        ->and($product->refresh()->stock_qty)->toBe(2);
});
