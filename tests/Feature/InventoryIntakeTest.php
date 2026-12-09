<?php

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
});

function inventoryFile(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'inventory-');
    $handle = fopen($path, 'w');
    fputcsv($handle, [
        'sku', 'title', 'slug', 'brand', 'condition', 'grade', 'cpu', 'ram', 'storage',
        'screen_size', 'qty', 'price_inr', 'mrp_inr', 'warranty_months', 'photos', 'is_active', 'notes',
    ]);

    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);

    return $path;
}

it('dry-runs the owner inventory without writing products', function () {
    $file = inventoryFile([[
        'DCL-TESTDRY1', 'Dell Test Laptop', 'dell-test-laptop', 'dell', 'refurbished', 'A',
        'Intel Core i5', '16GB', '512GB', '14"', 4, 33999, 62999, 6, '', 0, 'Test row',
    ]]);

    $this->artisan('catalog:validate-inventory', ['file' => $file])
        ->expectsOutputToContain('1 row(s) validated')
        ->assertSuccessful();

    expect(Product::where('sku', 'DCL-TESTDRY1')->exists())->toBeFalse();

    unlink($file);
});

it('converts rupees to paise and imports only when asked', function () {
    $file = inventoryFile([[
        'DCL-TESTIMP1', 'Dell Test Laptop', 'dell-test-laptop-import', 'dell', 'refurbished', 'A',
        'Intel Core i5', '16GB', '512GB', '14"', 4, 33999, 62999, 6, 'DCL-TESTIMP1_front.jpg', 0, '',
    ]]);

    $this->artisan('catalog:validate-inventory', ['file' => $file, '--import' => true])
        ->assertSuccessful();

    $product = Product::where('sku', 'DCL-TESTIMP1')->firstOrFail();

    expect($product->price)->toBe(3399900)
        ->and($product->mrp)->toBe(6299900)
        ->and($product->stock_qty)->toBe(4)
        ->and($product->is_active)->toBeFalse();

    $written = collect(Storage::disk('local')->files('imports'))->first(fn (string $path) => str_contains($path, 'products-approval'));
    expect($written)->not->toBeNull()
        ->and(Storage::disk('local')->get($written))->toContain('3399900');

    unlink($file);
});

it('rejects rows that miss a selling price', function () {
    $file = inventoryFile([[
        'DCL-TESTBAD1', 'Dell Test Laptop', 'dell-test-bad', 'dell', 'refurbished', 'A',
        'Intel Core i5', '16GB', '512GB', '14"', 2, '', '', 6, '', 0, '',
    ]]);

    $this->artisan('catalog:validate-inventory', ['file' => $file])
        ->expectsOutputToContain('price_inr is required')
        ->assertFailed();

    expect(Product::where('sku', 'DCL-TESTBAD1')->exists())->toBeFalse();

    unlink($file);
});
