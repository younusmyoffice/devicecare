<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== (getenv('MDS_ISOLATED') === '1' ? 'mydeviceservice_e2e' : 'devicecare_e2e') || ! app()->environment('testing')) {
    throw new RuntimeException('Only the isolated browser-test database can hold these fixtures.');
}

// The full-service admin journey refunds the seeded order. Grant exactly
// that limit here, without changing any application or launch defaults.
if (($argv[1] ?? '') === '--seeded-refund') {
    $order = Order::where('razorpay_order_id', 'like', 'order_demo_%')->firstOrFail();
    Setting::set('authority.admin.refund_limit', (int) $order->total, 'authority', 'integer');

    exit(0);
}

Setting::set('authority.admin.refund_limit', 10000, 'authority', 'integer');
$buyer = User::where('phone', '9000000004')->firstOrFail();
$fixtures = DB::transaction(function () use ($buyer) {
    $pending = Order::factory()->for($buyer)->create([
        'payment_method' => 'cashfree', 'payment_gateway' => 'cashfree',
        'gateway_order_id' => 'cf_e2e_pending_'.$buyer->id, 'total' => 10000,
    ]);
    $pending->payments()->create(['method' => 'cashfree', 'gateway' => 'cashfree', 'gateway_order_id' => $pending->gateway_order_id, 'amount' => 10000, 'status' => 'pending']);
    $cancel = Order::factory()->for($buyer)->create([
        'payment_method' => 'cashfree', 'payment_gateway' => 'cashfree',
        'gateway_order_id' => 'cf_e2e_cancel_'.$buyer->id, 'total' => 10000,
    ]);
    $cancel->payments()->create(['method' => 'cashfree', 'gateway' => 'cashfree', 'gateway_order_id' => $cancel->gateway_order_id, 'amount' => 10000, 'status' => 'pending']);
    $delivered = Order::factory()->delivered()->for($buyer)->create(['payment_method' => 'razorpay', 'total' => 10000]);
    $delivered->payments()->create(['method' => 'razorpay', 'gateway' => 'razorpay', 'gateway_id' => 'pay_browser_'.$delivered->id, 'amount' => 10000, 'status' => 'paid']);
    $product = Product::factory()->create();
    $delivered->items()->create(['product_id' => $product->id, 'title' => 'Browser return unit', 'qty' => 1, 'price' => 10000, 'total' => 10000]);
    $quote = RepairJob::factory()->quoted()->for($buyer)->create();
    $repair = RepairJob::factory()->delivered()->for($buyer)->create();

    return [
        'pending' => $pending->code, 'pendingGateway' => $pending->gateway_order_id,
        'cancel' => $cancel->code,
        'delivered' => $delivered->code, 'quote' => route('repair.quote.show', [$quote->code, $quote->approval_token], false), 'warranty' => $repair->code,
    ];
});
echo json_encode($fixtures, JSON_THROW_ON_ERROR);
