<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Production skeleton: roles, permissions and editable settings, with no demo
 * accounts or sample business records.
 *
 * Catalog data (cities, brands, services, prices) is loaded by the owner from
 * Admin → Bulk data or entered by hand after the first deploy.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        app(DatabaseSeeder::class)->seedAccessControl();

        $settings = [
            ['brand.name', config('brand.name', 'DeviceCare'), 'brand', 'string'],
            ['brand.phone', '', 'brand', 'string'],
            ['brand.email', '', 'brand', 'string'],
            ['brand.whatsapp', '', 'brand', 'string'],
            ['brand.address', '', 'brand', 'string'],
            ['brand.gstin', '', 'brand', 'string'],
            ['brand.hours', 'Mon–Sat, 9:00–19:00', 'brand', 'string'],
            ['seo.default_title', config('brand.name', 'DeviceCare').' — laptop repair, buyback and e-waste recycling', 'seo', 'string'],
            ['shop.cod_max_amount', '0', 'shop', 'string'],
            ['shop.free_shipping_threshold', '0', 'shop', 'string'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            Setting::set($key, $value, $group, $type);
        }
    }
}
