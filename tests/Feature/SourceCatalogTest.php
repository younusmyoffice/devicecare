<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ScrapItem;
use App\Models\ScrapRate;
use App\Services\CartService;
use Illuminate\Validation\ValidationException;

it('imports source products as unavailable drafts and preserves edits on rerun', function () {
    $data = json_decode(file_get_contents(base_path('docs/business-content/reference-products.json')), true);
    $data['products'] = array_slice($data['products'], 0, 5);
    $fixture = tempnam(sys_get_temp_dir(), 'source-catalog-test-');
    file_put_contents($fixture, json_encode($data));
    $this->artisan('catalog:import-sources', ['--products' => $fixture])->assertSuccessful();
    $products = Product::where('sku', 'like', 'SOURCE-%')->get();
    expect($products)->toHaveCount(5);
    expect(ScrapItem::where('slug', 'like', 'source-%')->where('is_active', false)->count())->toBe(8);
    expect(ScrapRate::count())->toBe(8);
    foreach ($products as $product) {
        expect($product->is_active)->toBeFalse()->and($product->stock_qty)->toBe(0)
            ->and($product->grade->value)->toBe('unassessed')->and($product->photos)->not->toBeEmpty();
    }
    $products->first()->update(['price' => 12345]);
    $this->artisan('catalog:import-sources', ['--products' => $fixture])->assertSuccessful();
    expect(Product::where('sku', 'like', 'SOURCE-%')->count())->toBe(5)
        ->and($products->first()->fresh()->price)->toBe(12345);
    unlink($fixture);
});

it('keeps source variants separate and supports other brands and missing images', function () {
    $data = json_decode(file_get_contents(base_path('docs/business-content/reference-products.json')), true);
    $row = $data['products'][0];
    unset($row['sku'], $row['slug']);
    $row['model'] = 'Lenovo test variant';
    $row['brand'] = 'Lenovo';
    $row['source_id'] = 'test-one';
    $row['photo_path'] = null;
    $second = $row;
    $second['source_id'] = 'test-two';
    $data['products'] = [$row, $second];
    $fixture = tempnam(sys_get_temp_dir(), 'source-variants-');
    file_put_contents($fixture, json_encode($data));
    try {
        $this->artisan('catalog:import-sources', ['--products' => $fixture])->assertSuccessful();
        $products = Product::with('brand')->where('sku', 'like', 'SOURCE-%')->get();
        expect($products)->toHaveCount(2);
        foreach ($products as $product) {
            expect($product->brand->name)->toBe('Lenovo')->and($product->photos)->toBe([]);
        }
    } finally {
        unlink($fixture);
    }
});

it('publishes previews only in staging and keeps them unavailable for purchase', function () {
    $product = Product::factory()->create([
        'sku' => 'SOURCE-PREVIEW', 'is_active' => false, 'stock_qty' => 0,
        'warranty_months' => 0, 'photos' => [], 'grade' => 'unassessed',
        'condition_report' => ['stock_status' => 'unknown', 'warranty_status' => 'unknown', 'source_available_quantity' => 53],
    ]);
    $this->app->instance('env', 'production');
    $this->artisan('catalog:publish-preview')->assertFailed();
    expect($product->fresh()->is_active)->toBeFalse();
    $this->app->instance('env', 'staging');
    $this->artisan('catalog:publish-preview')->assertSuccessful();
    $product->refresh();
    expect($product->is_active)->toBeTrue()->and($product->inStock())->toBeFalse()
        ->and($product->stock_qty)->toBe(0)->and($product->warranty_months)->toBe(0);
    $this->get(route('laptops.show', $product))->assertOk()
        ->assertSee('Reference price only')->assertSee('Warranty unconfirmed')
        ->assertSee('Photo unavailable')->assertDontSee('Source Available Quantity')
        ->assertDontSee('0 months on hardware')->assertDontSee('Ships from Bengaluru');
    $product->update(['stock_qty' => 5]);
    expect($product->inStock())->toBeFalse();
    expect(fn () => app(CartService::class)->add($product))
        ->toThrow(ValidationException::class);
    expect(CartItem::where('product_id', $product->id)->exists())->toBeFalse();
});
