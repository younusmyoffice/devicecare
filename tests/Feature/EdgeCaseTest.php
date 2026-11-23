<?php

use App\Enums\RepairStatus;
use App\Enums\ScrapStatus;
use App\Models\Brand;
use App\Models\BuybackBasePrice;
use App\Models\BuybackQuestion;
use App\Models\BuybackQuestionOption;
use App\Models\City;
use App\Models\Coupon;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\RepairJob;
use App\Models\ScrapItem;
use App\Models\ScrapPickup;
use App\Models\ScrapRate;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\BuybackPricingService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\RepairService;
use App\Services\ScrapService;
use App\Services\ServiceabilityService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
});

function edgeProduct(array $attributes = []): Product
{
    static $i = 0;
    $i++;

    $category = DeviceCategory::firstOrCreate(['slug' => 'laptop'], ['name' => 'Laptop', 'is_active' => true]);
    $brand = Brand::firstOrCreate(['slug' => 'edge-brand'], ['name' => 'Edge', 'is_active' => true]);
    $model = DeviceModel::create([
        'category_id' => $category->id, 'brand_id' => $brand->id,
        'name' => 'Edge '.$i, 'slug' => 'edge-'.$i, 'is_active' => true,
    ]);

    return Product::create(array_merge([
        'slug' => 'edge-product-'.$i, 'title' => 'Edge Product '.$i, 'brand_id' => $brand->id,
        'device_model_id' => $model->id, 'condition_type' => 'refurbished', 'grade' => 'a',
        'cpu' => 'i5', 'ram' => '8GB', 'storage' => '256GB', 'storage_type' => 'SSD',
        'price' => 3000000, 'mrp' => 5000000, 'stock_qty' => 5, 'is_active' => true,
        'warranty_months' => 6,
    ], $attributes));
}

function edgeDeviceModel(): DeviceModel
{
    static $i = 0;
    $i++;

    $category = DeviceCategory::firstOrCreate(['slug' => 'laptop'], ['name' => 'Laptop', 'is_active' => true]);
    $brand = Brand::firstOrCreate(['slug' => 'edge-brand'], ['name' => 'Edge', 'is_active' => true]);

    return DeviceModel::create([
        'category_id' => $category->id, 'brand_id' => $brand->id,
        'name' => 'Buyback Edge '.$i, 'slug' => 'buyback-edge-'.$i, 'is_active' => true,
    ]);
}

function sampleAddress(): array
{
    return ['name' => 'Test User', 'phone' => '9876543210', 'line1' => '1 Test Road', 'pincode' => '560038', 'city' => 'Bengaluru'];
}

it('rejects a booking when the slot is at capacity', function () {
    $city = City::active()->firstOrFail();
    $slot = TimeSlot::create([
        'city_id' => $city->id, 'service_type' => 'repair', 'day_of_week' => null,
        'start_time' => '09:00', 'end_time' => '11:00', 'capacity' => 1, 'is_active' => true,
    ]);

    RepairJob::create([
        'code' => 'RPR-CAP1', 'slot_date' => now()->addDay()->toDateString(), 'time_slot_id' => $slot->id,
        'status' => RepairStatus::Booked, 'inspection_fee' => 0, 'warranty_days' => 90,
    ]);

    expect(fn () => app(RepairService::class)->book([
        'slot_date' => now()->addDay()->toDateString(),
        'time_slot_id' => $slot->id,
        'city_id' => $city->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'address_snapshot' => sampleAddress(),
    ]))->toThrow(ValidationException::class);
});

it('releases a cancelled booking slot', function () {
    $city = City::active()->firstOrFail();
    $slot = TimeSlot::create([
        'city_id' => $city->id, 'service_type' => 'repair', 'day_of_week' => null,
        'start_time' => '09:00', 'end_time' => '11:00', 'capacity' => 1, 'is_active' => true,
    ]);

    RepairJob::create([
        'code' => 'RPR-CAP2', 'slot_date' => now()->addDay()->toDateString(), 'time_slot_id' => $slot->id,
        'status' => RepairStatus::Cancelled, 'inspection_fee' => 0, 'warranty_days' => 90,
    ]);

    $job = app(RepairService::class)->book([
        'slot_date' => now()->addDay()->toDateString(),
        'time_slot_id' => $slot->id,
        'city_id' => $city->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'address_snapshot' => sampleAddress(),
    ]);

    expect($job->status)->toBe(RepairStatus::Booked);
});

it('reports an unserviceable pincode', function () {
    expect(app(ServiceabilityService::class)->check('000000'))->toBeFalse();
});

it('reports a serviceable pincode', function () {
    $pincode = Pincode::where('repair_doorstep', true)->value('pincode');

    expect(app(ServiceabilityService::class)->check((string) $pincode))->toBeTrue();
});

it('rejects a repair quote', function () {
    $repairs = app(RepairService::class);
    $job = $repairs->book([
        'city_id' => City::active()->firstOrFail()->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'address_snapshot' => sampleAddress(),
    ]);

    $repairs->transition($job, RepairStatus::Diagnosed);
    $repairs->sendQuote($job->fresh(), 250000, [], 'Battery replacement');
    $repairs->rejectQuote($job->fresh(), 'Too expensive');

    expect($job->fresh()->status)->toBe(RepairStatus::Rejected);
});

it('cancels a repair before work starts', function () {
    $repairs = app(RepairService::class);
    $job = $repairs->book([
        'city_id' => City::active()->firstOrFail()->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'address_snapshot' => sampleAddress(),
    ]);

    $repairs->transition($job, RepairStatus::Cancelled, null, 'Customer changed mind');

    expect($job->fresh()->status)->toBe(RepairStatus::Cancelled);
});

it('refuses to complete a cancelled repair', function () {
    $repairs = app(RepairService::class);
    $job = $repairs->book([
        'city_id' => City::active()->firstOrFail()->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'address_snapshot' => sampleAddress(),
    ]);

    $repairs->transition($job, RepairStatus::Cancelled);

    expect(fn () => $repairs->transition($job->fresh(), RepairStatus::Completed))
        ->toThrow(ValidationException::class);
});

it('blocks cash on delivery above the configured limit', function () {
    config(['brand.cod_max_amount' => 100]);

    $user = User::factory()->create();
    $this->actingAs($user);
    app(CartService::class)->add(edgeProduct(), 1);

    expect(fn () => app(OrderService::class)->place($user, app(CartService::class)->cart(), [
        'shipping_address' => sampleAddress(), 'customer_name' => $user->name,
        'customer_phone' => $user->phone, 'payment_method' => 'cod',
    ]))->toThrow(ValidationException::class);
});

it('rejects an empty cart', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    expect(fn () => app(OrderService::class)->place($user, app(CartService::class)->cart(), [
        'shipping_address' => sampleAddress(), 'customer_phone' => '9876543210', 'payment_method' => 'cod',
    ]))->toThrow(ValidationException::class);
});

it('rejects a product without available stock', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $product = edgeProduct(['stock_qty' => 1]);
    $carts = app(CartService::class);
    $carts->add($product, 1);
    $product->update(['stock_qty' => 0]);

    expect(fn () => app(OrderService::class)->place($user, $carts->cart(), [
        'shipping_address' => sampleAddress(), 'customer_phone' => '9876543210', 'payment_method' => 'cod',
    ]))->toThrow(ValidationException::class);
});

it('never assigns the same unit to two orders', function () {
    $product = edgeProduct(['stock_qty' => 2]);
    ProductUnit::create(['product_id' => $product->id, 'serial_no' => 'SN-A', 'status' => 'available']);
    ProductUnit::create(['product_id' => $product->id, 'serial_no' => 'SN-B', 'status' => 'available']);

    $orders = app(OrderService::class);
    $carts = app(CartService::class);

    $first = User::factory()->create();
    $this->actingAs($first);
    $carts->add($product, 1);
    $firstOrder = $orders->place($first, $carts->cart(), [
        'shipping_address' => sampleAddress(), 'customer_phone' => '9876543210', 'payment_method' => 'cod',
    ]);

    $second = User::factory()->create();
    $this->actingAs($second);
    $carts->add($product->fresh(), 1);
    $secondOrder = $orders->place($second, $carts->cart(), [
        'shipping_address' => sampleAddress(), 'customer_phone' => '9876543210', 'payment_method' => 'cod',
    ]);

    expect($firstOrder->items->first()->product_unit_id)
        ->not->toBe($secondOrder->items->first()->product_unit_id);
});

it('rejects an expired coupon', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(CartService::class)->add(edgeProduct(), 1);

    Coupon::create([
        'code' => 'OLD10', 'type' => 'percent', 'value' => 10, 'min_order' => 0,
        'is_active' => true, 'valid_to' => now()->subDay(),
    ]);

    expect(fn () => app(CartService::class)->applyCoupon('OLD10'))
        ->toThrow(ValidationException::class);
});

it('rejects a coupon that reached its usage limit', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(CartService::class)->add(edgeProduct(), 1);

    Coupon::create([
        'code' => 'USED', 'type' => 'fixed', 'value' => 10000, 'min_order' => 0,
        'is_active' => true, 'usage_limit' => 1, 'used_count' => 1,
    ]);

    expect(fn () => app(CartService::class)->applyCoupon('USED'))
        ->toThrow(ValidationException::class);
});

it('never estimates a buyback below the floor price', function () {
    $model = edgeDeviceModel();
    BuybackBasePrice::create([
        'device_model_id' => $model->id, 'variant' => 'default',
        'base_price' => 600000, 'floor_price' => 500000,
    ]);

    $question = BuybackQuestion::create([
        'category_id' => $model->category_id, 'key' => 'edge_condition', 'question' => 'Condition?',
        'type' => 'select', 'sort_order' => 1, 'is_active' => true,
    ]);
    $option = BuybackQuestionOption::create([
        'buyback_question_id' => $question->id, 'label' => 'Broken',
        'deduction_type' => 'percent', 'deduction_value' => 80,
    ]);

    $estimate = app(BuybackPricingService::class)->estimate($model, ['variant' => 'default', 'edge_condition' => $option->id]);

    expect($estimate['estimate'])->toBe(500000);
});

it('returns zero when a model has no buyback base price', function () {
    $estimate = app(BuybackPricingService::class)->estimate(edgeDeviceModel(), ['variant' => 'missing']);

    expect($estimate['estimate'])->toBe(0);
});

it('returns zero when a city has no scrap rate', function () {
    $item = ScrapItem::where('is_active', true)->firstOrFail();
    $city = City::active()->firstOrFail();

    ScrapRate::where('scrap_item_id', $item->id)->delete();

    expect(app(ScrapService::class)->currentRate($item->id, $city->id))->toBe(0);
});

it('returns zero when no scrap rate exists at all', function () {
    $item = ScrapItem::where('is_active', true)->firstOrFail();

    ScrapRate::where('scrap_item_id', $item->id)->delete();

    expect(app(ScrapService::class)->currentRate($item->id, null))->toBe(0);
});

it('counts a scrap pickup against the shared slot capacity', function () {
    $city = City::active()->firstOrFail();
    $slot = TimeSlot::create([
        'city_id' => $city->id, 'service_type' => 'scrap', 'day_of_week' => null,
        'start_time' => '09:00', 'end_time' => '11:00', 'capacity' => 1, 'is_active' => true,
    ]);

    ScrapPickup::create([
        'code' => 'SCR-CAP1', 'type' => 'household', 'slot_date' => now()->addDay()->toDateString(),
        'time_slot_id' => $slot->id, 'status' => ScrapStatus::Requested,
        'customer_name' => 'A', 'customer_phone' => '9876543210',
    ]);

    expect(fn () => app(ScrapService::class)->createPickup([
        'slot_date' => now()->addDay()->toDateString(),
        'time_slot_id' => $slot->id,
        'city_id' => $city->id,
        'customer_name' => 'B',
        'customer_phone' => '9876543211',
    ], []))->toThrow(ValidationException::class);
});
