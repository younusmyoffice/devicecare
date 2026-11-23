<?php

use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed();
});

it('serves every public page', function () {
    $product = Product::active()->firstOrFail();
    $post = Post::where('is_published', true)->firstOrFail();

    $paths = [
        '/',
        '/repair',
        '/repair/book',
        '/laptops',
        '/laptops/refurbished',
        '/laptops/second-hand',
        '/laptops/'.$product->slug,
        '/laptops/compare',
        '/cart',
        '/sell',
        '/sell/quote',
        '/e-waste',
        '/e-waste/household',
        '/e-waste/business',
        '/e-waste/data-destruction',
        '/e-waste/schedule-pickup',
        '/scrap-rates',
        '/business',
        '/track',
        '/locations/'.City::active()->firstOrFail()->slug,
        '/blog',
        '/blog/'.$post->slug,
        '/about',
        '/faq',
        '/reviews',
        '/contact',
        '/become-a-partner',
        '/login',
        '/sitemap.xml',
        '/robots.txt',
        '/up',
    ];

    foreach ($paths as $path) {
        $this->get($path)->assertSuccessful();
    }
});

it('serves every catalog, model and repair page', function () {
    $category = DeviceCategory::active()->firstOrFail();
    $brand = Brand::active()->firstOrFail();
    $model = DeviceModel::active()->firstOrFail();

    foreach ([
        '/repair/'.$category->slug,
        '/repair/'.$category->slug.'/'.$brand->slug,
    ] as $path) {
        $this->get($path)->assertSuccessful();
    }

    $matching = DeviceModel::active()
        ->where('category_id', $category->id)
        ->where('brand_id', $brand->id)
        ->first();

    if ($matching) {
        $this->get('/repair/'.$category->slug.'/'.$brand->slug.'/'.$matching->slug)->assertSuccessful();
    }

    $this->get('/sell/'.$model->category->slug.'/'.$model->brand->slug.'/'.$model->slug)->assertSuccessful();
});

it('opens every admin resource list and create screen', function () {
    $admin = User::where('phone', '9000000001')->firstOrFail();
    $this->actingAs($admin);

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => $route->getName() && str_starts_with($route->getName(), 'filament.admin.resources.'))
        ->filter(fn ($route) => str_ends_with($route->getName(), '.index') || str_ends_with($route->getName(), '.create'));

    expect($routes->count())->toBeGreaterThan(50);

    foreach ($routes as $route) {
        $this->get('/'.ltrim($route->uri(), '/'))
            ->assertSuccessful();
    }
});

it('opens the technician dashboard and lists', function () {
    $technician = User::where('phone', '9000000002')->firstOrFail();

    $this->actingAs($technician)->get('/technician')->assertSuccessful();
    $this->actingAs($technician)->get('/technician/repair-jobs')->assertSuccessful();
});

it('opens the pickup agent dashboard and lists', function () {
    $agent = User::where('phone', '9000000003')->firstOrFail();

    $this->actingAs($agent)->get('/agent')->assertSuccessful();
    $this->actingAs($agent)->get('/agent/buyback-requests')->assertSuccessful();
    $this->actingAs($agent)->get('/agent/scrap-pickups')->assertSuccessful();
});

it('redirects guests away from the account area and panels', function () {
    foreach (['/account', '/account/repairs', '/account/orders', '/account/referrals', '/admin', '/technician', '/agent'] as $path) {
        $response = $this->get($path);
        expect($response->status())->toBeIn([302, 301]);
    }
});
