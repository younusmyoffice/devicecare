<?php

use App\Livewire\Repair\BookingWizard;
use App\Models\AiConversation;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Ai\Tools\RepairPriceEstimate;
use App\Services\Ai\Tools\SearchHelp;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

function seedCatalogue(): void
{
    Artisan::call('app:seed-repair-catalogue');
}

function catalogueLocation(): array
{
    $city = City::create([
        'name' => 'Bengaluru',
        'slug' => 'bengaluru',
        'state' => 'Karnataka',
        'is_active' => true,
        'sort_order' => 0,
    ]);
    $pincode = Pincode::create([
        'city_id' => $city->id,
        'pincode' => '560001',
        'repair_doorstep' => false,
        'pickup_drop' => true,
        'scrap_pickup' => false,
        'buyback' => false,
        'delivery' => false,
        'is_active' => true,
    ]);
    $slot = TimeSlot::create([
        'city_id' => $city->id,
        'service_type' => 'repair',
        'start_time' => '10:00',
        'end_time' => '12:00',
        'capacity' => 10,
        'is_active' => true,
    ]);

    return [$city, $pincode, $slot];
}

it('creates the repair-only catalogue without demo data', function () {
    seedCatalogue();

    expect(DeviceCategory::active()->pluck('name')->sort()->values()->all())
        ->toBe(['Desktop / All-in-One', 'Laptop', 'MacBook'])
        ->and(DeviceCategory::whereIn('slug', ['mobile', 'tablet'])->exists())->toBeFalse()
        ->and(DeviceModel::count())->toBe(83)
        ->and(Service::count())->toBe(53)
        ->and(ServicePrice::whereNull('device_model_id')->whereNull('city_id')->count())->toBe(53)
        ->and(Service::where('slug', 'laptop-free-diagnosis')->sole()->base_price)->toBe(0)
        ->and(Service::where('slug', 'laptop-screen-replacement')->sole()->turnaround)->toBe('1–2 days')
        ->and(User::count())->toBe(0)
        ->and(Order::count())->toBe(0)
        ->and(Product::count())->toBe(0)
        ->and(RepairJob::count())->toBe(0);

    expect(DeviceModel::whereHas('brand', fn ($query) => $query->where('slug', 'hp'))->pluck('name')->all())
        ->toContain('Other HP laptop')
        ->toContain('Other HP desktop');
});

it('does not write anything during a dry run', function () {
    Artisan::call('app:seed-repair-catalogue', ['--dry-run' => true]);

    expect(DeviceCategory::count())->toBe(0)
        ->and(DeviceModel::count())->toBe(0)
        ->and(Service::count())->toBe(0)
        ->and(ServicePrice::count())->toBe(0);
});

it('is idempotent and preserves owner edits unless prices are refreshed', function () {
    seedCatalogue();
    $service = Service::where('slug', 'laptop-screen-replacement')->sole();
    $service->update(['name' => 'Owner edited screen service', 'base_price' => 1]);
    ServicePrice::where('service_id', $service->id)->update(['min_price' => 1, 'max_price' => 2]);

    seedCatalogue();

    expect(DeviceModel::count())->toBe(83)
        ->and(Service::count())->toBe(53)
        ->and($service->fresh()->name)->toBe('Owner edited screen service')
        ->and($service->fresh()->base_price)->toBe(1);

    Artisan::call('app:seed-repair-catalogue', ['--update-prices' => true]);

    expect($service->fresh()->name)->toBe('Owner edited screen service')
        ->and($service->fresh()->base_price)->toBe(350000)
        ->and(ServicePrice::where('service_id', $service->id)->whereNull('device_model_id')->whereNull('city_id')->sole()->min_price)->toBe(350000);
});

it('books shop visits for laptop, MacBook and desktop without an address', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.mobile_repair' => false,
        'features.doorstep_repair' => false,
    ]);
    seedCatalogue();
    [, , $slot] = catalogueLocation();

    $phones = ['9888800221', '9888800222', '9888800223'];

    foreach (['laptop', 'macbook', 'desktop'] as $index => $categorySlug) {
        $category = DeviceCategory::where('slug', $categorySlug)->sole();
        $model = DeviceModel::where('category_id', $category->id)->with('brand')->firstOrFail();
        $service = Service::where('category_id', $category->id)->where('base_price', '>', 0)->firstOrFail();

        $page = Livewire::test(BookingWizard::class)
            ->call('selectCategory', $category->id)
            ->call('selectBrand', $model->brand_id)
            ->call('selectModel', $model->id)
            ->call('confirmModel')
            ->call('toggleService', $service->id)
            ->call('continueToMode')
            ->set('serviceMode', 'walk_in')
            ->call('continueToAddress')
            ->assertSet('step', 6)
            ->call('continueToSlot')
            ->assertSet('step', 7)
            ->set('slotDate', now()->addDay()->toDateString())
            ->set('timeSlotId', $slot->id)
            ->call('continueToVerify')
            ->set('name', 'Catalogue buyer')
            ->set('phone', $phones[$index])
            ->call('sendOtp')
            ->set('otp', '123456')
            ->call('book')
            ->assertSet('step', 9);

        $job = RepairJob::where('code', $page->get('bookingCode'))->sole();

        expect($job->service_mode->value)->toBe('walk_in')
            ->and($job->address_id)->toBeNull()
            ->and($job->pincode)->toBeNull()
            ->and($job->device_category_id)->toBe($category->id)
            ->and($job->services()->count())->toBe(1);
    }
});

it('requires pickup serviceability and address for pickup and drop', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.doorstep_repair' => false,
    ]);
    seedCatalogue();
    [, , $slot] = catalogueLocation();

    $model = DeviceModel::whereHas('category', fn ($query) => $query->where('slug', 'laptop'))->with('brand')->firstOrFail();
    $service = Service::where('category_id', $model->category_id)->where('base_price', '>', 0)->firstOrFail();

    Livewire::test(BookingWizard::class)
        ->call('selectCategory', $model->category_id)
        ->call('selectBrand', $model->brand_id)
        ->call('selectModel', $model->id)
        ->call('confirmModel')
        ->call('toggleService', $service->id)
        ->call('continueToMode')
        ->set('serviceMode', 'pickup_drop')
        ->call('continueToAddress')
        ->call('continueToSlot')
        ->assertHasErrors('pincode')
        ->set('pincode', '560001')
        ->call('checkPincode')
        ->assertSet('serviceable', true)
        ->set('addressLine1', '12 MG Road')
        ->call('continueToSlot')
        ->assertSet('step', 7)
        ->set('slotDate', now()->addDay()->toDateString())
        ->set('timeSlotId', $slot->id)
        ->call('continueToVerify')
        ->set('name', 'Pickup buyer')
        ->set('phone', '9888800224')
        ->call('sendOtp')
        ->set('otp', '123456')
        ->call('book')
        ->assertSet('step', 9);

    $job = RepairJob::latest('id')->sole();
    expect($job->service_mode->value)->toBe('pickup_drop')
        ->and($job->pincode)->toBe('560001')
        ->and($job->address_id)->not->toBeNull();
});

it('rejects doorstep bookings and hides doorstep wording when the flag is off', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.doorstep_repair' => false,
    ]);
    seedCatalogue();
    [$city] = catalogueLocation();

    $model = DeviceModel::with('brand')->firstOrFail();
    $service = Service::where('category_id', $model->category_id)->firstOrFail();

    $this->postJson('/api/v1/repair/bookings', [
        'device_category_id' => $model->category_id,
        'brand_id' => $model->brand_id,
        'service_ids' => [$service->id],
        'service_mode' => 'doorstep',
        'customer_name' => 'Doorstep test',
        'customer_phone' => '9888800225',
        'address' => ['line1' => '12 MG Road', 'city_id' => $city->id, 'pincode' => '560001'],
    ])->assertStatus(422)->assertJsonValidationErrors('service_mode');

    $this->get('/repair')->assertOk()->assertDontSee('doorstep', false);
    $this->get('/repair/book')->assertOk()->assertDontSee('doorstep', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee('/repair/laptop', false);
});

it('serves price estimates and help searches from the seeded catalogue', function () {
    config(['features.repairs' => true, 'features.mobile_repair' => false, 'features.doorstep_repair' => false]);
    seedCatalogue();
    [$city] = catalogueLocation();

    $model = DeviceModel::whereHas('category', fn ($query) => $query->where('slug', 'laptop'))->firstOrFail();
    $service = Service::where('slug', 'laptop-screen-replacement')->sole();

    $price = app(RepairPriceEstimate::class)->execute(new AiConversation, [
        'model' => $model->slug,
        'service' => $service->slug,
        'city' => $city->slug,
    ]);

    expect($price['range_paise'])->toBe(['min' => 350000, 'max' => 950000]);

    $help = app(SearchHelp::class)->execute(new AiConversation, ['query' => 'screen']);

    expect(collect($help['services'])->pluck('slug'))->toContain('laptop-screen-replacement');
});
