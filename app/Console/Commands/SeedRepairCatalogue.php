<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Models\ServicePrice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SeedRepairCatalogue extends Command
{
    protected $signature = 'app:seed-repair-catalogue {--dry-run : Show what would change and roll back} {--update-prices : Refresh service prices without touching names, descriptions or status}';

    protected $description = 'Create the reviewable laptop, MacBook and desktop repair catalogue without demo data';

    public function handle(): int
    {
        $path = database_path('data/repair-catalogue.php');

        if (! is_file($path)) {
            $this->error('Missing catalogue file: '.$path);

            return self::FAILURE;
        }

        $data = require $path;
        if (! is_array($data['categories'] ?? null) || ! is_array($data['services'] ?? null)) {
            $this->error('The catalogue file must define categories and services.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $updatePrices = (bool) $this->option('update-prices');
        $stats = [
            'categories_created' => 0, 'categories_skipped' => 0,
            'brands_created' => 0, 'brands_skipped' => 0,
            'models_created' => 0, 'models_skipped' => 0,
            'services_created' => 0, 'services_skipped' => 0,
            'prices_created' => 0, 'prices_updated' => 0,
        ];

        DB::beginTransaction();

        try {
            foreach ($data['categories'] as $index => $categoryRow) {
                $category = DeviceCategory::firstOrCreate(
                    ['slug' => $categoryRow['slug']],
                    [
                        'name' => $categoryRow['name'],
                        'description' => $categoryRow['description'] ?? null,
                        'is_active' => true,
                        'sort_order' => $index,
                    ],
                );
                $stats[$category->wasRecentlyCreated ? 'categories_created' : 'categories_skipped']++;

                foreach ($categoryRow['brands'] ?? [] as $brandName => $modelNames) {
                    $brand = Brand::firstOrCreate(
                        ['slug' => Str::slug($brandName)],
                        ['name' => $brandName, 'is_active' => true, 'sort_order' => $index],
                    );
                    $stats[$brand->wasRecentlyCreated ? 'brands_created' : 'brands_skipped']++;

                    foreach ($modelNames as $modelName) {
                        $model = DeviceModel::firstOrCreate(
                            ['brand_id' => $brand->id, 'slug' => Str::slug($modelName)],
                            [
                                'category_id' => $category->id,
                                'name' => $modelName,
                                'specs' => [],
                                'is_active' => true,
                            ],
                        );
                        $stats[$model->wasRecentlyCreated ? 'models_created' : 'models_skipped']++;
                    }
                }

                foreach ($data['services'][$category->slug] ?? [] as $sortOrder => $serviceRow) {
                    $min = (int) $serviceRow['price'][0] * 100;
                    $max = (int) $serviceRow['price'][1] * 100;
                    $service = Service::firstOrCreate(
                        ['slug' => $serviceRow['slug']],
                        [
                            'category_id' => $category->id,
                            'name' => $serviceRow['name'],
                            'description' => $serviceRow['description'] ?? null,
                            'warranty_days' => (int) ($serviceRow['warranty_days'] ?? 30),
                            'turnaround' => $serviceRow['turnaround'] ?? null,
                            'base_price' => $min,
                            'is_active' => true,
                            'sort_order' => $sortOrder,
                        ],
                    );

                    if ($service->wasRecentlyCreated) {
                        $stats['services_created']++;
                        ServicePrice::create([
                            'service_id' => $service->id,
                            'device_model_id' => null,
                            'city_id' => null,
                            'min_price' => $min,
                            'max_price' => $max,
                        ]);
                        $stats['prices_created']++;

                        continue;
                    }

                    $stats['services_skipped']++;

                    if (! $updatePrices) {
                        continue;
                    }

                    $service->update(['base_price' => $min]);
                    $price = ServicePrice::updateOrCreate(
                        ['service_id' => $service->id, 'device_model_id' => null, 'city_id' => null],
                        ['min_price' => $min, 'max_price' => $max],
                    );
                    $stats[$price->wasRecentlyCreated ? 'prices_created' : 'prices_updated']++;
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        $prefix = $dryRun ? 'Dry run; no changes saved. Would create' : 'Created';
        $this->info(sprintf(
            '%s %d categories, %d brands, %d models and %d services (%d default price rows).',
            $prefix,
            $stats['categories_created'],
            $stats['brands_created'],
            $stats['models_created'],
            $stats['services_created'],
            $stats['prices_created'],
        ));
        $this->line(sprintf(
            'Skipped existing rows: %d categories, %d brands, %d models, %d services.',
            $stats['categories_skipped'],
            $stats['brands_skipped'],
            $stats['models_skipped'],
            $stats['services_skipped'],
        ));

        if ($updatePrices) {
            $this->line($stats['prices_updated'].' existing default price row(s) updated; names, descriptions and status were preserved.');
        }

        $this->line('All prices are the owner-approved standard prices in whole rupees, converted to paise.');

        return self::SUCCESS;
    }
}
