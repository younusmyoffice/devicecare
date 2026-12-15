<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('serves a branding-driven manifest with installable icons', function () {
    $response = $this->get('/manifest.webmanifest')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/manifest+json');

    $manifest = $response->json();

    expect($manifest['name'])->toBe(brand('name'))
        ->and($manifest['start_url'])->toBe('/?source=pwa')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['theme_color'])->toBe(brand('primary_color', '#1D4ED8'))
        ->and(collect($manifest['icons'])->pluck('purpose'))->toContain('maskable')
        ->and(file_exists(public_path('icons/icon-maskable-512.png')))->toBeTrue()
        ->and(file_exists(public_path('icons/icon-192.png')))->toBeTrue();
});

it('serves separate installable manifests for the technician and agent panels', function () {
    $technician = $this->get('/panel-manifests/technician.webmanifest')->assertOk()->json();
    $agent = $this->get('/panel-manifests/agent.webmanifest')->assertOk()->json();

    expect($technician['start_url'])->toBe('/technician?source=pwa')
        ->and($technician['scope'])->toBe('/technician/')
        ->and($agent['start_url'])->toBe('/agent?source=pwa')
        ->and($agent['scope'])->toBe('/agent/')
        ->and($technician['name'])->not->toBe($agent['name']);

    $this->get('/panel-manifests/admin.webmanifest')->assertNotFound();
});

it('never caches authenticated, checkout or panel pages in the service worker', function () {
    $sw = str_replace('\\/', '/', file_get_contents(public_path('sw.js')));

    foreach (['/admin', '/technician', '/agent', '/account', '/cart', '/checkout', '/api/'] as $path) {
        expect($sw)->toContain($path);
    }

    expect($sw)->toContain('/offline')
        ->and(file_exists(public_path('sw-panel.js')))->toBeTrue();
});

it('shows the install section on the home page and the account dashboard', function () {
    $this->get('/')->assertOk()->assertSee('Install our app')->assertSee('manifest.webmanifest');

    $user = User::where('phone', '9000000004')->firstOrFail();

    $this->actingAs($user)->get('/account')->assertOk()->assertSee('Install our app');
});

it('renders the offline fallback page', function () {
    $this->get('/offline')->assertOk()->assertSee('offline');
});
