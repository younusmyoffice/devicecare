<?php

use App\Models\Product;
use App\Services\BulkMediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
});

it('converts uploaded photos to WebP and attaches them to the product by SKU', function () {
    $product = Product::whereNotNull('sku')->firstOrFail();

    $file = UploadedFile::fake()->image($product->sku.'_front.jpg', 800, 600);

    $result = app(BulkMediaService::class)->import([$file], 'Test alt');

    expect($result['imported'])->toBe(1)
        ->and($result['skipped'])->toBe([]);

    $product->refresh();

    expect($product->photos)->toHaveCount(1)
        ->and($product->photos[0])->toEndWith('.webp')
        ->and($product->photo_alts[$product->photos[0]])->toContain('Test alt');

    Storage::disk('public')->assertExists($product->photos[0]);
});

it('skips files without a matching SKU', function () {
    $file = UploadedFile::fake()->image('UNKNOWN-SKU_1.jpg');

    $result = app(BulkMediaService::class)->import([$file]);

    expect($result['imported'])->toBe(0)
        ->and($result['skipped'])->toHaveCount(1);
});
