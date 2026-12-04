<?php

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns a working invoice link to the owner of a paid order', function () {
    $order = Order::factory()->paid()->create();
    Sanctum::actingAs($order->user);
    $invoice = $this->getJson('/api/v1/orders/'.$order->code)->assertOk()->json('data.invoice_url');
    expect($invoice)->toBe(route('account.orders.invoice', $order->code));
    $this->actingAs($order->user)->get($invoice)->assertDownload();
});

it('prices API cart edits in paise and opens a payment for the final basket', function () {
    $buyer = User::factory()->create();
    Sanctum::actingAs($buyer);
    $product = Product::factory()->create(['price' => 450000, 'stock_qty' => 2]);
    $item = $this->postJson('/api/v1/cart/items', ['product_id' => $product->id])->assertCreated()->json('items.0.id');
    $path = '/api/v1/cart/items/'.$item;
    $this->patchJson($path, ['qty' => 3])->assertUnprocessable();
    $this->patchJson($path, ['qty' => 2])->assertOk()->assertJsonPath('items.0.line_total.paise', 900000);
    $coupon = Coupon::factory()->create(['type' => 'percent', 'value' => 10]);
    $this->postJson('/api/v1/cart/coupon', ['code' => 'missing'])->assertUnprocessable();
    $this->postJson('/api/v1/cart/coupon', ['code' => strtolower($coupon->code)])->assertOk()->assertJsonPath('totals.discount.paise', 90000);
    $this->deleteJson('/api/v1/cart/coupon')->assertOk()->assertJsonPath('totals.discount.paise', 0);
    $phone = '9888898765';
    $payload = ['payment_method' => 'razorpay', 'customer_name' => $buyer->name, 'customer_phone' => $phone,
        'shipping_address' => ['line1' => 'Shop 12', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560038', 'phone' => $phone]];
    $created = $this->postJson('/api/v1/orders', $payload)->assertCreated()->assertJsonPath('data.amounts.subtotal.paise', 900000);
    $order = Order::whereBelongsTo($buyer)->sole();
    $created->assertJsonPath('payment.amount.paise', $order->total)->assertJsonPath('payment.order_id', $order->gateway_order_id);
    $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.code', $order->code);
    $this->getJson('/api/v1/cart')->assertOk()->assertJsonCount(0, 'items');
    $this->postJson('/api/v1/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('cart');
});
