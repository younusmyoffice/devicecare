<?php

use App\Livewire\Repair\BookingWizard;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\PickupArea;
use App\Services\RepairService;
use App\Support\RepairWarranty;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function launchLocation(): array
{
    $city = City::firstOrCreate(['slug' => 'bengaluru'], ['name' => 'Bengaluru', 'state' => 'Karnataka', 'is_active' => true, 'sort_order' => 0]);
    $slot = TimeSlot::firstOrCreate([
        'city_id' => $city->id,
        'service_type' => 'repair',
        'start_time' => '10:00',
        'end_time' => '12:00',
    ], ['capacity' => 10, 'is_active' => true]);
    $category = DeviceCategory::firstOrCreate(['slug' => 'laptop'], ['name' => 'Laptop', 'is_active' => true, 'sort_order' => 0]);

    return [$city, $slot, $category];
}

function launchBooking(Service $service, array $extra = []): RepairJob
{
    [, $slot, $category] = launchLocation();
    $user = User::factory()->create();

    return app(RepairService::class)->book(array_merge([
        'device_category_id' => $category->id,
        'service_ids' => [$service->id],
        'service_mode' => 'walk_in',
        'slot_date' => Carbon::parse('next monday')->toDateString(),
        'time_slot_id' => $slot->id,
    ], $extra), $user);
}

it('gives every paid repair 30 days and diagnosis none', function () {
    [, , $category] = launchLocation();

    $repair = Service::create([
        'category_id' => $category->id, 'name' => 'Screen replacement', 'slug' => 'screen',
        'base_price' => 500000, 'warranty_days' => 30, 'is_active' => true,
    ]);
    $diagnosis = Service::create([
        'category_id' => $category->id, 'name' => 'Free diagnosis', 'slug' => 'diagnosis',
        'base_price' => 0, 'warranty_days' => 0, 'is_active' => true,
    ]);

    expect(launchBooking($repair)->warranty_days)->toBe(30)
        ->and(launchBooking($diagnosis)->warranty_days)->toBe(0)
        ->and(RepairWarranty::label(30))->toBe('30-day warranty')
        ->and(RepairWarranty::label(0))->toBe('No warranty');
});

it('normalises any other period a form or import sends', function () {
    [, , $category] = launchLocation();
    $service = Service::create([
        'category_id' => $category->id, 'name' => 'Battery', 'slug' => 'battery',
        'base_price' => 200000, 'warranty_days' => 90, 'is_active' => true,
    ]);

    $job = launchBooking($service);
    $job->update(['warranty_days' => 90]);

    expect($job->fresh()->warranty_days)->toBe(30);
});

it('never charges an inspection fee in the launch scope', function () {
    Setting::set('brand.inspection_fee', 29900, 'brand');

    expect(RepairService::inspectionFee())->toBe(0);

    [, , $category] = launchLocation();
    $service = Service::create([
        'category_id' => $category->id, 'name' => 'Keyboard', 'slug' => 'keyboard',
        'base_price' => 300000, 'warranty_days' => 30, 'is_active' => true,
    ]);

    expect(launchBooking($service)->inspection_fee)->toBe(0);
});

it('shows the approved warranty and no inspection fee on the public pages', function () {
    $this->seed();

    foreach (['/', '/repair', '/repair/book'] as $path) {
        $this->get($path)->assertOk()
            ->assertDontSee('30, 90 or 180', false)
            ->assertDontSee('30–180', false)
            ->assertDontSee('Inspection fee', false);
    }
});

it('keeps the shop closed on Sunday and shows one set of hours', function () {
    Setting::set('brand.hours', 'Mon–Sat, 9:00–20:00', 'brand');

    expect(shop_hours())->toBe('Mon–Sat, 9:00–20:00')
        ->and(shop_is_closed_on(Carbon::parse('2026-12-20')))->toBeTrue()
        ->and(shop_is_closed_on(Carbon::parse('2026-12-21')))->toBeFalse();

    $this->seed();

    $this->get('/contact')->assertOk()->assertSee('Mon–Sat, 9:00–20:00');
    $this->get('/')->assertOk()->assertSee('Monday', false);
});

it('stops a booking on a Sunday at the date step', function () {
    [$city, $slot, $category] = launchLocation();
    $service = Service::create([
        'category_id' => $category->id, 'name' => 'Fan service', 'slug' => 'fan',
        'base_price' => 90000, 'warranty_days' => 30, 'is_active' => true,
    ]);

    $sunday = Carbon::parse('next sunday');

    Livewire::test(BookingWizard::class)
        ->call('selectCategory', $category->id)
        ->set('brandId', null)
        ->call('toggleService', $service->id)
        ->call('continueToMode')
        ->set('serviceMode', 'walk_in')
        ->call('continueToAddress')
        ->call('continueToSlot')
        ->set('slotDate', $sunday->toDateString())
        ->set('timeSlotId', $slot->id)
        ->call('continueToVerify')
        ->assertHasErrors('slotDate');
});

it('accepts the same booking on a weekday', function () {
    [, $slot, $category] = launchLocation();
    $service = Service::create([
        'category_id' => $category->id, 'name' => 'Fan service', 'slug' => 'fan-service',
        'base_price' => 90000, 'warranty_days' => 30, 'is_active' => true,
    ]);

    Livewire::test(BookingWizard::class)
        ->call('selectCategory', $category->id)
        ->call('toggleService', $service->id)
        ->call('continueToMode')
        ->set('serviceMode', 'walk_in')
        ->call('continueToAddress')
        ->call('continueToSlot')
        ->set('slotDate', Carbon::parse('next monday')->toDateString())
        ->set('timeSlotId', $slot->id)
        ->call('continueToVerify')
        ->assertHasNoErrors('slotDate')
        ->assertSet('step', 8);
});

it('keeps pickup inside Karnataka even when the nearby switch is on', function () {
    $area = app(PickupArea::class);

    Setting::set(PickupArea::BEYOND_CITY_KEY, true, 'service_area', 'boolean');

    expect($area->covered('562125'))->toBeTrue()   // Sarjapura, Karnataka
        ->and($area->covered('635109'))->toBeFalse() // Hosur, Tamil Nadu
        ->and($area->covered('500081'))->toBeFalse(); // Hyderabad
});

it('never offers insurance or refunds of finished repairs', function () {
    $offenders = [];

    foreach ([resource_path('views'), database_path('seeders'), app_path()] as $root) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($it as $file) {
            if (! $file->isFile() || str_contains($file->getPathname(), 'welcome.blade.php')) {
                continue;
            }

            $text = (string) file_get_contents($file->getPathname());
            // The approved copy says we do not offer cover; that is not an offer.
            $text = str_replace('We do not offer insurance or declared-value cover.', '', $text);

            if (preg_match('/\b(?:insurance|insured|declared[- ]value)\b/i', $text, $match)) {
                $offenders[] = str_replace(base_path().'/', '', $file->getPathname()).': '.$match[0];
            }
        }
    }

    expect($offenders)->toBeEmpty();

    $refund = (string) file_get_contents(database_path('seeders/ProductionSeeder.php'));

    expect($refund)->toContain('duplicate or wrong payment')
        ->toContain('not refundable');
});
