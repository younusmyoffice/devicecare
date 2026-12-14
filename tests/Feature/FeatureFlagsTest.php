<?php

use App\Filament\Admin\Pages\BulkMedia;
use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\User;
use App\Services\Ai\ToolRegistry;

beforeEach(function () {
    $this->seed();
});

function featureUser(string $role = 'store_manager'): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('serves every public service route when its flag is on', function () {
    config([
        'features.repairs' => true,
        'features.amc' => true,
        'features.shop' => true,
        'features.buyback' => true,
        'features.scrap' => true,
    ]);

    $this->get('/repair')->assertOk();
    $this->get('/laptops')->assertOk();
    $this->get('/cart')->assertOk();
    $this->get('/sell')->assertOk();
    $this->get('/e-waste')->assertOk();
    $this->get('/scrap-rates')->assertOk();
    $this->get('/business')->assertOk();
});

it('returns 404 for hidden services while repairs stay live', function () {
    config([
        'features.repairs' => true,
        'features.amc' => true,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
    ]);

    $this->get('/laptops')->assertNotFound();
    $this->get('/cart')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/checkout')->assertNotFound();
    $this->get('/sell')->assertNotFound();
    $this->get('/e-waste')->assertNotFound();
    $this->get('/scrap-rates')->assertNotFound();
    $this->get('/business')->assertOk();
    $this->get('/repair')->assertOk();
});

it('returns 404 for repairs and AMC when those flags are off', function () {
    config([
        'features.repairs' => false,
        'features.amc' => false,
        'features.shop' => true,
        'features.buyback' => false,
        'features.scrap' => false,
    ]);

    $this->get('/repair')->assertNotFound();
    $this->get('/business')->assertNotFound();
    $this->get('/laptops')->assertOk();
});

it('removes disabled services from navigation, the home page and the sitemap', function () {
    config([
        'features.repairs' => true,
        'features.amc' => true,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Repair')
        ->assertSee('Business &amp; AMC', false)
        ->assertDontSee('Buy Laptops')
        ->assertDontSee('Sell Device')
        ->assertDontSee('Scrap Rates')
        ->assertDontSee('E-waste Pickup');

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($sitemap)->toContain('/repair')
        ->and($sitemap)->not->toContain('/laptops')
        ->and($sitemap)->not->toContain('/sell')
        ->and($sitemap)->not->toContain('/e-waste')
        ->and($sitemap)->not->toContain('/scrap-rates');
});

it('hides disabled service links in the customer account area', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)->get('/account')
        ->assertOk()
        ->assertSee('/account/repairs', false)
        ->assertDontSee('/account/orders', false)
        ->assertDontSee('/account/sell', false)
        ->assertDontSee('/account/pickups', false)
        ->assertDontSee('/account/amc', false)
        ->assertDontSee('/account/wishlist', false);
});

it('withholds AI tools for disabled services', function () {
    config([
        'features.repairs' => true,
        'features.amc' => true,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
    ]);

    $names = collect(app(ToolRegistry::class)->schemas())->pluck('name');

    expect($names)->toContain('repair_price_estimate', 'track_repair')
        ->not->toContain('product_search', 'track_order', 'buyback_estimate', 'scrap_rates', 'create_pickup_request');
});

it('hides disabled service resources from non-super-admin staff', function () {
    $user = featureUser('store_manager');

    config(['features.shop' => false]);
    $this->actingAs($user);
    expect(ProductResource::canViewAny())->toBeFalse()
        ->and(BulkMedia::canAccess())->toBeFalse();

    config(['features.shop' => true]);
    expect(ProductResource::canViewAny())->toBeTrue()
        ->and(BulkMedia::canAccess())->toBeTrue();
});

it('keeps every resource visible to super admins when a service is off', function () {
    $admin = featureUser('super_admin');

    config(['features.shop' => false]);

    $this->actingAs($admin);
    expect(ProductResource::canViewAny())->toBeTrue()
        ->and(BulkMedia::canAccess())->toBeTrue();
});

it('advertises laptop and computer repair only when mobile repair is off', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
        'features.mobile_repair' => false,
    ]);

    foreach (['/', '/repair', '/about'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertDontSee('mobile and tablet', false)
            ->assertDontSee('mobiles and tablets', false)
            ->assertDontSee('phones and tablets', false)
            ->assertDontSee('AMC and preventive maintenance', false);
    }

    $this->get('/repair')->assertSee('Laptop, MacBook &amp; computer repair', false);
    $this->get('/about')
        ->assertSee('laptop, MacBook and desktop computer')
        ->assertDontSee('25k+')
        ->assertDontSee('Honest grading on refurbished devices');
});

it('links no hidden service from any launch page, email or sitemap', function () {
    config([
        'features.repairs' => true,
        'features.amc' => false,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
        'features.mobile_repair' => false,
        'features.doorstep_repair' => false,
    ]);

    $hidden = ['/laptops', '/cart', '/checkout', '/sell', '/buyback', '/e-waste', '/scrap-rates', '/shop', '/business', '/amc'];
    $pages = ['/', '/repair', '/repair/laptop', '/repair/macbook', '/faq', '/contact', '/about', '/track', '/login'];

    foreach ($pages as $path) {
        $html = $this->get($path)->assertOk()->getContent();

        foreach ($hidden as $url) {
            expect($html)->not->toContain('href="'.$url.'"', $path.' links to '.$url);
        }
    }

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    foreach ($hidden as $url) {
        expect($sitemap)->not->toContain($url.'<', 'sitemap lists '.$url);
    }

    foreach (array_diff($hidden, ['/checkout']) as $url) {
        $this->get($url)->assertNotFound();
    }

    $this->get('/checkout')->assertNotFound();
    config(['features.shop' => true]);
    $this->get('/checkout')->assertRedirect(route('login'));
});

it('keeps mobile repair wording when mobile repair is on', function () {
    config(['features.repairs' => true, 'features.amc' => true, 'features.mobile_repair' => true]);

    $this->get('/repair')->assertOk()->assertSee('Laptop, MacBook &amp; mobile repair', false);
    $this->get('/')->assertOk()
        ->assertSee('laptop, MacBook, mobile and tablet', false)
        ->assertSee('plus AMC and preventive maintenance', false);
});
