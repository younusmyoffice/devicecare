<?php

use App\Filament\Admin\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Admin\Resources\DeviceCategories\Pages\CreateDeviceCategory;
use App\Filament\Admin\Resources\Products\Pages\CreateProduct;
use App\Filament\Admin\Resources\Products\Pages\EditProduct;
use App\Models\Coupon;
use App\Models\DeviceCategory;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Admin CRUD (Filament)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->seed();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
});

function validProductPayload(array $overrides = []): array
{
    return array_merge([
        'slug' => 'filament-laptop',
        'title' => 'Filament Laptop',
        'condition_type' => 'refurbished',
        'grade' => 'a',
        'cpu' => 'Intel Core i5',
        'ram' => '8GB',
        'storage' => '256GB',
        'warranty_months' => 6,
        'price' => 2899900,
        'mrp' => 5999900,
        'stock_qty' => 3,
        'is_active' => true,
        'is_featured' => false,
    ], $overrides);
}

it('creates a product from the admin form', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(validProductPayload())
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('slug', 'filament-laptop')->firstOrFail();

    expect($product->price)->toBe(2899900)
        ->and($product->stock_qty)->toBe(3);
});

it('rejects a product without the required fields', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(validProductPayload(['title' => '', 'price' => null]))
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'price' => 'required']);

    expect(Product::where('slug', 'filament-laptop')->exists())->toBeFalse();
});

it('edits a product price from the admin form', function () {
    $product = Product::create(validProductPayload(['slug' => 'edit-me']));

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['price' => 2499900])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->fresh()->price)->toBe(2499900);
});

it('creates a device category and a coupon', function () {
    Livewire::test(CreateDeviceCategory::class)
        ->fillForm([
            'name' => 'Wearables',
            'slug' => 'wearables',
            'is_active' => true,
            'sort_order' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'CRUD10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'used_count' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DeviceCategory::where('slug', 'wearables')->exists())->toBeTrue()
        ->and(Coupon::where('code', 'CRUD10')->exists())->toBeTrue();
});

it('blocks the create form when the role lacks the permission', function () {
    $manager = User::factory()->create(['type' => 'staff']);
    $manager->assignRole('store_manager');
    $this->actingAs($manager);

    $this->get('/admin/coupons/create')->assertForbidden();
    $this->get('/admin/products/create')->assertSuccessful();
});
