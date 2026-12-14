<?php

namespace Database\Seeders;

use App\Enums\BuybackStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RepairStatus;
use App\Enums\ScrapStatus;
use App\Enums\ServiceMode;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\PickupArea;
use App\Services\SupportConfiguration;
use App\Services\SupportPrivacy;
use App\Support\CodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->locations();
        $this->seedServiceArea();
        $this->catalog();
        $this->shop();
        $this->buyback();
        $this->scrap();
        $this->content();
        $this->business();
        $this->accessAndUsers();
        $this->samples();
        $this->notifications();
    }

    private function locations(): void
    {
        $cities = [
            ['Bengaluru', 'bengaluru', 'Karnataka', '560001', 'No. 42, 2nd Floor, 80 Feet Road, Indiranagar, Bengaluru 560038'],
            ['Hyderabad', 'hyderabad', 'Telangana', '500081', 'Plot 18, HITEC City Main Road, Madhapur, Hyderabad 500081'],
            ['Chennai', 'chennai', 'Tamil Nadu', '600042', 'New No. 7, Velachery Main Road, Chennai 600042'],
            ['Pune', 'pune', 'Maharashtra', '411014', 'Office 302, Kharadi Bypass, Pune 411014'],
            ['Mumbai', 'mumbai', 'Maharashtra', '400076', 'Unit 5, Powai Industrial Estate, Mumbai 400076'],
            ['Delhi', 'delhi-new', 'Delhi', '110016', 'B-14, Hauz Khas Enclave, New Delhi 110016'],
        ];

        $areas = [
            'Bengaluru' => ['Indiranagar', 'Koramangala', 'HSR Layout', 'Whitefield', 'Jayanagar'],
            'Hyderabad' => ['Madhapur', 'Gachibowli', 'Kukatpally', 'Banjara Hills'],
            'Chennai' => ['Velachery', 'Adyar', 'Anna Nagar', 'T Nagar'],
            'Pune' => ['Kharadi', 'Baner', 'Viman Nagar', 'Hinjewadi'],
            'Mumbai' => ['Powai', 'Andheri', 'Bandra', 'Malad'],
            'Delhi' => ['Hauz Khas', 'Saket', 'Dwarka', 'Rohini'],
        ];

        $slots = [['09:00', '11:00'], ['11:00', '13:00'], ['14:00', '16:00'], ['16:00', '19:00']];

        foreach ($cities as $i => [$name, $slug, $state, $pincode, $address]) {
            $cityId = DB::table('cities')->insertGetId([
                'name' => $name, 'slug' => $slug, 'state' => $state,
                'phone' => '+91 80 4000 '.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                'address' => $address, 'is_active' => true, 'sort_order' => $i,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($areas[$name] as $j => $area) {
                DB::table('areas')->insert([
                    'city_id' => $cityId, 'name' => $area,
                    'slug' => Str::slug($area),
                    'pincode' => $pincode, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

            }

            $servicePincodes = collect(range(0, 7))->map(fn (int $j) => (string) ((int) $pincode + $j));

            if ($slug === 'bengaluru') {
                // Addresses used by the demo customer and sample jobs must be serviceable.
                $servicePincodes = $servicePincodes->merge(['560025', '560038']);
            }

            foreach ($servicePincodes as $code) {
                DB::table('pincodes')->updateOrInsert(
                    ['city_id' => $cityId, 'pincode' => $code],
                    [
                        'repair_doorstep' => true, 'pickup_drop' => true, 'scrap_pickup' => true,
                        'buyback' => true, 'delivery' => true, 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]
                );
            }

            foreach ($slots as $slot) {
                DB::table('time_slots')->insert([
                    'city_id' => $cityId, 'service_type' => 'repair',
                    'start_time' => $slot[0], 'end_time' => $slot[1], 'capacity' => 8,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            foreach ([['10:00', '13:00'], ['13:00', '16:00'], ['16:00', '19:00']] as $slot) {
                DB::table('time_slots')->insert([
                    'city_id' => $cityId, 'service_type' => 'pickup',
                    'start_time' => $slot[0], 'end_time' => $slot[1], 'capacity' => 6,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function seedServiceArea(): void
    {
        // Owner must set the rupee limits for exceptions; zero means nobody may do it.
        foreach (['admin', 'store_manager'] as $role) {
            foreach (['waive', 'refund'] as $action) {
                $key = "authority.{$role}.{$action}_limit";
                if (! Setting::where('key', $key)->exists()) {
                    Setting::set($key, '0', 'authority', 'integer');
                }
            }
        }

        // The owner has not approved the abandonment steps yet, so they stay off.
        if (! Setting::where('key', 'repairs.unclaimed_process')->exists()) {
            Setting::set('repairs.unclaimed_process', '0', 'repairs', 'boolean');
        }

        foreach ([
            PickupArea::PINCODES_KEY => [app(PickupArea::class)->defaults(), 'json'],
            PickupArea::CHARGE_KEY => [0, 'integer'],
            PickupArea::BEYOND_CITY_KEY => [false, 'boolean'],
        ] as $key => [$default, $type]) {
            if (! Setting::where('key', $key)->exists()) {
                Setting::set($key, $default, 'service_area', $type);
            }
        }
    }

    private function catalog(): void
    {
        $categories = [
            ['Laptop', 'laptop', 'Windows and Linux laptops from all major brands.'],
            ['MacBook', 'macbook', 'MacBook Air and MacBook Pro repair.'],
            ['Mobile', 'mobile', 'Smartphones — screen, battery and charging port repairs.'],
            ['Tablet', 'tablet', 'iPad and Android tablet repairs and buyback.'],
        ];

        $categoryIds = [];
        foreach ($categories as $i => [$name, $slug, $description]) {
            $categoryIds[$slug] = DB::table('device_categories')->insertGetId([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'is_active' => true, 'sort_order' => $i,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $brands = ['Apple', 'Dell', 'HP', 'Lenovo', 'Asus', 'Acer', 'Samsung', 'Xiaomi'];
        $brandIds = [];
        foreach ($brands as $i => $brand) {
            $brandIds[$brand] = DB::table('brands')->insertGetId([
                'name' => $brand, 'slug' => Str::slug($brand), 'is_active' => true,
                'sort_order' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $models = [
            ['MacBook', 'Apple', 'MacBook Air M1', 2021, ['cpu' => 'Apple M1', 'ram' => '8GB']],
            ['MacBook', 'Apple', 'MacBook Air M2', 2023, ['cpu' => 'Apple M2', 'ram' => '8GB']],
            ['MacBook', 'Apple', 'MacBook Pro 13 M1', 2020, ['cpu' => 'Apple M1', 'ram' => '8GB']],
            ['MacBook', 'Apple', 'MacBook Pro 14 M3', 2024, ['cpu' => 'Apple M3', 'ram' => '16GB']],
            ['Laptop', 'Dell', 'XPS 13 9310', 2021, ['cpu' => 'Intel i7 11th Gen', 'ram' => '16GB']],
            ['Laptop', 'Dell', 'Inspiron 15 3511', 2022, ['cpu' => 'Intel i5 11th Gen', 'ram' => '8GB']],
            ['Laptop', 'Dell', 'Latitude 5420', 2021, ['cpu' => 'Intel i5 11th Gen', 'ram' => '16GB']],
            ['Laptop', 'Dell', 'Vostro 3510', 2022, ['cpu' => 'Intel i3 11th Gen', 'ram' => '8GB']],
            ['Laptop', 'HP', 'Pavilion 15', 2022, ['cpu' => 'AMD Ryzen 5', 'ram' => '8GB']],
            ['Laptop', 'HP', 'EliteBook 840 G8', 2021, ['cpu' => 'Intel i7 11th Gen', 'ram' => '16GB']],
            ['Laptop', 'HP', 'ProBook 450 G9', 2022, ['cpu' => 'Intel i5 12th Gen', 'ram' => '16GB']],
            ['Laptop', 'Lenovo', 'ThinkPad T14 Gen 2', 2021, ['cpu' => 'Intel i5 11th Gen', 'ram' => '16GB']],
            ['Laptop', 'Lenovo', 'IdeaPad Slim 5', 2023, ['cpu' => 'AMD Ryzen 5', 'ram' => '8GB']],
            ['Laptop', 'Lenovo', 'ThinkBook 14', 2022, ['cpu' => 'Intel i5 12th Gen', 'ram' => '16GB']],
            ['Laptop', 'Asus', 'VivoBook 15', 2022, ['cpu' => 'AMD Ryzen 5', 'ram' => '8GB']],
            ['Laptop', 'Asus', 'ZenBook 14', 2021, ['cpu' => 'Intel i7 11th Gen', 'ram' => '16GB']],
            ['Laptop', 'Acer', 'Aspire 5', 2022, ['cpu' => 'Intel i5 11th Gen', 'ram' => '8GB']],
            ['Laptop', 'Acer', 'Swift 3', 2022, ['cpu' => 'AMD Ryzen 5', 'ram' => '8GB']],
            ['Mobile', 'Apple', 'iPhone 13', 2021, ['storage' => '128GB']],
            ['Mobile', 'Apple', 'iPhone 14', 2022, ['storage' => '128GB']],
            ['Mobile', 'Samsung', 'Galaxy S22', 2022, ['storage' => '256GB']],
            ['Mobile', 'Samsung', 'Galaxy A54', 2023, ['storage' => '128GB']],
            ['Mobile', 'Xiaomi', 'Redmi Note 12', 2023, ['storage' => '128GB']],
            ['Tablet', 'Apple', 'iPad Air 4', 2020, ['storage' => '64GB']],
            ['Tablet', 'Apple', 'iPad 9th Gen', 2021, ['storage' => '64GB']],
            ['Tablet', 'Samsung', 'Galaxy Tab S7 FE', 2021, ['storage' => '128GB']],
        ];

        $modelIds = [];
        foreach ($models as [$category, $brand, $name, $year, $specs]) {
            $modelIds["{$brand} {$name}"] = DB::table('device_models')->insertGetId([
                'category_id' => $categoryIds[Str::slug($category)],
                'brand_id' => $brandIds[$brand],
                'name' => $name, 'slug' => Str::slug($name), 'year' => $year,
                'specs' => json_encode($specs), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $services = [
            ['Screen replacement', 'screen-replacement', 'LCD/LED panel replacement with 30-day warranty.', 30, 250000],
            ['Battery replacement', 'battery-replacement', 'OEM-grade battery replacement with health test.', 30, 350000],
            ['Keyboard replacement', 'keyboard-replacement', 'Full keyboard assembly replacement.', 30, 220000],
            ['Motherboard repair', 'motherboard-repair', 'Component-level board diagnosis and repair.', 90, 450000],
            ['Charging port repair', 'charging-port-repair', 'Port replacement or dc-jack repair.', 30, 190000],
            ['Data recovery', 'data-recovery', 'Recovery from failing HDD/SSD without opening platters.', 30, 400000],
            ['OS installation & tune-up', 'os-installation', 'Clean OS install, drivers, updates and tune-up.', 30, 89900],
            ['Liquid damage treatment', 'liquid-damage-treatment', 'Board cleaning, corrosion treatment and testing.', 90, 500000],
            ['Thermal repaste', 'thermal-repaste', 'Thermal paste and pad replacement for overheating laptops.', 30, 149900],
            ['Fan replacement', 'fan-replacement', 'Cooling fan replacement and airflow service.', 30, 180000],
            ['Storage upgrade', 'storage-upgrade', 'SSD upgrade with data migration and warranty.', 180, 399900],
            ['RAM upgrade', 'ram-upgrade', 'Memory upgrade to supported capacity.', 180, 249900],
        ];

        $serviceIds = [];
        foreach ($services as $i => [$name, $slug, $description, $warranty, $base]) {
            $serviceIds[$slug] = DB::table('services')->insertGetId([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'warranty_days' => $warranty, 'base_price' => $base,
                'is_active' => true, 'sort_order' => $i,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($modelIds as $label => $modelId) {
            foreach (['screen-replacement', 'battery-replacement', 'keyboard-replacement', 'charging-port-repair', 'os-installation', 'storage-upgrade'] as $slug) {
                $base = DB::table('services')->where('id', $serviceIds[$slug])->value('base_price');
                $min = (int) round($base * 0.8 / 100) * 100;
                $max = (int) round($base * 1.35 / 100) * 100;

                DB::table('service_prices')->insert([
                    'service_id' => $serviceIds[$slug], 'device_model_id' => $modelId, 'city_id' => null,
                    'min_price' => $min, 'max_price' => $max,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function shop(): void
    {
        $products = [
            ['Dell Latitude 5420', 'Dell', 'Latitude 5420', 'refurbished', 'a', 'Intel Core i5 11th Gen', '16GB DDR4', '512GB', 'NVMe SSD', 3399900, 6299900, '14" FHD IPS', 88, 6],
            ['HP EliteBook 840 G8', 'HP', 'EliteBook 840 G8', 'refurbished', 'a', 'Intel Core i7 11th Gen', '16GB DDR4', '512GB', 'NVMe SSD', 4499900, 8999900, '14" FHD IPS', 91, 6],
            ['Lenovo ThinkPad T14 Gen 2', 'Lenovo', 'ThinkPad T14 Gen 2', 'refurbished', 'a_plus', 'Intel Core i5 11th Gen', '16GB DDR4', '512GB', 'NVMe SSD', 3999900, 7499900, '14" FHD', 94, 6],
            ['Asus VivoBook 15', 'Asus', 'VivoBook 15', 'second_hand', 'b', 'AMD Ryzen 5 5500U', '8GB DDR4', '512GB', 'NVMe SSD', 2499900, 5499900, '15.6" FHD', 82, 6],
            ['MacBook Air M1', 'Apple', 'MacBook Air M1', 'refurbished', 'a', 'Apple M1', '8GB Unified', '256GB', 'SSD', 5499900, 9999000, '13.3" Retina', 89, 6],
            ['MacBook Pro 13 M1', 'Apple', 'MacBook Pro 13 M1', 'refurbished', 'a_plus', 'Apple M1', '8GB Unified', '512GB', 'SSD', 6999900, 12299000, '13.3" Retina', 93, 6],
            ['Dell XPS 13 9310', 'Dell', 'XPS 13 9310', 'refurbished', 'a', 'Intel Core i7 11th Gen', '16GB LPDDR4', '512GB', 'NVMe SSD', 5499900, 11999900, '13.4" FHD+', 86, 6],
            ['HP Pavilion 15', 'HP', 'Pavilion 15', 'second_hand', 'b', 'AMD Ryzen 5 5500U', '8GB DDR4', '512GB', 'NVMe SSD', 2699900, 5899900, '15.6" FHD', 80, 6],
            ['Lenovo IdeaPad Slim 5', 'Lenovo', 'IdeaPad Slim 5', 'open_box', 'a_plus', 'AMD Ryzen 5 7530U', '16GB DDR4', '512GB', 'NVMe SSD', 3499900, 6799900, '14" WUXGA', 100, 12],
            ['Acer Aspire 5', 'Acer', 'Aspire 5', 'second_hand', 'c', 'Intel Core i5 11th Gen', '8GB DDR4', '256GB', 'NVMe SSD', 1899900, 4499900, '15.6" HD', 74, 6],
            ['Asus ZenBook 14', 'Asus', 'ZenBook 14', 'refurbished', 'a', 'Intel Core i7 11th Gen', '16GB LPDDR4', '512GB', 'NVMe SSD', 4299900, 9499900, '14" FHD', 87, 6],
            ['Dell Inspiron 15 3511', 'Dell', 'Inspiron 15 3511', 'second_hand', 'b', 'Intel Core i5 11th Gen', '8GB DDR4', '512GB', 'NVMe SSD', 2299900, 5299900, '15.6" FHD', 78, 6],
        ];

        $brandIds = DB::table('brands')->pluck('id', 'name');
        $modelIds = DB::table('device_models')->get()->keyBy(fn ($m) => $m->name);

        foreach ($products as $i => [$title, $brand, $modelName, $condition, $grade, $cpu, $ram, $storage, $storageType, $price, $mrp, $screen, $battery, $warranty]) {
            $productId = DB::table('products')->insertGetId([
                'slug' => Str::slug($title),
                'title' => $title,
                'brand_id' => $brandIds[$brand] ?? null,
                'device_model_id' => $modelIds[$modelName]->id ?? null,
                'condition_type' => $condition, 'grade' => $grade,
                'cpu' => $cpu, 'ram' => $ram, 'storage' => $storage, 'storage_type' => $storageType,
                'screen_size' => $screen, 'resolution' => '1920x1080', 'gpu' => 'Integrated',
                'os' => str_starts_with($title, 'MacBook') ? 'macOS Sonoma' : 'Windows 11 Pro',
                'battery_health' => $battery, 'warranty_months' => $warranty,
                'accessories' => 'Laptop, charger, warranty card',
                'cosmetic_notes' => 'Minor signs of use consistent with the grade.',
                'description' => "Professionally refurbished {$title} with {$cpu}, {$ram} RAM and {$storage} {$storageType}. Tested across 40+ checkpoints including battery, keyboard, ports, display and thermals. Comes with a written {$warranty}-month warranty and GST invoice.",
                'usage_tags' => json_encode(['business', 'students']),
                'condition_report' => json_encode([
                    'screen' => 'No scratches', 'body' => 'Light wear', 'keyboard' => 'All keys working',
                    'battery' => $battery.'% health', 'ports' => 'All functional', 'webcam' => true,
                ]),
                'price' => $price, 'mrp' => $mrp, 'stock_qty' => 2 + ($i % 3),
                'sku' => 'DCL-'.strtoupper(Str::random(8)),
                'is_active' => true, 'is_featured' => $i < 6,
                'seo_title' => "Buy refurbished {$title} online",
                'seo_description' => "Refurbished {$title} with {$ram} RAM, {$storage} SSD and {$warranty}-month warranty. Free delivery, GST invoice and 7-day replacement.",
                'created_at' => now(), 'updated_at' => now(),
            ]);

            for ($u = 0; $u < 3; $u++) {
                DB::table('product_units')->insert([
                    'product_id' => $productId, 'serial_no' => 'SN-'.strtoupper(Str::random(10)),
                    'status' => $u < 2 ? 'available' : 'sold',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        DB::table('coupons')->insert([
            ['code' => 'SAVE5', 'type' => 'percent', 'value' => 5, 'min_order' => 1500000, 'max_discount' => 300000, 'usage_limit' => 500, 'used_count' => 0, 'valid_from' => now()->subDay(), 'valid_to' => now()->addMonths(3), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'FLAT1000', 'type' => 'fixed', 'value' => 100000, 'min_order' => 2000000, 'max_discount' => null, 'usage_limit' => 200, 'used_count' => 0, 'valid_from' => now()->subDay(), 'valid_to' => now()->addMonths(3), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function buyback(): void
    {
        $models = DeviceModel::with('category')->get();

        foreach ($models as $model) {
            $base = match ($model->category?->slug) {
                'macbook' => [3800000, 6200000, 4900000, 8200000][$model->id % 4],
                'mobile' => 1200000 + ($model->id % 5) * 250000,
                'tablet' => 900000 + ($model->id % 3) * 200000,
                default => 900000 + ($model->id % 6) * 150000,
            };

            DB::table('buyback_base_prices')->insert([
                'device_model_id' => $model->id, 'variant' => 'default',
                'base_price' => $base, 'floor_price' => (int) round($base * 0.45), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            if (in_array($model->category?->slug, ['mobile', 'tablet'], true)) {
                DB::table('buyback_base_prices')->insert([
                    'device_model_id' => $model->id, 'variant' => '256GB',
                    'base_price' => $base + 150000, 'floor_price' => (int) round(($base + 150000) * 0.45),
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $questions = [
            ['screen_condition', 'Is the screen free of cracks or dead pixels?', [
                ['Perfect — no scratches', 'fixed', 0],
                ['Minor scratches', 'fixed', 80000],
                ['Cracked or lines', 'fixed', 350000],
            ]],
            ['body_condition', 'What is the physical condition?', [
                ['Like new', 'fixed', 0],
                ['Light wear', 'percent', 3],
                ['Dents or heavy wear', 'percent', 10],
            ]],
            ['battery_health', 'How is the battery health?', [
                ['Above 85%', 'fixed', 0],
                ['70–85%', 'fixed', 70000],
                ['Below 70% / needs service', 'fixed', 180000],
            ]],
            ['keys_working', 'Are all keys and the trackpad working?', [
                ['Yes, all working', 'fixed', 0],
                ['A few keys fail', 'fixed', 120000],
                ['Keyboard needs replacement', 'fixed', 250000],
            ]],
            ['repairs_done', 'Has the device been opened or repaired before?', [
                ['Never opened', 'fixed', 0],
                ['Repaired by a professional', 'percent', 4],
                ['Locally repaired', 'percent', 9],
            ]],
            ['accessories', 'Do you have the charger and box?', [
                ['Charger + original box', 'fixed', 0],
                ['Charger only', 'fixed', 60000],
                ['No accessories', 'fixed', 150000],
            ]],
        ];

        foreach ($questions as $i => [$key, $question, $options]) {
            $questionId = DB::table('buyback_questions')->insertGetId([
                'category_id' => null, 'key' => $key, 'question' => $question, 'type' => 'select',
                'sort_order' => $i, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($options as $j => [$label, $type, $value]) {
                DB::table('buyback_question_options')->insert([
                    'buyback_question_id' => $questionId, 'label' => $label,
                    'deduction_type' => $type, 'deduction_value' => $value,
                    'sort_order' => $j, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function scrap(): void
    {
        $categories = [
            'Laptops' => [
                ['Laptop — complete, working', 'laptop-complete-working', 'kg', 18000],
                ['Laptop — dead / no display', 'laptop-dead', 'kg', 12000],
                ['MacBook body (aluminium)', 'macbook-body', 'kg', 21000],
            ],
            'Batteries' => [
                ['Laptop battery', 'laptop-battery', 'kg', 9000],
                ['Lithium-ion cells', 'li-ion-cells', 'kg', 15000],
                ['UPS battery', 'ups-battery', 'kg', 6500],
            ],
            'Components' => [
                ['Motherboard — laptop', 'motherboard-laptop', 'kg', 32000],
                ['RAM sticks', 'ram-sticks', 'kg', 28000],
                ['Hard disk / SSD', 'hdd-ssd', 'kg', 8000],
                ['CPU / processors', 'cpu-processors', 'kg', 65000],
                ['Copper wire & cables', 'copper-wire', 'kg', 42000],
            ],
            'Displays' => [
                ['LCD / LED monitor', 'lcd-monitor', 'kg', 4500],
                ['Laptop screen panel', 'laptop-screen-panel', 'kg', 3800],
            ],
            'Appliances' => [
                ['Printer / scanner', 'printer-scanner', 'kg', 3000],
                ['Air conditioner', 'air-conditioner', 'kg', 5500],
                ['Refrigerator', 'refrigerator', 'kg', 3200],
                ['Washing machine', 'washing-machine', 'kg', 2800],
            ],
            'Other' => [
                ['Mobile phone (scrap)', 'mobile-scrap', 'piece', 15000],
                ['Charger / adapter', 'charger-adapter', 'piece', 6000],
                ['Mixed e-waste', 'mixed-ewaste', 'kg', 2200],
            ],
        ];

        $cityIds = DB::table('cities')->pluck('id')->all();
        $sort = 0;

        foreach ($categories as $category => $items) {
            foreach ($items as [$name, $slug, $unit, $rate]) {
                $itemId = DB::table('scrap_items')->insertGetId([
                    'name' => $name, 'slug' => $slug, 'category' => $category, 'unit' => $unit,
                    'is_active' => true, 'sort_order' => $sort++,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                foreach ($cityIds as $index => $cityId) {
                    $adjusted = (int) round($rate * (1 - $index * 0.02) / 100) * 100;

                    DB::table('scrap_rates')->insert([
                        'scrap_item_id' => $itemId, 'city_id' => $cityId, 'rate' => $adjusted,
                        'effective_from' => now()->subDays(3)->toDateString(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function content(): void
    {
        $settings = [
            ['brand.name', 'Mydeviceservice.com', 'brand'],
            ['brand.phone', '+91 80 4718 2200', 'brand'],
            ['brand.email', config('brand.email'), 'brand'],
            ['brand.support_email', config('brand.support_email'), 'brand'],
            ['brand.whatsapp', '918047182200', 'brand'],
            ['stats.customers', '25,000+', 'stats'],
            ['stats.repairs', '48,000+', 'stats'],
            ['stats.rating', '4.8', 'stats'],
            ['stats.cities', '6', 'stats'],
            ['otp.test_code', '123456', 'otp'],
            ['shop.cod_max_amount', '3000000', 'shop'],
            ['shop.free_shipping_threshold', '0', 'shop'],
            ['seo.default_title', 'mydeviceservice — laptop, MacBook and desktop repairs', 'seo'],
        ];

        foreach ($settings as [$key, $value, $group]) {
            DB::table('settings')->insert([
                'key' => $key, 'value' => $value, 'group' => $group, 'type' => 'string',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $pages = [
            ['privacy-policy', 'Privacy Policy', 'How mydeviceservice collects, uses and protects your data.', '<h2>Privacy policy</h2><p>We collect only the information needed to deliver repairs and pickups: your name, contact details, address and device information. We never sell personal data. Payment data is handled by Cashfree and never stored on our servers.</p><h3>Data retention</h3><p>Booking records are retained for 8 years to satisfy tax and warranty obligations. You can request deletion of marketing preferences at any time.</p><h3>Your rights under the DPDP Act, 2023</h3><p>You may access, correct, port or erase your personal data, withdraw consent, and nominate a person to exercise your rights. Requests are actioned within 30 days. Our grievance officer is reachable at '.e(config('brand.email')).'; unresolved complaints can be escalated to the Data Protection Board of India.</p><p>We process data on the lawful bases of consent and legitimate use for services you request. Consent for marketing is separate and can be withdrawn at any time.</p><h3>Contact</h3><p>Write to '.e(config('brand.email')).' for any privacy request.</p>'],
            ['terms', 'Terms of Service', 'The terms that govern mydeviceservice services.', '<h2>Terms of service</h2><p>All repairs are subject to diagnosis. Quotes are valid for 7 days. Warranty covers the replaced part and workmanship, and excludes physical or liquid damage after service.</p><p>Buyback offers are confirmed after physical inspection. Devices with activation locks or missing components may receive a revised offer.</p><p>Every paid repair carries a 30-day warranty from handover. Diagnosis, data backup and data recovery carry no warranty.</p>'],
            ['refund-policy', 'Refund & Returns Policy', 'Returns, replacements and refunds at mydeviceservice.', '<h2>Returns and refunds</h2><p>Refurbished laptops can be returned within 7 days of delivery for a replacement or full refund if there is a functional fault. Physical damage, liquid damage and tampering void this policy.</p><p>Completed repairs are not refundable once you approve the quote and we finish the work. Money is returned only for a duplicate or wrong payment, or for an advance for work that was not done. Diagnosis is free.</p><p>Refunds are processed to the original payment method within 5–7 working days.</p>'],
            ['warranty', 'Warranty Policy', 'What is covered by mydeviceservice warranties.', '<h2>Warranty policy</h2><p>Every paid repair carries a 30-day warranty from handover. It covers the replaced part and our workmanship. Diagnosis, data backup and data recovery carry no warranty.</p><p>Warranty claims can be raised from your account. We will inspect the device and repair or replace the failed part free of charge if the fault is covered.</p>'],
            ['shipping-policy', 'Shipping & Delivery Policy', 'Delivery timelines, charges and coverage.', '<h2>Shipping</h2><p>Refurbished laptops ship free across serviceable pincodes in 2–6 working days. Orders are dispatched after payment confirmation (or COD verification) from our Bengaluru warehouse.</p><p>Every hand-over requires an OTP or signature. We do not offer insurance or declared-value cover. Store pickup is available in Bengaluru within 4 working hours of order confirmation.</p><p>Remote pincodes may need an extra 2–3 days; our team will call you if a courier surcharge applies.</p>'],
            ['cancellation-policy', 'Cancellation Policy', 'How to cancel orders, repairs and pickups.', '<h2>Cancellation</h2><p>Shop orders can be cancelled free of charge before dispatch from your account. After dispatch, the return policy applies.</p><p>Repair bookings can be cancelled before the technician is dispatched. Once a technician reaches the site, the inspection fee may apply.</p><p>Scrap and buyback pickups can be rescheduled or cancelled any time before the agent arrives. Repeated no-shows may attract a pickup fee.</p>'],
            ['ewaste-policy', 'E-Waste Policy', 'Responsible recycling, data destruction and compliance.', '<h2>E-waste policy</h2><p>We collect e-waste only through authorised channels and issue a recycling certificate for every business consignment. Household pickups receive a payment receipt and, on request, a data-destruction certificate.</p><p>Devices are wiped to NIST 800-88 purge standards before refurbishment or dismantling. Batteries, toner and CRTs are routed to CPCB-authorised recyclers; nothing is sent to landfill or informal dismantlers.</p><p>We do not accept radioactive, biomedical or explosive waste. Customers confirm lawful ownership of every item handed over.</p>'],
            ['buyback-terms', 'Buyback Terms & Conditions', 'Seller declaration, ownership and payout terms.', '<h2>Buyback terms</h2><p>By selling a device you declare that you are the lawful owner, the device is not stolen or under finance, and any activation lock, iCloud or Google account has been removed. Photo ID may be requested for high-value devices.</p><p>Quotes are indicative until physical inspection. The final offer may change if the device condition, serial number or accessories differ from the declaration.</p><p>Payouts are made by UPI or bank transfer after inspection and acceptance. Once paid, the device becomes our property and may be refurbished, sold for parts or recycled.</p><p>Devices reported stolen will be handed to law enforcement and the payout withheld.</p>'],
        ];

        foreach ($pages as [$slug, $title, $excerpt, $body]) {
            DB::table('pages')->insert([
                'slug' => $slug, 'title' => $title, 'excerpt' => $excerpt, 'body' => $body.($slug === 'privacy-policy' ? SupportPrivacy::NOTICE : ''),
                'is_published' => true, 'needs_legal_review' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $faqs = [
            ['How much does a laptop screen replacement cost?', 'Screen prices depend on the model and panel type. Entry-level 14-inch panels start around ₹3,500, while premium MacBook and OLED panels cost more. The final price is set by a written quote after diagnosis.', 'repair', 'repair', 1],
            ['Do you pick up the device from home?', 'Yes. Our own staff collect and return devices inside Bengaluru city limits. Choose pickup and drop while booking. Any charge is shown before you confirm.', 'repair', 'repair', 2],
            ['Is diagnosis free?', 'Yes. Diagnosis is free in every mode. If you decline the quote, you pay nothing and we return your device.', 'repair', 'repair', 3],
            ['What warranty do I get on repairs?', 'Every paid repair carries a 30-day warranty from handover. It covers the replaced part and our workmanship. Diagnosis, data backup and data recovery carry no warranty.', 'repair', 'repair', 4],
            ['How do you calculate buyback price?', 'We start from the current resale value of the model and deduct for screen condition, body wear, battery health, keyboard issues and missing accessories. The estimate you see online is the same formula our agent uses.', 'sell', 'sell', 1],
            ['When do I get paid for a buyback?', 'Payment is made by UPI or bank transfer before the agent leaves with the device, once you accept the final offer after inspection.', 'sell', 'sell', 2],
            ['Do you wipe my data?', 'Yes. Every device is wiped using NIST 800-88 aligned methods before refurbishing or recycling. Businesses can request a serial-wise data destruction certificate.', 'sell', 'sell', 3],
            ['How are scrap rates decided?', 'Rates follow commodity prices for copper, aluminium, lithium and precious metals, adjusted for city logistics. Rates are reviewed weekly.', 'ewaste', 'home', 1],
            ['Do you collect large appliances?', 'Yes, we collect air conditioners, refrigerators, washing machines and printers for bulk and household pickups, subject to weight and access.', 'ewaste', 'home', 2],
            ['Do you provide recycling certificates?', 'Yes. Every business disposal includes a recycling certificate, and data-bearing devices receive a data destruction certificate with serial numbers.', 'ewaste', 'home', 3],
            ['What payment methods do you accept?', 'Online payments are processed by Cashfree. You can pay by UPI, card or netbanking. We do not store your card or UPI credentials. At the shop you can also pay by cash or UPI.', 'shop', 'home', 4],
            ['Can I return a refurbished laptop?', 'Yes, within 7 days of delivery for a functional fault. We arrange free pickup and either replace the unit or refund the full amount.', 'shop', 'home', 5],
        ];

        foreach ($faqs as [$question, $answer, $category, $page, $sort]) {
            DB::table('faqs')->insert([
                'question' => $question, 'answer' => $answer, 'category' => $category,
                'page' => $page, 'sort_order' => $sort, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $testimonials = [
            ['Ananya Rao', 'Bengaluru', 'Laptop screen replacement', 5, 'Booked at 10am, technician arrived by 2pm and replaced the screen at my desk. The final price matched the online quote exactly.'],
            ['Rohit Menon', 'Hyderabad', 'Buyback', 5, 'Sold my old MacBook Air. The pickup agent was on time, checked everything in ten minutes and the UPI transfer landed before he left.'],
            ['Priya Nair', 'Chennai', 'E-waste pickup', 5, 'Cleared out two old laptops and a box of cables. They weighed everything in front of me and paid instantly. Got a data destruction certificate too.'],
            ['Karthik Shetty', 'Bengaluru', 'Motherboard repair', 4, 'A local shop said my ThinkPad board was unrepairable. mydeviceservice fixed it in three days for less than half the cost of a new board.'],
            ['Sneha Kulkarni', 'Pune', 'Battery replacement', 5, 'Battery health went from 62% to 97%. Transparent pricing and a proper invoice for my company reimbursement.'],
            ['Arjun Verma', 'Delhi', 'Refurbished laptop', 5, 'Bought a refurbished EliteBook. Cosmetically it looks new, battery lasts a full workday, and the condition report was accurate.'],
        ];

        foreach ($testimonials as [$name, $city, $service, $rating, $comment]) {
            DB::table('testimonials')->insert([
                'name' => $name, 'city' => $city, 'service' => $service, 'rating' => $rating,
                'comment' => $comment, 'is_featured' => true, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('banners')->insert([
            'title' => 'Doorstep laptop repair', 'subtitle' => 'Free diagnosis · Upfront quote · Written warranty',
            'link' => '/repair', 'cta_text' => 'Book a repair', 'position' => 'home',
            'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $categories = ['Buying guides', 'Repair guides', 'Sustainability'];
        $categoryIds = [];
        foreach ($categories as $name) {
            $categoryIds[$name] = DB::table('post_categories')->insertGetId([
                'name' => $name, 'slug' => Str::slug($name),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $posts = [
            ['How to check a refurbished laptop before buying', 'Buying guides', 'A 10-point checklist that separates a genuinely refurbished laptop from a hastily cleaned used one.', '<p>Buying refurbished is the cheapest way to get a capable laptop, but “refurbished” means different things to different sellers. Here is the checklist we use internally.</p><h3>1. Battery health</h3><p>Ask for the battery cycle count and design capacity. Anything above 80% health is usable; above 90% is excellent.</p><h3>2. Screen uniformity</h3><p>Open a white image full screen and look for yellow patches, dead pixels and pressure marks.</p><h3>3. Ports and keyboard</h3><p>Test every USB port, the HDMI output, the headphone jack and every key. A failing keyboard is the most common hidden defect.</p><h3>4. Hinges and chassis</h3><p>Open and close the lid slowly. Wobbly hinges indicate a drop or a worn chassis.</p><h3>5. Service history</h3><p>A serious seller will tell you what was replaced — battery, SSD, keyboard — and back it with a written warranty.</p>'],
            ['Laptop battery myths that cost you money', 'Repair guides', 'Should you keep it plugged in? Is fast charging harmful? We separate battery facts from folklore.', '<p>Battery advice is full of folklore. Here is what actually matters for a modern lithium-ion laptop battery.</p><h3>Myth: keep it plugged in at 100%</h3><p>Constant full charge accelerates wear. Most business laptops let you cap charging at 80% in BIOS or vendor software — use it if you mostly work at a desk.</p><h3>Myth: drain it fully once a month</h3><p>Full discharge cycles were relevant to nickel batteries. Lithium-ion cells age faster at both extremes; staying between 20% and 85% is gentler.</p><h3>Myth: fast charging ruins batteries</h3><p>Well-designed fast charging manages heat. The real enemy is heat: don’t charge a laptop inside a bag or on a bed.</p>'],
            ['What happens to your old laptop after pickup', 'Sustainability', 'From data wipe to material recovery — the actual journey of a device collected by mydeviceservice.', '<p>Every device we collect goes through a documented path. Understanding it helps you ask the right questions of any recycler.</p><h3>1. Intake and data wipe</h3><p>Devices are logged by serial number. Drives are wiped to NIST 800-88 aligned standards or physically shredded, and the method is recorded.</p><h3>2. Triage</h3><p>Devices that can be economically repaired are refurbished and resold with a warranty. The rest are dismantled.</p><h3>3. Material recovery</h3><p>Copper, aluminium, steel and precious metals are recovered by authorised partners. Lithium cells go to dedicated battery recyclers.</p><h3>4. Certification</h3><p>Businesses receive a recycling certificate plus a data destruction certificate listing every serial number.</p>'],
        ];

        foreach ($posts as $i => [$title, $category, $excerpt, $body]) {
            DB::table('posts')->insert([
                'slug' => Str::slug($title), 'title' => $title,
                'post_category_id' => $categoryIds[$category],
                'excerpt' => $excerpt, 'body' => $body,
                'is_published' => true, 'published_at' => now()->subDays($i * 4 + 2),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function business(): void
    {
        $plans = [
            ['Essential AMC', 'essential-amc', 'Preventive maintenance twice a year with priority repair slots.', 149900, 5, 12, ['2 preventive visits', 'Priority scheduling', '10% off parts']],
            ['Business AMC', 'business-amc', 'Quarterly maintenance, unlimited remote support and on-site response.', 249900, 10, 12, ['4 preventive visits', 'On-site response in 24h', '15% off parts', 'Loaner device']],
            ['Enterprise AMC', 'enterprise-amc', 'Dedicated account manager and 8-hour on-site SLA.', 399900, 25, 12, ['Monthly visits', '8h on-site SLA', '20% off parts', 'Quarterly asset audit']],
        ];

        foreach ($plans as [$name, $slug, $description, $price, $minDevices, $duration, $features]) {
            DB::table('amc_plans')->insert([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'price_per_device' => $price, 'min_devices' => $minDevices,
                'duration_months' => $duration, 'features' => json_encode($features),
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Roles and permissions only: shared by the demo seeder and ProductionSeeder.
     */
    public function seedAccessControl(): void
    {
        $roles = ['super_admin', 'admin', 'store_manager', 'technician', 'pickup_agent', 'customer', 'business_customer'];

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
        }

        $permissions = [
            'repair.view', 'repair.assign', 'repair.quote', 'repair.update',
            'order.view', 'order.ship', 'order.refund',
            'buyback.view', 'buyback.inspect', 'buyback.pay',
            'scrap.view', 'scrap.weigh', 'scrap.pay',
            'catalog.manage', 'content.manage', 'settings.manage', 'reports.view',
            'users.manage', 'finance.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findByName('super_admin', 'web')->syncPermissions($permissions);
        // Only the platform owner may manage staff accounts and roles.
        Role::findByName('admin', 'web')->syncPermissions(array_values(array_diff($permissions, ['users.manage'])));
        Role::findByName('store_manager', 'web')->syncPermissions(['repair.view', 'repair.assign', 'order.view', 'buyback.view', 'scrap.view', 'reports.view', 'catalog.manage']);
        Role::findByName('technician', 'web')->syncPermissions(['repair.view', 'repair.quote', 'repair.update']);
        Role::findByName('pickup_agent', 'web')->syncPermissions(['buyback.view', 'buyback.inspect', 'buyback.pay', 'scrap.view', 'scrap.weigh', 'scrap.pay']);
        SupportConfiguration::install();
    }

    private function accessAndUsers(): void
    {
        $this->seedAccessControl();

        // Never create demo accounts (or their sample records) on a production install.
        if (app()->environment('production')) {
            return;
        }

        $cityId = DB::table('cities')->where('slug', 'bengaluru')->value('id');
        $bengaluru = DB::table('cities')->where('slug', 'bengaluru')->value('id');

        $users = [
            ['Admin', '9000000001', 'admin@devicecare.in', 'staff', null, 'super_admin'],
            ['Ravi Kumar', '9000000002', 'technician@devicecare.in', 'staff', null, 'technician'],
            ['Meena Joseph', '9000000003', 'agent@devicecare.in', 'staff', null, 'pickup_agent'],
            ['Demo Customer', '9000000004', 'customer@devicecare.in', 'customer', 1, 'customer'],
            ['Ananya Rao', '9000000005', 'ananya@example.com', 'customer', 0, 'customer'],
            ['Rohit Menon', '9000000006', 'rohit@example.com', 'customer', 0, 'customer'],
            ['Support Agent', '9000000008', 'support-agent@example.test', 'staff', null, 'support_agent'],
            ['Store Manager', '9000000007', 'store@devicecare.in', 'staff', null, 'store_manager'],
        ];

        foreach ($users as [$name, $phone, $email, $type, $reward, $role]) {
            $id = DB::table('users')->insertGetId([
                'name' => $name, 'phone' => $phone, 'email' => $email,
                'phone_verified_at' => now(), 'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'type' => $type, 'city_id' => $bengaluru,
                'is_active' => true, 'reward_points' => $reward ?? 0,
                'referral_code' => strtoupper(Str::random(8)),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            User::find($id)?->assignRole($role);
        }

        $customer = User::where('phone', '9000000004')->first();

        if ($customer) {
            DB::table('addresses')->insert([
                'user_id' => $customer->id, 'label' => 'Home', 'name' => $customer->name,
                'phone' => $customer->phone, 'line1' => 'Flat 402, Prestige Residency',
                'line2' => '12th Main, Indiranagar', 'landmark' => 'Near Metro Station',
                'city_id' => $bengaluru, 'pincode' => '560038', 'is_default' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function samples(): void
    {
        $customer = User::where('phone', '9000000004')->first();
        $technician = User::where('phone', '9000000002')->first();
        $agent = User::where('phone', '9000000003')->first();

        if (! $customer) {
            return;
        }

        $laptop = DB::table('device_categories')->where('slug', 'laptop')->first();
        $dell = DB::table('brands')->where('slug', 'dell')->first();
        $latitude = DB::table('device_models')->where('slug', 'latitude-5420')->where('brand_id', $dell->id)->first();
        $cityId = DB::table('cities')->where('slug', 'bengaluru')->value('id');
        $slotId = DB::table('time_slots')->where('service_type', 'repair')->value('id');

        $jobId = DB::table('repair_jobs')->insertGetId([
            'code' => CodeGenerator::next('RPR'),
            'user_id' => $customer->id,
            'device_category_id' => $laptop->id,
            'brand_id' => $dell->id,
            'device_model_id' => $latitude->id,
            'device_details' => json_encode(['device' => 'Dell Latitude 5420', 'issue' => 'Screen flickers when the lid moves']),
            'service_mode' => ServiceMode::Doorstep->value,
            'pincode' => '560038',
            'slot_date' => now()->addDay()->toDateString(),
            'time_slot_id' => $slotId,
            'technician_id' => $technician?->id,
            'status' => RepairStatus::TechnicianAssigned->value,
            'inspection_fee' => 0, 'services_total' => 0, 'parts_total' => 0, 'total' => 0,
            'payment_status' => PaymentStatus::Pending->value,
            'warranty_days' => 30,
            'approval_token' => Str::random(40),
            'created_at' => now()->subHours(6), 'updated_at' => now(),
        ]);

        DB::table('repair_status_logs')->insert([
            ['repair_job_id' => $jobId, 'status' => RepairStatus::Booked->value, 'note' => 'Booking received', 'changed_by' => null, 'created_at' => now()->subHours(6), 'updated_at' => now()->subHours(6)],
            ['repair_job_id' => $jobId, 'status' => RepairStatus::TechnicianAssigned->value, 'note' => 'Ravi assigned', 'changed_by' => null, 'created_at' => now()->subHours(4), 'updated_at' => now()->subHours(4)],
        ]);

        // Demo jobs in the two statuses the field team works from most: a quote
        // waiting on the customer and a finished device waiting for hand-over.
        $quoteJobId = DB::table('repair_jobs')->insertGetId([
            'code' => CodeGenerator::next('RPR'),
            'user_id' => $customer->id,
            'device_category_id' => $laptop->id,
            'brand_id' => $dell->id,
            'device_model_id' => $latitude->id,
            'device_details' => json_encode(['device' => 'Dell Latitude 5420', 'issue' => 'Battery drains within an hour']),
            'service_mode' => ServiceMode::Doorstep->value,
            'pincode' => '560038',
            'slot_date' => now()->addDay()->toDateString(),
            'time_slot_id' => $slotId,
            'technician_id' => $technician?->id,
            'status' => RepairStatus::QuoteSent->value,
            'diagnosis' => 'Battery health at 61%. Replacement recommended.',
            'quote_amount' => 380000, 'quote_sent_at' => now()->subHours(2),
            'inspection_fee' => 0, 'services_total' => 380000, 'parts_total' => 0, 'total' => 380000,
            'payment_status' => PaymentStatus::Pending->value,
            'warranty_days' => 90,
            'approval_token' => Str::random(40),
            'created_at' => now()->subDays(2), 'updated_at' => now(),
        ]);

        DB::table('repair_status_logs')->insert([
            ['repair_job_id' => $quoteJobId, 'status' => RepairStatus::TechnicianAssigned->value, 'note' => 'Ravi assigned', 'changed_by' => null, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()],
            ['repair_job_id' => $quoteJobId, 'status' => RepairStatus::QuoteSent->value, 'note' => 'Quote sent for approval', 'changed_by' => null, 'created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2)],
        ]);

        $readyJobId = DB::table('repair_jobs')->insertGetId([
            'code' => CodeGenerator::next('RPR'),
            'user_id' => $customer->id,
            'device_category_id' => $laptop->id,
            'brand_id' => $dell->id,
            'device_model_id' => $latitude->id,
            'device_details' => json_encode(['device' => 'Dell Latitude 5420', 'issue' => 'Keyboard replacement']),
            'service_mode' => ServiceMode::PickupDrop->value,
            'pincode' => '560038',
            'slot_date' => now()->toDateString(),
            'time_slot_id' => $slotId,
            'technician_id' => $technician?->id,
            'status' => RepairStatus::Ready->value,
            'diagnosis' => 'Keyboard replaced and tested.',
            'quote_amount' => 420000, 'quote_sent_at' => now()->subDays(2), 'approved_at' => now()->subDays(2),
            'inspection_fee' => 0, 'services_total' => 420000, 'parts_total' => 0, 'total' => 420000,
            'payment_status' => PaymentStatus::Pending->value,
            'warranty_days' => 90,
            'approval_token' => Str::random(40),
            'delivery_otp' => '654321',
            'delivery_otp_expires_at' => now()->addMinutes(30),
            'created_at' => now()->subDays(4), 'updated_at' => now(),
        ]);

        DB::table('repair_status_logs')->insert([
            ['repair_job_id' => $readyJobId, 'status' => RepairStatus::Approved->value, 'note' => 'Quote approved', 'changed_by' => null, 'created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)],
            ['repair_job_id' => $readyJobId, 'status' => RepairStatus::Ready->value, 'note' => 'Ready for hand-over', 'changed_by' => null, 'created_at' => now()->subHour(), 'updated_at' => now()->subHour()],
        ]);

        $product = DB::table('products')->where('slug', 'hp-elitebook-840-g8')->first();

        if ($product) {
            $orderId = DB::table('orders')->insertGetId([
                'code' => CodeGenerator::next('ORD'),
                'user_id' => $customer->id,
                'status' => OrderStatus::Delivered->value,
                'payment_status' => PaymentStatus::Paid->value,
                'payment_method' => PaymentMethod::Razorpay->value,
                'subtotal' => $product->price, 'discount' => 0, 'shipping' => 0,
                'tax' => (int) round($product->price * 18 / 118), 'total' => $product->price,
                'shipping_address' => json_encode(['name' => $customer->name, 'line1' => 'Flat 402, Prestige Residency', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560038', 'phone' => $customer->phone]),
                'billing_address' => json_encode(['name' => $customer->name, 'line1' => 'Flat 402, Prestige Residency', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560038']),
                'customer_name' => $customer->name, 'customer_phone' => $customer->phone,
                'customer_email' => $customer->email, 'delivery_type' => 'shipping',
                'razorpay_order_id' => 'order_demo_'.Str::random(10), 'razorpay_payment_id' => 'pay_demo_'.Str::random(10),
                'paid_at' => now()->subDays(6), 'shipped_at' => now()->subDays(5), 'delivered_at' => now()->subDays(3),
                'created_at' => now()->subDays(7), 'updated_at' => now(),
            ]);

            $capture = DB::table('orders')->find($orderId);
            DB::table('payments')->insert([
                'payable_type' => Order::class, 'payable_id' => $orderId,
                'gateway' => 'razorpay', 'gateway_id' => $capture->razorpay_payment_id,
                'gateway_order_id' => $capture->razorpay_order_id, 'method' => 'razorpay',
                'amount' => $product->price, 'status' => 'paid', 'created_at' => $capture->paid_at, 'updated_at' => now(),
            ]);

            DB::table('order_items')->insert([
                'order_id' => $orderId, 'product_id' => $product->id, 'title' => $product->title,
                'price' => $product->price, 'qty' => 1,
                'tax' => (int) round($product->price * 18 / 118), 'total' => $product->price,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $air = DB::table('device_models')->where('slug', 'macbook-air-m1')->first();
        $apple = DB::table('brands')->where('slug', 'apple')->first();

        if ($air) {
            $base = DB::table('buyback_base_prices')->where('device_model_id', $air->id)->value('base_price');

            DB::table('buyback_requests')->insert([
                'code' => CodeGenerator::next('SEL'),
                'user_id' => $customer->id, 'device_model_id' => $air->id, 'variant' => 'default',
                'answers' => json_encode([]), 'estimated_price' => (int) $base,
                'final_price' => null, 'agent_id' => $agent?->id,
                'address_snapshot' => json_encode(['name' => $customer->name, 'phone' => $customer->phone, 'line1' => 'Flat 402, Prestige Residency', 'city' => 'Bengaluru', 'pincode' => '560038']),
                'pincode' => '560038', 'slot_date' => now()->addDays(2)->toDateString(),
                'status' => BuybackStatus::AgentAssigned->value,
                'seller_name' => $customer->name, 'seller_phone' => $customer->phone, 'seller_email' => $customer->email,
                'created_at' => now()->subDay(), 'updated_at' => now(),
            ]);
        }

        $battery = DB::table('scrap_items')->where('slug', 'laptop-battery')->first();
        $laptopScrap = DB::table('scrap_items')->where('slug', 'laptop-dead')->first();

        if ($battery && $laptopScrap) {
            $pickupId = DB::table('scrap_pickups')->insertGetId([
                'code' => CodeGenerator::next('SCR'),
                'user_id' => $customer->id, 'type' => 'household',
                'address_snapshot' => json_encode(['name' => $customer->name, 'phone' => $customer->phone, 'line1' => 'Flat 402, Prestige Residency', 'city' => 'Bengaluru', 'pincode' => '560038']),
                'pincode' => '560038', 'slot_date' => now()->addDays(2)->toDateString(),
                'agent_id' => $agent?->id,
                'status' => ScrapStatus::Requested->value,
                'estimated_amount' => 18000 * 2 + 12000,
                'final_amount' => 0, 'weight_total' => 0,
                'customer_name' => $customer->name, 'customer_phone' => $customer->phone,
                'created_at' => now()->subDay(), 'updated_at' => now(),
            ]);

            DB::table('scrap_pickup_items')->insert([
                ['scrap_pickup_id' => $pickupId, 'scrap_item_id' => $battery->id, 'qty_estimated' => 2, 'rate' => 9000, 'amount' => 18000, 'created_at' => now(), 'updated_at' => now()],
                ['scrap_pickup_id' => $pickupId, 'scrap_item_id' => $laptopScrap->id, 'qty_estimated' => 1, 'rate' => 12000, 'amount' => 12000, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    private function notifications(): void
    {
        $templates = [
            ['otp_login', 'sms', null, 'Your Mydeviceservice.com verification code is {{code}}. Valid for 10 minutes.'],
            ['repair_booked', 'sms', null, 'Hi {{name}}, your repair {{code}} is booked. Track: {{track_url}}'],
            ['repair_booked', 'mail', 'Your repair is booked — {{code}}', 'Hi {{name}}, we have received your repair booking {{code}}. Our technician will contact you shortly.'],
            ['quote_sent', 'sms', null, 'Quote of {{amount}} is ready for repair {{code}}. Approve: {{approve_url}}'],
            ['repair_completed', 'sms', null, 'Repair {{code}} is complete. Total {{amount}}. Thank you for choosing Mydeviceservice.com.'],
            ['buyback_requested', 'sms', null, 'Hi {{name}}, buyback request {{code}} received. Estimated {{amount}}. Track: {{track_url}}'],
            ['buyback_offer', 'sms', null, 'Final offer for {{code}} is {{amount}}. Accept in your account.'],
            ['buyback_paid', 'sms', null, 'Payment of {{amount}} completed for {{code}} via {{method}}.'],
            ['scrap_scheduled', 'sms', null, 'Scrap pickup {{code}} scheduled. Estimated {{amount}}. Track: {{track_url}}'],
            ['scrap_paid', 'sms', null, 'Pickup {{code}} complete. {{amount}} paid via {{method}}.'],
            ['order_placed', 'mail', 'Order confirmed — {{code}}', 'Thanks {{name}}! Your order {{code}} for {{amount}} is confirmed.'],
            ['order_shipped', 'sms', null, 'Order {{code}} shipped. Tracking: {{tracking}}'],
            ['certificate_issued', 'mail', 'Your {{type}} certificate', 'Certificate {{number}} is ready. Download: {{download_url}}. Verify: {{verify_url}}'],
            ['contact_message', 'mail', 'New contact enquiry', 'From {{name}} ({{phone}}): {{message}}'],
            ['business_quote_received', 'mail', 'Business enquiry {{code}}', 'New enquiry from {{company}} ({{name}}).'],
            ['amc_purchased', 'mail', 'Your AMC {{code}} is active', 'Hi {{name}}, {{plan}} is active for {{company}} until {{end_date}}. Contract value {{amount}}.'],
            ['amc_expiring', 'mail', 'AMC {{code}} expires soon', 'Hi {{name}}, {{plan}} for {{company}} expires on {{end_date}}. Renew to keep priority support.'],
            ['repair_delivery_otp', 'sms', 'Your Mydeviceservice.com delivery code', 'Hi {{name}}, your device for {{repair_code}} is ready. Share code {{code}} with the technician at hand-over. Valid {{minutes}} minutes.'],
        ];

        foreach ($templates as [$key, $channel, $subject, $body]) {
            DB::table('notification_templates')->insert([
                'key' => $key, 'channel' => $channel, 'subject' => $subject, 'body' => $body,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
