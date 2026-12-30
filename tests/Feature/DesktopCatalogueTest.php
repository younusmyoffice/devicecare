<?php

use App\Livewire\Repair\BookingWizard;
use App\Models\DeviceCategory;
use App\Models\Service;
use App\Services\RepairService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('keeps generic repairs off a dedicated desktop catalogue across prices and bookings', function () {
    $this->seed();
    $this->artisan('app:seed-repair-catalogue')->assertSuccessful();
    $desktop = DeviceCategory::where('slug', 'desktop')->firstOrFail();
    $model = $desktop->models()->active()->with('brand')->firstOrFail();
    $generic = Service::whereNull('category_id')->active()->firstOrFail();
    $ids = $desktop->services()->active()->pluck('id')->all();
    expect($ids)->toHaveCount(19);

    $this->get(route('repair.category', $desktop))->assertOk()
        ->assertViewHas('popularModels', fn ($models) => $models->pluck('brand.slug')->unique()->values()->all() === ['hp', 'dell'])
        ->assertViewHas('services', fn ($services) => $services->modelKeys() === $ids);
    $this->get(route('repair.model', [$desktop, $model->brand, $model]))->assertOk()
        ->assertViewHas('prices', fn ($prices) => $prices->pluck('service.id')->all() === $ids);
    $this->getJson(route('api.v1.repair.prices', ['device_model_id' => $model->id]))
        ->assertOk()->assertJsonCount(19, 'services')->assertJsonMissing(['slug' => $generic->slug]);
    Livewire::test(BookingWizard::class)->set('categoryId', $desktop->id)
        ->assertViewHas('services', fn ($services) => $services->modelKeys() === $ids);
    expect(fn () => app(RepairService::class)->book([
        'device_category_id' => $desktop->id,
        'brand_id' => $model->brand_id,
        'device_model_id' => $model->id,
        'service_mode' => 'walk_in',
        'service_ids' => [$generic->id],
    ]))->toThrow(ValidationException::class, 'Choose an available service.');

    foreach (['laptop', 'macbook'] as $slug) {
        $this->get('/repair/'.$slug)->assertOk()
            ->assertViewHas('services', fn ($services) => $services->contains($generic));
    }
    $desktop->services()->update(['is_active' => false]);
    $this->get('/repair/desktop')->assertOk()
        ->assertViewHas('services', fn ($services) => $services->contains($generic));
});
