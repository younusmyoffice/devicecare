<?php

use App\Models\Area;
use App\Models\Brand;
use App\Models\City;
use App\Models\Product;
use App\Models\User;
use App\Services\BulkDataService;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->seed();
});

function csvUpload(array $header, array $rows): UploadedFile
{
    $csv = implode(',', $header)."\n";

    foreach ($rows as $row) {
        $csv .= implode(',', array_map(fn ($value) => '"'.str_replace('"', '""', (string) $value).'"', $row))."\n";
    }

    return UploadedFile::fake()->createWithContent('import.csv', $csv);
}

it('validates rows without writing during a dry run', function () {
    $file = csvUpload(['name', 'slug', 'is_active'], [
        ['Test Brand', 'test-brand-dry', '1'],
        ['', 'missing-name', '1'],
    ]);

    $rows = app(BulkDataService::class)->readFile($file);
    $result = app(BulkDataService::class)->import('brands', $rows, true);

    expect($result['created'])->toBe(0)
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['report_path'])->not->toBeNull()
        ->and(Brand::where('slug', 'test-brand-dry')->exists())->toBeFalse();
});

it('imports rows, updates by key and resolves foreign keys', function () {
    $city = City::firstOrFail();
    $file = csvUpload(['name', 'slug', 'city_id', 'pincode'], [
        ['Indiranagar Test', 'indiranagar-test', $city->slug, '560038'],
    ]);

    $result = app(BulkDataService::class)->import('areas', app(BulkDataService::class)->readFile($file));

    expect($result['created'])->toBe(1)
        ->and($result['errors'])->toBe([])
        ->and(Area::where('slug', 'indiranagar-test')->first()->city_id)->toBe($city->id);
});

it('reports an unknown foreign key as a row error', function () {
    $file = csvUpload(['name', 'slug', 'city_id', 'pincode'], [
        ['Nowhere', 'nowhere-area', 'not-a-city', '999999'],
    ]);

    $result = app(BulkDataService::class)->import('areas', app(BulkDataService::class)->readFile($file));

    expect($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0]['messages'][0])->toContain('not-a-city');
});

it('downloads templates and CSV/XLSX exports', function () {
    $admin = User::where('phone', '9000000001')->firstOrFail();

    $this->actingAs($admin)->get('/admin/bulk/brands/template.csv')->assertOk();
    $this->actingAs($admin)->get('/admin/bulk/brands/export.csv')->assertOk();
    $this->actingAs($admin)->get('/admin/bulk/brands/export.xlsx')->assertOk();

    $this->actingAs($admin)->get('/admin/bulk/unknown/export.csv')->assertNotFound();
});

it('exports enum-backed product columns as readable values', function () {
    $admin = User::where('phone', '9000000001')->firstOrFail();
    $product = Product::factory()->create([
        'sku' => 'DCL-EXPORT-1',
        'condition_type' => 'second_hand',
        'grade' => 'b',
    ]);

    $csv = $this->actingAs($admin)->get('/admin/bulk/products/export.csv')->assertOk()->streamedContent();

    expect($csv)
        ->toContain('DCL-EXPORT-1')
        ->toContain('second_hand')
        ->toContain(',b,');
});
