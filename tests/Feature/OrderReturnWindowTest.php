<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Services\OrderService;
use Laravel\Sanctum\Sanctum;

it('enforces the delivery return window in web and API', function (string $channel) {
    $order = Order::factory()->delivered()->create(['delivered_at' => now()->subDays(8)]);
    if ($channel === 'web') {
        $this->actingAs($order->user)->post(route('account.orders.return', $order))->assertSessionHasErrors('return');
    } else {
        Sanctum::actingAs($order->user);
        $this->postJson('/api/v1/orders/'.$order->code.'/return')->assertUnprocessable()->assertJsonValidationErrors('return');
    }
    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
})->with(['web', 'api']);

it('restocks only inspected units and issues one credit note per settled refund', function () {
    $order = Order::factory()->delivered()->create(['payment_method' => 'razorpay', 'total' => 10000]);
    $product = Product::factory()->create(['stock_qty' => 0]);
    $line = $order->items()->create(['product_id' => $product->id, 'title' => 'Laptop', 'qty' => 2, 'price' => 5000, 'total' => 10000, 'tax' => 0]);
    $units = [];
    foreach (['TEST-A', 'TEST-B'] as $serial) {
        $units[] = ProductUnit::create(['product_id' => $product->id, 'order_id' => $order->id, 'serial_no' => $serial, 'status' => 'sold'])->id;
    }
    $invoice = $order->invoices()->create(['number' => 'INV-TEST', 'customer_name' => 'Tester', 'total' => 10000, 'taxable_amount' => 10000, 'issued_at' => now()]);
    $order->payments()->create(['gateway_id' => 'pay_return', 'gateway' => 'razorpay', 'method' => 'razorpay', 'amount' => 10000, 'status' => 'paid']);
    $service = app(OrderService::class);
    foreach ([OrderStatus::ReturnRequested, OrderStatus::ReturnApproved, OrderStatus::ReturnReceived] as $status) {
        $service->transition($order, $status);
    }
    $inspection = [$line->id => ['passed' => 1, 'unit_ids' => [$units[1]]]];
    $service->inspectReturn($order, $inspection);
    $service->inspectReturn($order, $inspection);
    expect($product->fresh()->stock_qty)->toBe(1)
        ->and(ProductUnit::findOrFail($units[1])->status)->toBe('available')
        ->and(ProductUnit::findOrFail($units[0])->status)->not->toBe('available');
    $key = (string) str()->uuid();
    $service->refund($order, 5000, $key);
    $service->refund($order, 5000, $key);
    $this->assertDatabaseHas('credit_notes', ['invoice_id' => $invoice->id, 'amount' => 5000]);
    $this->assertDatabaseCount('credit_notes', 1);
});
