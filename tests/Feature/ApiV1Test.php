<?php

use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed();
});

it('sends and verifies an OTP, returning a Sanctum token', function () {
    $this->postJson('/api/v1/auth/otp', ['phone' => '9876500011'])
        ->assertOk()
        ->assertJsonStructure(['message', 'expires_in']);

    $response = $this->postJson('/api/v1/auth/verify', [
        'phone' => '9876500011',
        'code' => '123456',
        'name' => 'API Customer',
    ])->assertCreated();

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
    expect($response->json('user.name'))->toBe('API Customer');
    expect($response->json('user.referral_code'))->toBeString();

    $token = $response->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.name', 'API Customer');
});

it('rejects an invalid OTP', function () {
    $this->postJson('/api/v1/auth/verify', [
        'phone' => '9876500012',
        'code' => '000000',
    ])->assertStatus(422);
});

it('serves the catalog, products and scrap rates without authentication', function () {
    $this->getJson('/api/v1/catalog/categories')->assertOk()->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    $this->getJson('/api/v1/catalog/brands')->assertOk();
    $this->getJson('/api/v1/catalog/models')->assertOk();
    $this->getJson('/api/v1/catalog/cities')->assertOk();
    $this->getJson('/api/v1/scrap/rates')->assertOk()->assertJsonStructure(['city_id', 'data' => [['id', 'name', 'unit', 'rate' => ['paise', 'formatted']]]]);

    $this->getJson('/api/v1/products?sort=price_asc&per_page=3')
        ->assertOk()
        ->assertJsonStructure(['data' => [['slug', 'title', 'price' => ['paise', 'formatted']]]])
        ->assertJsonCount(3, 'data');
});

it('adds to cart and places a cash-on-delivery order through the API', function () {
    $user = User::factory()->create();
    $product = Product::active()->firstOrFail();
    $product->update(['price' => 1000000, 'stock_qty' => 5]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'qty' => 1])
        ->assertCreated()
        ->assertJsonPath('items.0.product_id', $product->id);

    $cart = $this->getJson('/api/v1/cart')->assertOk();
    expect($cart->json('totals.total.paise'))->toBe(1000000);

    $order = $this->postJson('/api/v1/orders', [
        'payment_method' => 'cod',
        'customer_name' => 'API Buyer',
        'customer_phone' => '9876500013',
        'shipping_address' => [
            'line1' => '1 Test Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
            'phone' => '9876500013',
        ],
    ])->assertCreated();

    expect($order->json('data.code'))->toStartWith('ORD-');
    expect($order->json('payment'))->toBeNull();

    $code = $order->json('data.code');

    $this->getJson('/api/v1/orders/'.$code)->assertOk()->assertJsonPath('data.code', $code);
    $this->getJson('/api/v1/track/'.$code)->assertOk()->assertJsonPath('type', 'order');
    expect(Order::where('code', $code)->exists())->toBeTrue();
    expect($product->fresh()->stock_qty)->toBe(4);
});

it('books a repair through the API and returns its timeline', function () {
    $category = DeviceCategory::active()->firstOrFail();
    $brand = Brand::active()->firstOrFail();
    $service = Service::active()->firstOrFail();
    $city = City::active()->firstOrFail();

    $response = $this->postJson('/api/v1/repair/bookings', [
        'device_category_id' => $category->id,
        'brand_id' => $brand->id,
        'service_ids' => [$service->id],
        'service_mode' => 'doorstep',
        'customer_name' => 'Repair Guest',
        'customer_phone' => '9876500014',
        'address' => [
            'line1' => '12 MG Road',
            'city_id' => $city->id,
            'pincode' => '560001',
        ],
    ])->assertCreated();

    $code = $response->json('data.code');

    expect($code)->toStartWith('RPR-');

    $this->getJson('/api/v1/track/'.$code)->assertOk()->assertJsonPath('type', 'repair');
    $this->getJson('/api/v1/repair/bookings/'.$code.'?phone=9876500014')->assertOk();
});

it('returns a buyback estimate and creates a request', function () {
    $model = DeviceModel::whereHas('buybackPrices', fn ($q) => $q->where('is_active', true))->firstOrFail();

    $quote = $this->postJson('/api/v1/buyback/quote', ['device_model_id' => $model->id, 'answers' => []])
        ->assertOk()
        ->assertJsonStructure(['base' => ['paise', 'formatted'], 'estimate' => ['paise', 'formatted'], 'floor']);

    expect($quote->json('estimate.paise'))->toBeGreaterThan(0);

    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/buyback/requests', [
        'device_model_id' => $model->id,
        'answers' => [],
        'seller_name' => 'API Seller',
        'seller_phone' => '9876500015',
        'address' => ['line1' => '4 Residency Road', 'pincode' => '560025'],
    ])->assertCreated()->assertJsonPath('data.status', 'requested');

    $this->getJson('/api/v1/me/buybacks')->assertOk()->assertJsonCount(1, 'data');
});

it('creates a scrap pickup from the public rate card', function () {
    $city = City::active()->firstOrFail();
    $rates = $this->getJson('/api/v1/scrap/rates?city_id='.$city->id)->assertOk();

    $itemId = $rates->json('data.0.id');

    $this->postJson('/api/v1/scrap/pickups', [
        'customer_name' => 'Scrap Guest',
        'customer_phone' => '9876500016',
        'city_id' => $city->id,
        'address' => ['line1' => '9 Church Street', 'pincode' => '560001'],
        'items' => [$itemId => 3],
    ])->assertCreated()->assertJsonPath('data.status', 'requested');
});

it('requires a token for private endpoints', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->getJson('/api/v1/cart')->assertUnauthorized();
    $this->postJson('/api/v1/orders', [])->assertUnauthorized();
});
