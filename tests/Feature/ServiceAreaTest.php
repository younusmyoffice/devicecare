<?php

use App\Enums\ServiceMode;
use App\Filament\Admin\Resources\RepairJobs\Pages\CreateRepairJob;
use App\Filament\Admin\Resources\RepairJobs\Pages\EditRepairJob;
use App\Livewire\Repair\BookingWizard;
use App\Models\Address;
use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Pincode;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\PickupArea;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function serviceAreaFixtures(): array
{
    $city = City::create([
        'name' => 'Bengaluru',
        'slug' => 'bengaluru',
        'state' => 'Karnataka',
        'is_active' => true,
        'sort_order' => 0,
    ]);

    $slot = TimeSlot::create([
        'city_id' => $city->id,
        'service_type' => 'repair',
        'start_time' => '10:00',
        'end_time' => '12:00',
        'capacity' => 10,
        'is_active' => true,
    ]);

    $category = DeviceCategory::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true, 'sort_order' => 0]);
    $brand = Brand::create(['name' => 'Dell', 'slug' => 'dell', 'is_active' => true, 'sort_order' => 0]);
    $model = DeviceModel::create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'XPS 13',
        'slug' => 'xps-13',
        'is_active' => true,
    ]);
    $service = Service::create([
        'category_id' => $category->id,
        'name' => 'Screen replacement',
        'slug' => 'screen-replacement',
        'base_price' => 500000,
        'warranty_days' => 90,
        'is_active' => true,
    ]);

    return [$city, $slot, $category, $brand, $model, $service];
}

function serviceAreaSetting(array $pincodes, bool $beyond = false, int $charge = 0): void
{
    Setting::set(PickupArea::PINCODES_KEY, $pincodes, 'service_area', 'json');
    Setting::set(PickupArea::BEYOND_CITY_KEY, $beyond, 'service_area', 'boolean');
    Setting::set(PickupArea::CHARGE_KEY, $charge, 'service_area', 'integer');
}

function startPickupBooking(): Testable
{
    [$city, $slot, $category, $brand, $model, $service] = serviceAreaFixtures();

    return Livewire::test(BookingWizard::class)
        ->call('selectCategory', $category->id)
        ->call('selectBrand', $brand->id)
        ->call('selectModel', $model->id)
        ->call('confirmModel')
        ->call('toggleService', $service->id)
        ->call('continueToMode')
        ->set('serviceMode', ServiceMode::PickupDrop->value)
        ->call('continueToAddress');
}

it('covers a city pincode that is in the pickup allowlist', function () {
    serviceAreaSetting([
        ['pincode' => '560005', 'place' => 'Frazer Town', 'beyond_city' => false],
    ]);

    expect(app(PickupArea::class)->covered('560005'))->toBeTrue()
        ->and(app(PickupArea::class)->covered('560999'))->toBeFalse();
});

it('keeps a pincode in the city pincode table covered for pickup', function () {
    [$city] = serviceAreaFixtures();

    Pincode::create([
        'city_id' => $city->id,
        'pincode' => '560038',
        'pickup_drop' => true,
        'is_active' => true,
    ]);

    expect(app(PickupArea::class)->covered('560038'))->toBeTrue();
});

it('offers pickup and drop only when the beyond-city switch is on', function () {
    serviceAreaSetting([
        ['pincode' => '562125', 'place' => 'Sarjapura', 'beyond_city' => true],
    ]);

    expect(app(PickupArea::class)->covered('562125'))->toBeFalse()
        ->and(app(PickupArea::class)->beyondCityEnabled())->toBeFalse();

    Setting::set(PickupArea::BEYOND_CITY_KEY, true, 'service_area', 'boolean');

    expect(app(PickupArea::class)->covered('562125'))->toBeTrue();
});

it('keeps a city pincode covered while the beyond-city switch is off', function () {
    serviceAreaSetting([
        ['pincode' => '560001', 'place' => 'MG Road', 'beyond_city' => false],
        ['pincode' => '562125', 'place' => 'Sarjapura', 'beyond_city' => true],
    ], beyond: false);

    expect(app(PickupArea::class)->covered('560001'))->toBeTrue()
        ->and(app(PickupArea::class)->covered('562125'))->toBeFalse();
});

it('switches an uncovered pickup booking to a shop visit with a polite message', function () {
    serviceAreaSetting([
        ['pincode' => '560001', 'place' => 'MG Road', 'beyond_city' => false],
    ]);

    startPickupBooking()
        ->set('pincode', '562999')
        ->set('addressLine1', '12 MG Road')
        ->call('checkPincode')
        ->assertSet('serviceMode', ServiceMode::WalkIn->value)
        ->assertSet('serviceable', false)
        ->assertSet('pickupNotice', fn ($notice) => str_contains((string) $notice, 'shop visit is open to every pincode'))
        ->assertSee('we do not offer pickup and drop in this pincode');
});

it('accepts a covered pickup booking and shows the charge before confirmation', function () {
    serviceAreaSetting([
        ['pincode' => '560005', 'place' => 'Frazer Town', 'beyond_city' => false],
    ], charge: 150);

    startPickupBooking()
        ->set('pincode', '560005')
        ->set('addressLine1', '12 Coles Road')
        ->call('checkPincode')
        ->assertSet('serviceable', true)
        ->assertSee('Pickup and drop charge:')
        ->assertSee('₹150')
        ->call('continueToSlot')
        ->assertSet('step', 7);
});

it('shows free pickup when the charge is zero', function () {
    serviceAreaSetting([
        ['pincode' => '560005', 'place' => 'Frazer Town', 'beyond_city' => false],
    ], charge: 0);

    startPickupBooking()
        ->set('pincode', '560005')
        ->set('addressLine1', '12 Coles Road')
        ->call('checkPincode')
        ->assertSee('Pickup and drop charge:')
        ->assertSee('Free');
});

it('refuses to book a pickup to an uncovered pincode straight from the wizard', function () {
    serviceAreaSetting([
        ['pincode' => '560005', 'place' => 'Frazer Town', 'beyond_city' => false],
    ]);

    startPickupBooking()
        ->set('pincode', '562999')
        ->set('addressLine1', '12 MG Road')
        ->call('book')
        ->assertHasErrors('serviceMode');
});

it('lets an uncovered pincode book a shop visit', function () {
    serviceAreaSetting([
        ['pincode' => '560005', 'place' => 'Frazer Town', 'beyond_city' => false],
    ]);

    startPickupBooking()
        ->set('pincode', '562999')
        ->set('addressLine1', '12 MG Road')
        ->call('checkPincode')
        ->assertSet('serviceMode', ServiceMode::WalkIn->value)
        ->call('continueToSlot')
        ->assertSet('step', 7);
});

it('prevents an old pincode record or a malformed setting from overriding the allowed area', function () {
    [$city] = serviceAreaFixtures();
    foreach (['635109', '110001', '560038', '562125'] as $pin) {
        Pincode::create(['city_id' => $city->id, 'pincode' => $pin, 'pickup_drop' => true, 'is_active' => true]);
    }
    serviceAreaSetting([
        ['pincode' => '635109', 'place' => 'Hosur', 'beyond_city' => false],
        ['pincode' => '562125', 'place' => 'Sarjapura', 'beyond_city' => false],
    ]);
    $area = app(PickupArea::class);
    foreach (['635109', '110001', '560038', '562125', '5600x05'] as $pin) {
        expect($area->covered($pin))->toBeFalse();
    }
    Setting::set(PickupArea::BEYOND_CITY_KEY, true, 'service_area', 'boolean');
    expect($area->covered('635109'))->toBeFalse()->and($area->covered('562125'))->toBeTrue();
});

it('seeds Bengaluru and nearby Karnataka separately and preserves manual changes', function () {
    $seeder = new DatabaseSeeder;
    $seeder->seedServiceArea();
    $area = app(PickupArea::class);
    expect($area->covered('560005'))->toBeTrue()
        ->and($area->covered('560111'))->toBeTrue()
        ->and($area->covered('562106'))->toBeFalse()
        ->and($area->covered('635109'))->toBeFalse();
    serviceAreaSetting([], charge: 120);
    $seeder->seedServiceArea();
    expect($area->allowlist())->toBeEmpty()->and($area->charge())->toBe(12000);
});

it('checks the actual pickup address even if the request supplies a different covered code', function () {
    [$city, $slot, $category, $brand, $model, $service] = serviceAreaFixtures();
    serviceAreaSetting([['pincode' => '560005', 'place' => 'Frazer Town']]);
    $this->postJson('/api/v1/repair/bookings', [
        'device_category_id' => $category->id, 'brand_id' => $brand->id,
        'service_ids' => [$service->id], 'service_mode' => 'pickup_drop',
        'customer_name' => 'Local test', 'customer_phone' => '9999999999',
        'pincode' => '560005', 'address' => ['city_id' => $city->id, 'line1' => 'Test road', 'pincode' => '635109'],
    ])->assertUnprocessable()->assertJsonValidationErrors('address.pincode');
    $this->assertDatabaseCount('repair_jobs', 0);
});

it('validates staff pickups against the saved address and locks the confirmed PIN and charge', function () {
    $this->seed();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
    serviceAreaSetting([['pincode' => '560005', 'place' => 'Frazer Town']], charge: 120);
    $address = Address::factory()->create(['city_id' => City::where('state', 'Karnataka')->firstOrFail()->id, 'pincode' => '635109']);
    $form = Livewire::test(CreateRepairJob::class)
        ->fillForm(['code' => 'TEST-PICKUP', 'service_mode' => 'pickup_drop', 'user_id' => $address->user_id,
            'address_id' => $address->id, 'pincode' => '635109']);
    $form->call('create')->assertHasFormErrors(['pincode']);
    $form->fillForm(['pincode' => '560005'])->call('create')->assertHasFormErrors(['address_id']);
    $address->update(['pincode' => '560005']);
    $form->call('create')->assertHasNoFormErrors();
    $job = RepairJob::where('code', 'TEST-PICKUP')->sole();
    expect($job->address_snapshot['pincode'])->toBe('560005')
        ->and($job->address_snapshot['pickup_charge_paise'])->toBe(12000);
    Livewire::test(EditRepairJob::class, ['record' => $job->code])
        ->assertFormFieldIsDisabled('pincode')
        ->assertFormFieldIsDisabled('service_mode')
        ->assertFormFieldIsDisabled('address_id');
});
