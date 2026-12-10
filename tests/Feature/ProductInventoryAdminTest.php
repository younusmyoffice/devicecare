<?php

use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Models\InventoryUnit;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('generates descriptive alt text for uploaded product photos', function () {
    $product = Product::factory()->create([
        'title' => 'Dell Latitude 5420',
        'photos' => ['products/front.jpg', 'products/lid.jpg'],
    ]);

    expect($product->photo_alts)
        ->toMatchArray([
            'products/front.jpg' => 'Dell Latitude 5420 — product photo',
            'products/lid.jpg' => 'Dell Latitude 5420 — photo 2',
        ])
        ->and($product->photoAlt('products/lid.jpg'))->toBe('Dell Latitude 5420 — photo 2');
});

it('adds a sellable serial unit with purchase cost and supplier and syncs stock', function () {
    $product = Product::factory()->create(['stock_qty' => 0]);
    $supplier = Supplier::create(['name' => 'Unit Test Traders', 'is_active' => true]);

    $productUnit = app(InventoryService::class)->addSellableUnit($product, [
        'serial_no' => 'SN-ADMIN-001',
        'purchase_cost' => 2_500_000,
        'supplier_id' => $supplier->id,
    ]);

    $unit = $productUnit->inventoryUnit;

    expect($product->fresh()->stock_qty)->toBe(1)
        ->and($productUnit->status)->toBe('available')
        ->and($unit->purchase_cost)->toBe(2_500_000)
        ->and($unit->supplier_id)->toBe($supplier->id)
        ->and($unit->product_unit_id)->toBe($productUnit->id);
});

it('rejects a duplicate serial number for the same product', function () {
    $product = Product::factory()->create(['stock_qty' => 0]);
    $service = app(InventoryService::class);

    $service->addSellableUnit($product, ['serial_no' => 'SN-DUPLICATE']);

    expect(fn () => $service->addSellableUnit($product, ['serial_no' => 'SN-DUPLICATE']))
        ->toThrow(ValidationException::class);
});

it('syncs stock to the available serial units', function () {
    $product = Product::factory()->create(['stock_qty' => 9]);

    ProductUnit::create(['product_id' => $product->id, 'serial_no' => 'SN-A', 'status' => 'available']);
    ProductUnit::create(['product_id' => $product->id, 'serial_no' => 'SN-B', 'status' => 'available']);
    ProductUnit::create(['product_id' => $product->id, 'serial_no' => 'SN-C', 'status' => 'sold']);

    expect(app(InventoryService::class)->syncStock($product))->toBe(2)
        ->and($product->fresh()->stock_qty)->toBe(2);
});

it('lets staff add serial units, sync stock and publish from the product table', function () {
    $this->seed();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());

    $product = Product::factory()->create(['stock_qty' => 0, 'is_active' => false]);
    $supplier = Supplier::create(['name' => 'Table Action Traders', 'is_active' => true]);

    Livewire::test(ListProducts::class)
        ->callTableAction('addSerialUnit', $product, [
            'serial_no' => 'SN-TABLE-001',
            'purchase_cost' => 3_100_000,
            'supplier_id' => $supplier->id,
            'acquired_at' => now()->toDateString(),
        ])
        ->assertHasNoFormErrors();

    expect($product->fresh()->stock_qty)->toBe(1)
        ->and(InventoryUnit::where('serial_no', 'SN-TABLE-001')->where('supplier_id', $supplier->id)->exists())->toBeTrue();

    Livewire::test(ListProducts::class)
        ->callTableAction('publish', $product)
        ->assertHasNoFormErrors();

    expect($product->fresh()->is_active)->toBeTrue();

    Livewire::test(ListProducts::class)
        ->callTableAction('unpublish', $product)
        ->assertHasNoFormErrors();

    expect($product->fresh()->is_active)->toBeFalse();

    $product->units()->where('serial_no', 'SN-TABLE-001')->update(['status' => 'sold']);

    Livewire::test(ListProducts::class)
        ->callTableAction('syncStock', $product)
        ->assertHasNoFormErrors();

    expect($product->fresh()->stock_qty)->toBe(0);
});
