<?php

use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Services\RepairShowcase;

it('groups catalogue services with the lowest priced entry in each group', function () {
    $laptop = DeviceCategory::create(['slug' => 'laptop', 'name' => 'Laptop', 'is_active' => true]);
    Service::create(['name' => 'Screen replacement', 'slug' => 'screen-replacement', 'base_price' => 350000, 'category_id' => $laptop->id, 'is_active' => true]);
    Service::create(['name' => 'MacBook display replacement', 'slug' => 'macbook-display-replacement', 'base_price' => 1200000, 'category_id' => $laptop->id, 'is_active' => true]);
    Service::create(['name' => 'Battery replacement', 'slug' => 'battery-replacement', 'base_price' => 250000, 'category_id' => $laptop->id, 'is_active' => true]);
    Service::create(['name' => 'CMOS battery replacement', 'slug' => 'cmos-battery-replacement', 'base_price' => 30000, 'category_id' => $laptop->id, 'is_active' => true]);
    Service::create(['name' => 'Hinge repair', 'slug' => 'hinge-repair', 'base_price' => 200000, 'category_id' => $laptop->id, 'is_active' => false]);
    Service::create(['name' => 'Free diagnosis', 'slug' => 'free-diagnosis', 'base_price' => 0, 'category_id' => $laptop->id, 'is_active' => true]);

    $groups = app(RepairShowcase::class)->serviceGroups()->keyBy('key');

    expect($groups->keys()->all())->toBe(['screen', 'battery'])
        ->and($groups['screen']['from'])->toBe(350000)
        ->and($groups['battery']['from'])->toBe(250000)
        ->and($groups['screen']['image'])->toBe('/images/repair/screen.svg');
});

it('links each brand to a repairable category it has models in', function () {
    $laptop = DeviceCategory::create(['slug' => 'laptop', 'name' => 'Laptop', 'is_active' => true, 'sort_order' => 1]);
    $mac = DeviceCategory::create(['slug' => 'macbook', 'name' => 'MacBook', 'is_active' => true, 'sort_order' => 2]);
    $apple = Brand::create(['name' => 'Apple', 'slug' => 'apple', 'is_active' => true]);
    $dell = Brand::create(['name' => 'Dell', 'slug' => 'dell', 'is_active' => true]);
    Brand::create(['name' => 'Unused', 'slug' => 'unused', 'is_active' => true]);
    DeviceModel::create(['brand_id' => $apple->id, 'category_id' => $mac->id, 'name' => 'MacBook Air', 'slug' => 'macbook-air', 'is_active' => true]);
    DeviceModel::create(['brand_id' => $dell->id, 'category_id' => $laptop->id, 'name' => 'Inspiron 15', 'slug' => 'inspiron-15', 'is_active' => true]);

    $brands = app(RepairShowcase::class)->brands()->mapWithKeys(fn ($row) => [$row['brand']->name => $row['category']->slug]);

    expect($brands->all())->toBe(['Apple' => 'macbook', 'Dell' => 'laptop']);
});

it('shows each repair with its own starting price and no invented statistics', function () {
    $this->seed();

    $home = $this->get('/')->assertOk();
    $home->assertSee('What we repair')->assertSee('/images/repair/screen.svg', false)
        ->assertDontSee('Happy customers')->assertDontSee('Devices repaired')->assertDontSee('Cities served');

    $screen = app(RepairShowcase::class)->serviceGroups()->firstWhere('key', 'screen');
    expect($screen)->not->toBeNull();
    $this->get('/repair')->assertOk()->assertSee('Popular repairs and starting prices')->assertSee(money($screen['from']));
});

it('gives every catalogue service an illustration that exists on disk', function () {
    $this->seed();

    foreach (Service::all() as $service) {
        expect(public_path(ltrim($service->imageUrl(), '/')))->toBeFile();
    }

    expect(RepairShowcase::imageFor('CMOS battery replacement'))->toBe('/images/repair/battery.svg')
        ->and(RepairShowcase::imageFor('BIOS / password service'))->toBe('/images/repair/software.svg')
        ->and(RepairShowcase::imageFor('Free diagnosis'))->toBe('/images/repair/diagnosis.svg');
});
