<?php

use App\Models\Faq;
use App\Models\Page;
use Database\Seeders\ProductionSeeder;

function legalSnapshot(): array
{
    return Page::orderBy('slug')
        ->get(['slug', 'title', 'body', 'is_published', 'needs_legal_review', 'updated_at'])
        ->toArray();
}

it('publishes the approved legal text and renders it', function () {
    $this->seed(ProductionSeeder::class);

    $this->artisan('app:publish-legal-pages')->assertSuccessful();

    $privacy = Page::where('slug', 'privacy-policy')->first();

    expect($privacy->title)->toBe('Privacy Policy')
        ->and($privacy->needs_legal_review)->toBeFalse()
        ->and($privacy->is_published)->toBeTrue()
        ->and($privacy->body)->toContain('We do not use analytics or push notifications at launch.')
        ->and($privacy->body)->toContain('<table>')
        ->and($privacy->body)->not->toContain('<h1>');

    expect(Page::where('slug', 'shipping-policy')->value('title'))->toBe('Service Delivery Policy')
        ->and(Page::where('slug', 'warranty')->value('body'))->toContain('Repair cover is');

    $this->get('/privacy-policy')
        ->assertOk()
        ->assertSee('We do not use analytics or push notifications at launch.')
        ->assertDontSee('requires legal review');

    $this->get('/terms')->assertOk()->assertSee('Terms of Service');
});

it('is idempotent and the dry run writes nothing', function () {
    $this->seed(ProductionSeeder::class);

    $this->artisan('app:publish-legal-pages', ['--dry-run' => true])
        ->expectsOutputToContain('nothing saved')
        ->assertSuccessful();

    $before = legalSnapshot();
    expect(collect($before)->firstWhere('slug', 'privacy-policy')['needs_legal_review'])->toBeTrue();

    $this->artisan('app:publish-legal-pages')->assertSuccessful();
    $published = legalSnapshot();

    $this->artisan('app:publish-legal-pages')
        ->expectsOutputToContain('already up to date')
        ->assertSuccessful();

    expect(legalSnapshot())->toEqual($published);
});

it('never lets the production seeder overwrite published approved text', function () {
    $this->seed(ProductionSeeder::class);
    $this->artisan('app:publish-legal-pages')->assertSuccessful();

    $body = Page::where('slug', 'privacy-policy')->value('body');

    $this->seed(ProductionSeeder::class);

    expect(Page::where('slug', 'privacy-policy')->value('body'))->toBe($body)
        ->and(Page::where('slug', 'privacy-policy')->value('needs_legal_review'))->toBeFalse();
});

it('keeps synthetic policies and FAQ records out of hosted environments', function (string $environment) {
    app()->detectEnvironment(fn () => $environment);

    $this->artisan('app:publish-legal-pages')->assertFailed();
    $this->artisan('app:publish-faq')->assertFailed();

    expect(Page::count())->toBe(0)
        ->and(Faq::count())->toBe(0);
})->with(['staging', 'production']);
