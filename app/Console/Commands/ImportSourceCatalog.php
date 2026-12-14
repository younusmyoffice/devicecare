<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\City;
use App\Models\Product;
use App\Models\ScrapItem;
use App\Models\ScrapRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportSourceCatalog extends Command
{
    protected $signature = 'catalog:import-sources {--products= : Product JSON file (defaults to sourced catalog)}';

    protected $description = 'Import sourced products as unpublished, unassessed drafts without inventing stock';

    public function handle(): int
    {
        $data = json_decode(file_get_contents($this->option('products') ?: base_path('docs/business-content/reference-products.json')), true, 512, JSON_THROW_ON_ERROR);
        $created = 0;
        DB::transaction(function () use ($data, &$created) {
            $brands = [];
            foreach ($data['products'] as $row) {
                $brandName = $row['brand'] ?? 'Dell';
                $brand = $brands[$brandName] ??= Brand::firstOrCreate(['slug' => Str::slug($brandName)], ['name' => $brandName, 'is_active' => true]);
                $sku = $row['sku'] ?? (isset($row['source_id']) ? 'SOURCE-CASHIFY-'.$row['source_id'] : 'SOURCE-'.strtoupper(Str::slug($row['model'])));
                $slug = $row['slug'] ?? (isset($row['source_id']) ? 'source-cashify-'.$row['source_id'] : 'source-'.Str::slug($row['model']));
                $product = Product::firstOrCreate(['sku' => $sku], [
                    'slug' => $slug, 'title' => $row['model'], 'brand_id' => $brand->id,
                    'condition_type' => 'refurbished', 'grade' => 'unassessed',
                    'cpu' => $row['cpu'], 'screen_size' => (string) $row['display_inches'],
                    'price' => $row['reference_price_paise'], 'stock_qty' => 0,
                    'warranty_months' => 0, 'is_active' => false, 'is_featured' => false,
                    'photos' => empty($row['photo_path']) ? [] : [$row['photo_path']],
                    'photo_alts' => [$row['model'].' — source catalog image'],
                    'description' => $row['model'].(empty($row['cpu']) ? '' : ' with '.$row['cpu']).'. Source catalog reference; availability, condition and warranty require confirmation.',
                    'condition_report' => ['source_id' => $row['source_id'] ?? null, 'source_url' => $row['source_url'] ?? $data['source'], 'source_available_quantity' => $row['source_available_quantity'] ?? null, 'checked_on' => $data['checked_on'],
                        'photo_source_url' => $row['photo_source_url'], 'stock_status' => 'unknown',
                        'warranty_status' => 'unknown', 'image_note' => $row['photo_note']],
                ]);
                $created += (int) $product->wasRecentlyCreated;
            }
        });
        $rates = json_decode(file_get_contents(base_path('docs/business-content/reference-rates.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($rates) {
            $city = City::firstOrCreate(['slug' => 'delhi'], ['name' => 'Delhi', 'state' => 'Delhi', 'is_active' => false]);
            foreach ($rates['items'] as $row) {
                $item = ScrapItem::firstOrCreate(['slug' => 'source-'.Str::slug($row['name'])], [
                    'name' => $row['name'].' (source draft)', 'category' => 'Source references',
                    'unit' => $row['unit'], 'is_active' => false,
                ]);
                ScrapRate::firstOrCreate(['scrap_item_id' => $item->id, 'city_id' => $city->id,
                    'effective_from' => $rates['checked_on']], ['rate' => $row['rate_paise']]);
            }
        });
        $this->info('Source scrap items and rates imported inactive for review; Delhi is a reference market, not confirmed mydeviceservice coverage.');
        $this->info($created.' source products created as inactive drafts. Existing records preserved. Stock 0 means unavailable for checkout, not a measured count.');

        return self::SUCCESS;
    }
}
