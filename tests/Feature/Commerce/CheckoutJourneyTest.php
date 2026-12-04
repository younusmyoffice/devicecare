<?php

use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Livewire\Livewire;

it('places a cart using the selected address and records the correct payment state', function (string $method, bool $saved) {
    $this->seed();
    $buyer = User::factory()->create(['phone' => '9876501234']);
    $this->actingAs($buyer);
    Livewire::test(CheckoutPage::class)->assertRedirect(route('cart.index'));
    if ($saved) {
        Address::factory()->for($buyer)->create(['line1' => 'Unit 10', 'is_default' => true]);
    }
    $product = Product::factory()->create(['price' => 120000, 'stock_qty' => 3]);
    app(CartService::class)->add($product, 2);
    $page = Livewire::test(CheckoutPage::class)->assertSet('useNewAddress', ! $saved)->set('paymentMethod', $method);
    if (! $saved) {
        $page->call('placeOrder')->assertHasErrors(['line1', 'pincode']);
        $page->set('line1', 'Unit 10')->set('pincode', '560038');
    }
    $page->call('placeOrder')->assertHasNoErrors();
    $order = Order::whereBelongsTo($buyer)->sole();
    $page->assertRedirect(route('orders.thank-you', $order->code));
    expect($order->shipping_address['line1'])->toBe('Unit 10')
        ->and($order->payment_status->value)->toBe($method === 'cod' ? 'pending' : 'paid')
        ->and($order->items()->sole()->qty)->toBe(2)
        ->and($product->fresh()->stock_qty)->toBe(1);
})->with([['cod', true], ['razorpay', false]]);

it('updates basket quantities, coupon and reward redemption before removing a line', function () {
    $this->actingAs(User::factory()->create(['reward_points' => 20]));
    $product = Product::factory()->create();
    $cart = app(CartService::class)->add($product);
    $item = $cart->items()->sole();
    $coupon = Coupon::factory()->create();
    $page = Livewire::test(CartPage::class)->call('add', $item->id);
    expect($item->fresh()->qty)->toBe(2);
    $page->call('removeOne', $item->id)->set('coupon', 'UNKNOWN')->call('applyCoupon')->assertHasErrors('coupon');
    $page->set('coupon', $coupon->code)->call('applyCoupon')->assertHasNoErrors();
    expect($cart->fresh()->coupon_code)->toBe($coupon->code)->and($item->fresh()->qty)->toBe(1);
    $page->call('removeCoupon')->set('points', 10)->call('applyPoints');
    expect(session('redeem_points'))->toBe(10);
    $page->call('removePoints')->call('remove', $item->id);
    expect(session('redeem_points'))->toBeNull()->and($cart->items()->count())->toBe(0)->and($cart->fresh()->coupon_code)->toBeNull();
});
