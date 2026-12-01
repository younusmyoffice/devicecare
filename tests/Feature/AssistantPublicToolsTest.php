<?php

use App\Models\AiConversation;
use App\Models\Brand;
use App\Models\BuybackBasePrice;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Faq;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\ScrapItem;
use App\Models\ScrapRate;
use App\Models\Service;
use App\Services\Ai\ToolRegistry;
use Illuminate\Validation\ValidationException;

it('retrieves only published help through the configured registry', function () {
    foreach ([true, false] as $active) {
        Faq::create(['question' => 'Warranty conditions?', 'answer' => $active ? 'Public answer' : 'Draft answer', 'is_active' => $active]);
    }
    $result = app(ToolRegistry::class)->execute(new AiConversation, 'search_help', ['query' => 'warranty']);
    expect(array_column($result['faqs'], 'answer'))->toBe(['Public answer']);
});

it('rejects malformed public lookups before executing them', function (string $name, array $input) {
    app(ToolRegistry::class)->execute(new AiConversation, $name, $input);
})->with([
    ['check_pincode', ['pincode' => 'abc']],
    ['product_search', ['query' => 'Laptop', 'budget_rupees' => -1]],
    ['search_help', ['query' => 'a']],
    ['scrap_rates', ['city' => '', 'category' => 'paper']],
    ['repair_price_estimate', ['city' => '', 'service' => 'repair', 'model' => 'x']],
    ['buyback_estimate', ['model' => 'x', 'answers' => '[]']],
])->throws(ValidationException::class);

it('reads customer-visible prices and availability from the catalog', function () {
    $city = City::create(['name' => 'Bengaluru', 'slug' => 'bengaluru']);
    Pincode::create(['city_id' => $city->id, 'pincode' => '560001', 'delivery' => true]);
    $category = DeviceCategory::create(['name' => 'Laptop', 'slug' => 'laptop']);
    $brand = Brand::create(['name' => 'Example', 'slug' => 'example']);
    $model = DeviceModel::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Model A', 'slug' => 'model-a']);
    Service::create(['category_id' => $category->id, 'name' => 'Screen', 'slug' => 'screen', 'base_price' => 50000]);
    BuybackBasePrice::create(['device_model_id' => $model->id, 'base_price' => 250000, 'floor_price' => 50000]);
    $item = ScrapItem::create(['name' => 'Paper', 'slug' => 'paper', 'category' => 'paper', 'unit' => 'kg']);
    ScrapRate::create(['scrap_item_id' => $item->id, 'city_id' => $city->id, 'rate' => 800, 'effective_from' => today()]);
    $laptop = Product::factory()->create(['title' => 'Example laptop', 'price' => 1500000]);
    Product::factory()->inactive()->create(['title' => 'Example draft', 'price' => 500]);
    $lookup = fn ($name, $input) => app(ToolRegistry::class)->execute(new AiConversation, $name, $input);
    expect($lookup('check_pincode', ['pincode' => '560001'])['services'])->toContain('delivery')
        ->and($lookup('repair_price_estimate', ['model' => 'model-a', 'service' => 'screen', 'city' => 'bengaluru'])['range_paise'])->toBe(['min' => 40000, 'max' => 80000])
        ->and($lookup('buyback_estimate', ['model' => 'model-a', 'answers' => '{}'])['estimate_paise'])->toBe(250000)
        ->and($lookup('scrap_rates', ['city' => 'bengaluru', 'category' => 'paper'])['rates'][0]['rate'])->toBe(800)
        ->and(array_column($lookup('product_search', ['query' => 'Example', 'budget_rupees' => 15000])['products'], 'link'))->toBe([route('laptops.show', $laptop)]);
});
