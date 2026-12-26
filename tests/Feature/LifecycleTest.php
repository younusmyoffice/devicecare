<?php

use App\Enums\CertificateType;
use App\Enums\InventoryStage;
use App\Enums\OrderStatus;
use App\Enums\PayoutMethod;
use App\Enums\RepairStatus;
use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\Product;
use App\Models\ScrapItem;
use App\Models\Service;
use App\Models\User;
use App\Services\BuybackPricingService;
use App\Services\BuybackService;
use App\Services\CartService;
use App\Services\CertificateService;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\RepairService;
use App\Services\ScrapService;

beforeEach(function () {
    $this->seed();
});

it('runs a repair job from booking to completed', function () {
    $repairs = app(RepairService::class);
    $category = DeviceCategory::active()->firstOrFail();
    $brand = Brand::active()->firstOrFail();
    $service = Service::active()->firstOrFail();
    $city = City::active()->firstOrFail();
    $technician = User::role('technician')->firstOrFail();

    $job = $repairs->book([
        'device_category_id' => $category->id,
        'brand_id' => $brand->id,
        'service_ids' => [$service->id],
        'service_mode' => 'doorstep',
        'address_snapshot' => ['line1' => '12 MG Road', 'pincode' => '560001'],
        'pincode' => '560001',
        'city_id' => $city->id,
    ]);

    expect($job->status)->toBe(RepairStatus::Booked);

    expect($job->technician_id)->toBeNull();
    $repairs->assignTechnician($job, $technician);
    expect($job->fresh()->technician_id)->toBe($technician->id);
    $repairs->transition($job, RepairStatus::PickedUp);
    $repairs->transition($job, RepairStatus::Diagnosed);
    $repairs->sendQuote($job, 450000, [], 'Display cable replaced');

    expect($job->fresh()->status)->toBe(RepairStatus::QuoteSent);

    expect($job->fresh()->approved_at)->toBeNull();
    $repairs->approveQuote($job->fresh());
    expect($job->fresh()->status)->toBe(RepairStatus::Approved);

    foreach ([RepairStatus::InProgress, RepairStatus::QualityCheck, RepairStatus::Ready, RepairStatus::Delivered, RepairStatus::Completed] as $status) {
        $repairs->transition($job->fresh(), $status);
    }

    $job = $job->fresh();

    expect($job->status)->toBe(RepairStatus::Completed);
    expect($job->approved_at)->not->toBeNull();
    expect($job->warranty_until?->toDateString())->toBe($job->warranty_days
        ? $job->completed_at->copy()->addDays($job->warranty_days)->toDateString()
        : null);
    expect($job->statusLogs()->count())->toBeGreaterThan(5);
});

it('completes an online and a cash-on-delivery order', function () {
    $orders = app(OrderService::class);
    $carts = app(CartService::class);
    $user = User::factory()->create();
    $product = Product::active()->firstOrFail();
    $product->update(['price' => 1500000, 'stock_qty' => 5]);

    $this->actingAs($user);
    $carts->add($product, 1);
    expect($carts->cart()->items()->sole()->price)->toBe(1500000);
    expect($product->fresh()->stock_qty)->toBe(5);

    $online = $orders->place($user, $carts->cart(), [
        'payment_method' => 'razorpay',
        'customer_phone' => '9876500030',
        'shipping_address' => ['line1' => '1 Test Road', 'pincode' => '560001', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'phone' => $user->phone],
    ]);

    expect($product->fresh()->stock_qty)->toBe(4);
    $orders->createOnlinePayment($online);
    $orders->markPaid($online, 'pay_test_123', ['source' => 'test']);

    $online = $online->fresh();
    expect($online->payment_status->value)->toBe('paid');
    expect($online->status)->toBe(OrderStatus::Confirmed);

    $orders->transition($online, OrderStatus::Packed, $user, 'Packed');
    $orders->transition($online, OrderStatus::Shipped, $user, 'Shipped');
    $orders->transition($online, OrderStatus::Delivered, $user, 'Delivered');

    expect($online->fresh()->status)->toBe(OrderStatus::Delivered);
    $invoice = app(InvoiceService::class)->forOrder($online->fresh());
    expect(app(InvoiceService::class)->forOrder($online->fresh())->id)->toBe($invoice->id);
    expect($online->invoices()->count())->toBe(1);

    $carts->add($product->fresh(), 1);

    $cod = $orders->place($user, $carts->cart(), [
        'payment_method' => 'cod',
        'customer_phone' => '9876500031',
        'shipping_address' => ['line1' => '1 Test Road', 'pincode' => '560001', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'phone' => $user->phone],
    ]);

    $orders->transition($cod, OrderStatus::Confirmed, $user, 'COD confirmed');
    $orders->transition($cod, OrderStatus::Packed, $user, 'Packed');
    $orders->transition($cod, OrderStatus::Shipped, $user, 'Shipped');
    $orders->transition($cod, OrderStatus::Delivered, $user, 'Delivered');

    $cod = $cod->fresh();
    expect($cod->status)->toBe(OrderStatus::Delivered);
    expect(Order::where('code', $cod->code)->exists())->toBeTrue();
    expect($product->fresh()->stock_qty)->toBe(3);
});

it('takes a buyback from request to a listed product', function () {
    $buyback = app(BuybackService::class);
    $inventory = app(InventoryService::class);
    $model = DeviceModel::whereHas('buybackPrices', fn ($q) => $q->where('is_active', true))->firstOrFail();
    $agent = User::role('pickup_agent')->firstOrFail();

    $request = $buyback->createRequest([
        'device_model_id' => $model->id,
        'answers' => [],
        'seller_name' => 'Lifecycle Seller',
        'seller_phone' => '9876500021',
        'pincode' => '560001',
    ]);

    $estimate = app(BuybackPricingService::class)->estimate($model, []);
    expect($request->estimated_price)->toBe($estimate['base'])->toBeGreaterThanOrEqual($estimate['floor']);
    $buyback->assignAgent($request, $agent);
    $buyback->submitInspection($request->fresh(), 1200000, ['screen' => 'good'], 'Minor scratches');

    expect($request->fresh()->status->value)->toBe('offer_final');

    $buyback->acceptOffer($request->fresh());
    $buyback->pay($request->fresh(), PayoutMethod::Upi, 'UPI-REF-1', $agent);

    $request = $request->fresh();
    expect($request->status->value)->toBe('paid');
    expect($request->payout_reference)->toBe('UPI-REF-1');

    $unit = $inventory->acquireFromBuyback($request);
    $inventory->transition($unit, InventoryStage::Testing);
    $inventory->transition($unit->fresh(), InventoryStage::Refurbishing);
    $inventory->transition($unit->fresh(), InventoryStage::Qc);
    $inventory->addRefurbCost($unit->fresh(), 250000);

    $product = $inventory->listForSale($unit->fresh(), [
        'title' => 'Refurbished '.$model->name,
        'price' => 4500000,
        'mrp' => 6500000,
        'stock_qty' => 1,
    ]);

    expect($product->exists)->toBeTrue();
    expect($unit->fresh()->stage)->toBe(InventoryStage::Listed);
});

it('pays a household scrap pickup and issues a certificate', function () {
    $scrap = app(ScrapService::class);
    $city = City::active()->firstOrFail();
    $item = ScrapItem::where('is_active', true)->firstOrFail();
    $agent = User::role('pickup_agent')->firstOrFail();

    $pickup = $scrap->createPickup([
        'city_id' => $city->id,
        'customer_name' => 'Lifecycle Scrap',
        'customer_phone' => '9876500022',
        'address_snapshot' => ['line1' => '9 Church Street', 'pincode' => '560001'],
        'pincode' => '560001',
    ], [$item->id => 3]);

    $scrap->assignAgent($pickup, $agent);
    expect($pickup->fresh()->agent_id)->toBe($agent->id);
    $weighed = [];

    foreach ($pickup->items as $pickupItem) {
        $weighed[$pickupItem->id] = ['qty' => 2.5];
    }

    $scrap->recordWeighing($pickup->fresh('items'), $weighed, $agent);
    $scrap->pay($pickup->fresh(), PayoutMethod::Cash, null, $agent);

    $pickup = $pickup->fresh();
    expect($pickup->status->value)->toBe('paid');
    expect($pickup->final_amount)->toBeGreaterThan(0);
    expect((int) $pickup->items()->sum('amount'))->toBe($pickup->final_amount);

    $certificate = app(CertificateService::class)->issue($pickup, CertificateType::Recycling, ['SN-1', 'SN-2'], 2.5);

    expect($certificate->number)->toBeString();
    expect($certificate->file_path)->not->toBeNull();
    $this->get('/verify/'.$certificate->number)->assertOk();
});

it('creates a business quote and returns a quotation', function () {
    $scrap = app(ScrapService::class);
    $city = City::active()->firstOrFail();

    $quote = $scrap->createBusinessQuote([
        'type' => 'bulk_ewaste',
        'company_name' => 'Acme Offices',
        'contact_name' => 'Ops Lead',
        'phone' => '9876500023',
        'email' => 'ops@acme.test',
        'city_id' => $city->id,
        'details' => ['laptops' => 40, 'monitors' => 20],
    ]);

    expect($quote->code)->toStartWith('QTE-');
    expect($quote->company_name)->toBe('Acme Offices');
});
