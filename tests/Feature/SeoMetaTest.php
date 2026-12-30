<?php

use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\Post;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function indexablePublicPaths(): array
{
    return [
        '/', '/repair', '/repair/book', '/laptops', '/laptops/refurbished', '/laptops/second-hand',
        '/laptops/'.Product::active()->firstOrFail()->slug,
        '/sell', '/e-waste', '/e-waste/household', '/e-waste/business', '/e-waste/data-destruction',
        '/scrap-rates', '/business', '/track',
        '/locations/'.City::active()->firstOrFail()->slug,
        '/blog', '/blog/'.Post::where('is_published', true)->firstOrFail()->slug,
        '/about', '/faq', '/reviews', '/contact', '/become-a-partner',
    ];
}

it('gives every indexable page a unique title, a meta description, a canonical URL and OG tags', function () {
    $titles = [];

    foreach (indexablePublicPaths() as $path) {
        $html = $this->get($path)->assertSuccessful()->getContent();

        preg_match('#<title>(.*?)</title>#s', $html, $title);
        expect($title[1] ?? '')->not->toBeEmpty("{$path} has no <title>");
        expect($html)->toMatch('#<meta name="description" content="[^"]{30,}"#', "{$path} needs a meta description")
            ->not->toContain('lorem ipsum');

        // Transactional pages (booking, tracking) are deliberately noindex: no canonical needed.
        if (str_contains($html, 'name="robots" content="noindex')) {
            continue;
        }

        $titles[$path] = trim(html_entity_decode($title[1]));
        expect($html)->toMatch('#<link rel="canonical" href="[^"]+"#', "{$path} needs a canonical URL")
            ->toMatch('#<meta property="og:title"#', "{$path} needs og:title");
    }

    $duplicates = array_filter(array_count_values($titles), fn ($n) => $n > 1);
    expect($duplicates)->toBeEmpty('duplicate titles: '.implode(', ', array_keys($duplicates)));
});

it('emits valid JSON-LD on every indexable page', function () {
    $found = 0;

    foreach (indexablePublicPaths() as $path) {
        $html = $this->get($path)->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);

        foreach ($blocks[1] as $json) {
            expect(json_decode($json, true))->toBeArray("{$path} has invalid JSON-LD");
            expect(json_decode($json, true)['@context'] ?? null)->toBe('https://schema.org', $path);
            $found++;
        }
    }

    expect($found)->toBeGreaterThan(0, 'no JSON-LD found on any public page');

    $home = $this->get('/')->getContent();
    expect($home)->toContain('application/ld+json')->toContain('"@context"');
});

it('serves a sitemap that lists the key pages and a robots file that points to it', function () {
    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(simplexml_load_string($sitemap))->not->toBeFalse()
        ->and($sitemap)->toContain('/laptops')->toContain('/repair')->toContain('/scrap-rates');

    expect($this->get('/robots.txt')->assertOk()->getContent())->toContain('Sitemap:');
});

it('describes the Bengaluru workshop and uses a raster share image', function () {
    config(['features.mobile_repair' => false]);
    $this->get('/?utm_source=poster')->assertOk()
        ->assertSee('<title>Laptop, MacBook and Desktop Repair in Bengaluru', false)
        ->assertSee('property="og:image" content="'.asset('icons/icon-512.png').'"', false)
        ->assertSee('"addressLocality":"Bengaluru"', false)
        ->assertSee('"postalCode":"560051"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('rel="canonical" href="'.url('/').'"', false);
});

it('shows the same workshop address on the contact page and map link', function () {
    $address = 'No. 51 & 52, 2nd Cross, New Bamboo Bazaar, Bangalore – 560051';
    $this->get('/contact')->assertOk()->assertSee($address);
    $this->get('/repair')->assertOk()->assertSee($address)->assertSee(urlencode($address), false);
});

it('lists active repair brands once and omits inactive and catch-all models', function () {
    $category = DeviceCategory::where('slug', 'laptop')->firstOrFail();
    $model = $category->models()->active()->with('brand')->firstOrFail();
    $brand = $model->brand;
    $brandUrl = route('repair.brand', [$category, $brand]);
    $modelUrl = route('repair.model', [$category, $brand, $model]);
    $other = $category->models()->create(['brand_id' => $brand->id, 'name' => 'Other test laptop', 'slug' => 'other-test-laptop', 'is_active' => true]);
    $otherUrl = route('repair.model', [$category, $brand, $other]);
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(substr_count($xml, '<loc>'.$brandUrl.'</loc>'))->toBe(1);
    expect($xml)->toContain($modelUrl)->not->toContain($otherUrl);
    $this->get($otherUrl)->assertOk()->assertSee('noindex, nofollow');
    $this->get($modelUrl)->assertOk()->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"@type":"Service"', false)->assertSee('"item":"'.$brandUrl.'"', false);
    $brand->update(['is_active' => false]);
    $this->get('/sitemap.xml')->assertDontSee($brandUrl, false);
    $this->get(route('repair.category', $category))->assertDontSee($modelUrl, false);
});

it('keeps private workflows and staging out of search results', function () {
    foreach (['/login', '/track', '/repair/book'] as $path) {
        $this->get($path)->assertOk()->assertSee('noindex, nofollow')->assertDontSee('rel="canonical"', false);
    }
    config(['app.staging_noindex' => true]);
    $this->get('/')->assertOk()->assertSee('noindex, nofollow')->assertDontSee('rel="canonical"', false);
});

it('keeps empty content collections out of the sitemap and search results', function () {
    Post::query()->update(['is_published' => false]);
    Testimonial::query()->update(['is_active' => false]);
    $xml = $this->get('/sitemap.xml')->assertOk();
    foreach (['/blog', '/reviews'] as $path) {
        $xml->assertDontSee('<loc>'.url($path).'</loc>', false);
        $this->get($path)->assertOk()->assertSee('noindex, nofollow');
    }
});

it('gives each launch repair sitemap entry an indexable canonical and unique title', function () {
    config(['features.mobile_repair' => false, 'features.doorstep_repair' => false,
        'features.shop' => false, 'features.buyback' => false, 'features.scrap' => false, 'features.amc' => false]);
    $this->artisan('app:seed-repair-catalogue')->assertSuccessful();
    $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
    $titles = [];
    foreach ($xml->url as $entry) {
        $url = (string) $entry->loc;
        if (! str_starts_with($url, url('/repair'))) {
            continue;
        }
        $html = $this->get($url)->assertOk()->assertDontSee('name="robots" content="noindex', false)
            ->assertSee('rel="canonical" href="'.$url.'"', false)->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $title);
        expect($title[1])->not->toBeEmpty();
        $titles[] = $title[1];
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
        foreach ($blocks[1] as $block) {
            expect(json_decode($block, true))->toBeArray();
            expect(json_decode($block, true)['@context'] ?? null)->toBe('https://schema.org', $url);
        }
    }
    expect(count($titles))->toBeGreaterThan(10);
    expect(array_count_values($titles))->each->toBe(1);
});

it('describes local repair services in page copy and search previews', function () {
    $this->artisan('app:seed-repair-catalogue')->assertSuccessful();
    $city = City::active()->firstOrFail();
    $this->get(route('locations.city', $city))->assertOk()
        ->assertSeeText('desktop repair pickup and drop in '.$city->name);
    foreach ([
        'laptop' => 'laptop screen replacement',
        'macbook' => 'MacBook battery replacement',
        'desktop' => 'desktop motherboard repair',
    ] as $slug => $term) {
        $page = $this->get('/repair/'.$slug)->assertOk()->assertSeeText($term);
        foreach (['name="description"', 'property="og:description"'] as $tag) {
            expect($page->getContent())->toContain('<meta '.$tag.' content="Compare prices for '.$term);
        }
    }
    foreach (['/', '/repair'] as $path) {
        $this->get($path)->assertOk()->assertSeeText('computer repair shop in Bengaluru');
    }
});

it('matches model search offers to the visible repair price table', function () {
    $category = DeviceCategory::where('slug', 'laptop')->firstOrFail();
    $model = $category->models()->active()->with('brand')->firstOrFail();
    $page = $this->get(route('repair.model', [$category, $model->brand, $model]))->assertOk();
    $device = $model->brand->name.' '.$model->name;
    $page->assertSeeText('Repair costs for '.$device.' in Bengaluru');
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $page->getContent(), $blocks);
    $schema = collect($blocks[1])->map(fn ($block) => json_decode($block, true))
        ->first(fn ($item) => isset($item['@graph'][1]['hasOfferCatalog']));
    $offers = $schema['@graph'][1]['hasOfferCatalog']['itemListElement'];
    $names = $page->viewData('prices')->pluck('service.name')->unique()->values()->all();
    expect($names)->not->toBeEmpty()
        ->and(array_column(array_column($offers, 'itemOffered'), 'serviceType'))->toBe($names);
    foreach ($offers as $offer) {
        $type = $offer['itemOffered']['serviceType'];
        $page->assertSeeText($type);
        expect($offer['itemOffered']['name'])->toBe($device.' — '.$type);
    }
});
