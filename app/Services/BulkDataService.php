<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Brand;
use App\Models\BuybackBasePrice;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\InventoryUnit;
use App\Models\Order;
use App\Models\Part;
use App\Models\Payout;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\ScrapItem;
use App\Models\ScrapPickup;
use App\Models\ScrapRate;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Catalogue and operational data import/export.
 *
 * One definition per dataset drives templates, export, dry-run validation and
 * import, so every dataset gets the same report format. Foreign keys are
 * given as human keys (brand slug, model slug, city slug) and resolved here.
 */
class BulkDataService
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            'brands' => [
                'label' => 'Brands',
                'model' => Brand::class,
                'key' => ['slug'],
                'columns' => ['name', 'slug', 'is_active', 'sort_order'],
                'required' => ['name', 'slug'],
                'numeric' => ['sort_order'],
            ],
            'device_models' => [
                'label' => 'Device models',
                'model' => DeviceModel::class,
                'key' => ['slug'],
                'columns' => ['category_id', 'brand_id', 'name', 'slug', 'year', 'specs', 'is_active'],
                'required' => ['category_id', 'brand_id', 'name', 'slug'],
                'numeric' => ['year'],
                'json' => ['specs'],
                'refs' => [
                    'category_id' => [DeviceCategory::class, 'slug', 'Device category slug'],
                    'brand_id' => [Brand::class, 'slug', 'Brand slug'],
                ],
            ],
            'services' => [
                'label' => 'Services',
                'model' => Service::class,
                'key' => ['slug'],
                'columns' => ['category_id', 'name', 'slug', 'description', 'warranty_days', 'base_price', 'is_active', 'sort_order'],
                'required' => ['name', 'slug', 'base_price'],
                'numeric' => ['warranty_days', 'base_price', 'sort_order'],
                'refs' => ['category_id' => [DeviceCategory::class, 'slug', 'Device category slug (optional)']],
            ],
            'service_prices' => [
                'label' => 'Service prices (model × service × city)',
                'model' => ServicePrice::class,
                'key' => ['service_id', 'device_model_id', 'city_id'],
                'columns' => ['service_id', 'device_model_id', 'city_id', 'min_price', 'max_price'],
                'required' => ['service_id', 'device_model_id', 'min_price', 'max_price'],
                'numeric' => ['min_price', 'max_price'],
                'refs' => [
                    'service_id' => [Service::class, 'slug', 'Service slug'],
                    'device_model_id' => [DeviceModel::class, 'slug', 'Device model slug'],
                    'city_id' => [City::class, 'slug', 'City slug (blank = national)'],
                ],
            ],
            'scrap_items' => [
                'label' => 'Scrap items',
                'model' => ScrapItem::class,
                'key' => ['slug'],
                'columns' => ['name', 'slug', 'category', 'unit', 'is_active', 'sort_order'],
                'required' => ['name', 'slug', 'unit'],
                'numeric' => ['sort_order'],
            ],
            'scrap_rates' => [
                'label' => 'Scrap city rates',
                'model' => ScrapRate::class,
                'key' => ['scrap_item_id', 'city_id', 'effective_from'],
                'columns' => ['scrap_item_id', 'city_id', 'rate', 'effective_from'],
                'required' => ['scrap_item_id', 'city_id', 'rate', 'effective_from'],
                'numeric' => ['rate'],
                'refs' => [
                    'scrap_item_id' => [ScrapItem::class, 'slug', 'Scrap item slug'],
                    'city_id' => [City::class, 'slug', 'City slug'],
                ],
            ],
            'buyback_base_prices' => [
                'label' => 'Buyback base prices',
                'model' => BuybackBasePrice::class,
                'key' => ['device_model_id', 'variant'],
                'columns' => ['device_model_id', 'variant', 'base_price', 'floor_price', 'is_active'],
                'required' => ['device_model_id', 'base_price'],
                'numeric' => ['base_price', 'floor_price'],
                'refs' => ['device_model_id' => [DeviceModel::class, 'slug', 'Device model slug']],
            ],
            'cities' => [
                'label' => 'Cities',
                'model' => City::class,
                'key' => ['slug'],
                'columns' => ['name', 'slug', 'state', 'phone', 'is_active', 'sort_order'],
                'required' => ['name', 'slug', 'state'],
                'numeric' => ['sort_order'],
            ],
            'areas' => [
                'label' => 'Areas',
                'model' => Area::class,
                'key' => ['city_id', 'slug'],
                'columns' => ['city_id', 'name', 'slug', 'pincode', 'is_active'],
                'required' => ['city_id', 'name', 'slug'],
                'refs' => ['city_id' => [City::class, 'slug', 'City slug']],
            ],
            'pincodes' => [
                'label' => 'Pincodes and service flags',
                'model' => Pincode::class,
                'key' => ['pincode'],
                'columns' => ['city_id', 'area_id', 'pincode', 'repair_doorstep', 'pickup_drop', 'scrap_pickup', 'buyback', 'delivery', 'is_active'],
                'required' => ['city_id', 'pincode'],
                'refs' => [
                    'city_id' => [City::class, 'slug', 'City slug'],
                    'area_id' => [Area::class, 'slug', 'Area slug (optional)'],
                ],
            ],
            'time_slots' => [
                'label' => 'Time slots',
                'model' => TimeSlot::class,
                'key' => ['city_id', 'service_type', 'day_of_week', 'start_time'],
                'columns' => ['city_id', 'service_type', 'day_of_week', 'start_time', 'end_time', 'capacity', 'is_active'],
                'required' => ['city_id', 'service_type', 'start_time', 'end_time', 'capacity'],
                'numeric' => ['day_of_week', 'capacity'],
                'refs' => ['city_id' => [City::class, 'slug', 'City slug']],
            ],
            'products' => [
                'label' => 'Products (laptops)',
                'model' => Product::class,
                'key' => ['sku'],
                'columns' => [
                    'sku', 'title', 'slug', 'brand_id', 'device_model_id', 'condition_type', 'grade', 'cpu', 'ram',
                    'storage', 'storage_type', 'screen_size', 'gpu', 'battery_health', 'warranty_months', 'price',
                    'mrp', 'stock_qty', 'description', 'photos', 'is_active',
                ],
                'required' => ['sku', 'title', 'slug', 'price', 'stock_qty'],
                'numeric' => ['battery_health', 'warranty_months', 'price', 'mrp', 'stock_qty'],
                'json' => ['photos'],
                'refs' => [
                    'brand_id' => [Brand::class, 'slug', 'Brand slug'],
                    'device_model_id' => [DeviceModel::class, 'slug', 'Device model slug (optional)'],
                ],
            ],
            'parts' => [
                'label' => 'Spare parts',
                'model' => Part::class,
                'key' => ['sku'],
                'columns' => ['name', 'sku', 'category', 'compatible_models', 'stock', 'min_stock', 'cost', 'price', 'is_active'],
                'required' => ['name', 'sku', 'price'],
                'numeric' => ['stock', 'min_stock', 'cost', 'price'],
            ],
            'inventory_units' => [
                'label' => 'Inventory units',
                'model' => InventoryUnit::class,
                'key' => ['code'],
                'columns' => ['code', 'name', 'serial_no', 'imei', 'grade', 'purchase_cost', 'refurb_cost', 'stage', 'notes', 'acquired_at'],
                'required' => ['code', 'name', 'purchase_cost'],
                'numeric' => ['purchase_cost', 'refurb_cost'],
            ],
            'orders' => ['label' => 'Orders (export only)', 'model' => Order::class, 'key' => ['code'], 'columns' => ['code', 'status', 'payment_status', 'payment_method', 'payment_gateway', 'total', 'customer_name', 'customer_phone', 'created_at'], 'required' => [], 'numeric' => [], 'export_only' => true],
            'repairs' => ['label' => 'Repairs (export only)', 'model' => RepairJob::class, 'key' => ['code'], 'columns' => ['code', 'status', 'payment_status', 'total', 'amount_paid', 'customer_name', 'customer_phone', 'created_at'], 'required' => [], 'numeric' => [], 'export_only' => true],
            'pickups' => ['label' => 'Scrap pickups (export only)', 'model' => ScrapPickup::class, 'key' => ['code'], 'columns' => ['code', 'status', 'type', 'final_amount', 'weight_total', 'customer_name', 'customer_phone', 'paid_at', 'created_at'], 'required' => [], 'numeric' => [], 'export_only' => true],
            'payouts' => ['label' => 'Payouts (export only)', 'model' => Payout::class, 'key' => ['reference'], 'columns' => ['reference', 'status', 'method', 'gateway', 'amount', 'beneficiary_name', 'beneficiary_vpa', 'paid_at', 'created_at'], 'required' => [], 'numeric' => [], 'export_only' => true],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function typeOptions(bool $importableOnly = false): array
    {
        $options = [];

        foreach ($this->definitions() as $key => $definition) {
            if ($importableOnly && ! empty($definition['export_only'])) {
                continue;
            }

            $options[$key] = $definition['label'];
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(string $type): array
    {
        $definitions = $this->definitions();

        abort_unless(isset($definitions[$type]), 404);

        return $definitions[$type];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function exportRows(string $type): array
    {
        $definition = $this->definition($type);
        $model = $definition['model'];
        $query = $model::query();

        if (in_array(Order::class, [$model], true)) {
            $query->with('items');
        }

        return $query->orderBy('id')->get()->map(function (Model $record) use ($definition) {
            $row = [];

            foreach ($definition['columns'] as $column) {
                $value = data_get($record, $column);

                if ($value instanceof Carbon) {
                    $value = $value->toDateTimeString();
                }

                if ($value instanceof \BackedEnum) {
                    $value = $value->value;
                } elseif ($value instanceof \UnitEnum) {
                    $value = $value->name;
                }

                if (is_array($value)) {
                    $value = json_encode($value);
                }

                if (is_bool($value)) {
                    $value = $value ? 1 : 0;
                }

                $row[$column] = $value;
            }

            return $row;
        })->all();
    }

    /**
     * Read CSV or XLSX into an array of header => value rows.
     *
     * @return list<array<string, mixed>>
     */
    public function readFile(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if ($rows === []) {
            return [];
        }

        $headers = array_map(fn ($header) => Str::snake(trim((string) $header)), array_shift($rows));
        $data = [];

        foreach ($rows as $row) {
            if (collect($row)->filter(fn ($value) => $value !== null && $value !== '')->isEmpty()) {
                continue;
            }

            $assoc = [];

            foreach ($headers as $index => $header) {
                $assoc[$header] = $row[$index] ?? null;
            }

            $data[] = $assoc;
        }

        return $data;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{imported: int, created: int, updated: int, errors: list<array{row: int, messages: list<string>}>, report_path: ?string}
     */
    public function import(string $type, array $rows, bool $dryRun = false): array
    {
        $definition = $this->definition($type);

        if (! empty($definition['export_only'])) {
            abort(422, 'This dataset is export-only.');
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $report = [['row', 'status', 'messages']];

        foreach ($rows as $index => $raw) {
            $rowNumber = $index + 2;
            $row = [];

            foreach ($definition['columns'] as $column) {
                $row[$column] = $raw[$column] ?? null;
            }

            $messages = $this->validateRow($definition, $row);

            if ($messages === []) {
                try {
                    $resolved = $this->resolveRow($definition, $row);
                } catch (\Throwable $e) {
                    $messages[] = $e->getMessage();
                    $resolved = [];
                }

                if ($messages === [] && ! $dryRun) {
                    $key = [];

                    foreach ($definition['key'] as $keyColumn) {
                        $key[$keyColumn] = $resolved[$keyColumn] ?? null;
                    }

                    $existing = $definition['model']::where($key)->first();
                    $definition['model']::updateOrCreate($key, $resolved);
                    $existing ? $updated++ : $created++;
                }
            }

            if ($messages !== []) {
                $errors[] = ['row' => $rowNumber, 'messages' => $messages];
                $report[] = [$rowNumber, 'error', implode('; ', $messages)];
            } else {
                $report[] = [$rowNumber, $dryRun ? 'valid' : 'imported', ''];
            }
        }

        $reportPath = null;

        if ($errors !== [] || $dryRun) {
            $reportPath = 'imports/'.Str::slug($type).'-'.now()->format('YmdHis').'.csv';
            $handle = fopen('php://temp', 'r+');

            foreach ($report as $line) {
                fputcsv($handle, $line);
            }

            rewind($handle);
            Storage::disk('local')->put($reportPath, stream_get_contents($handle));
            fclose($handle);
        }

        return [
            'imported' => $dryRun ? 0 : $created + $updated,
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
            'report_path' => $reportPath,
        ];
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    protected function validateRow(array $definition, array $row): array
    {
        $rules = [];

        foreach ($definition['required'] as $column) {
            $rules[$column] = 'required';
        }

        foreach ($definition['numeric'] ?? [] as $column) {
            $rules[$column] = ($rules[$column] ?? 'nullable').'|numeric';
        }

        if ($rules === []) {
            return [];
        }

        $validator = Validator::make($row, $rules);

        return $validator->errors()->all();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function resolveRow(array $definition, array $row): array
    {
        foreach ($definition['refs'] ?? [] as $column => [$model, $field, $label]) {
            $value = $row[$column] ?? null;

            if ($value === null || $value === '') {
                $row[$column] = null;

                if (in_array($column, $definition['required'], true)) {
                    throw new \RuntimeException($label.' is required.');
                }

                continue;
            }

            $resolved = $model::where($field, $value)->value('id');

            if (! $resolved) {
                throw new \RuntimeException($label.' "'.$value.'" was not found.');
            }

            $row[$column] = $resolved;
        }

        foreach ($definition['json'] ?? [] as $column) {
            if (is_string($row[$column]) && $row[$column] !== '') {
                $decoded = json_decode($row[$column], true);
                $row[$column] = json_last_error() === JSON_ERROR_NONE ? $decoded : ['value' => $row[$column]];
            }
        }

        foreach ($definition['columns'] as $column) {
            if ($row[$column] === '' || $row[$column] === null) {
                unset($row[$column]);

                continue;
            }

            if (in_array($column, ['is_active', 'is_featured', 'repair_doorstep', 'pickup_drop', 'scrap_pickup', 'buyback', 'delivery'], true)) {
                $row[$column] = filter_var($row[$column], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $row[$column];
            }
        }

        return $row;
    }
}
