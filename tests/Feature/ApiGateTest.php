<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('serves api v1 when the api is enabled', function () {
    config(['api.enabled' => true]);

    $this->getJson('/api/v1/catalog/categories')->assertOk();
});

it('returns 404 for every api v1 route when the api is disabled', function () {
    config(['api.enabled' => false]);

    $this->getJson('/api/v1/catalog/categories')->assertNotFound();
    $this->getJson('/api/v1/products')->assertNotFound();
    $this->postJson('/api/v1/auth/otp', ['phone' => '9000000004'])->assertNotFound();
    $this->getJson('/api/v1/me')->assertNotFound();
});

it('does not interfere with the public web routes', function () {
    config(['api.enabled' => false]);

    $this->get('/')->assertOk();
});
