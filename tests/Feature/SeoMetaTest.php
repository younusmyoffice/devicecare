<?php

use App\Models\City;
use App\Models\Post;
use App\Models\Product;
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
