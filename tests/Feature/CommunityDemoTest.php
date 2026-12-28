<?php

use App\Livewire\Repair\BookingWizard;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

it('refuses sample records outside disposable environments', function (string $environment) {
    $this->app['env'] = $environment;

    app(DatabaseSeeder::class)->run();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('repair_jobs', 0);
})->with(['staging', 'production']);

it('names mobile navigation in the selected language', function () {
    $this->get('/language/hi')->assertRedirect();
    $this->get('/')->assertOk()->assertSee('aria-label="मेन्यू खोलें या बंद करें"', false)
        ->assertSee('aria-label="मुख्य नेविगेशन"', false);
    $this->get('/language/fr')->assertNotFound();
});

it('defaults a Saturday repair request to Monday while still rejecting Sunday', function () {
    $this->travelTo(now()->next('Saturday')->setTime(10, 0));

    Livewire::test(BookingWizard::class)
        ->assertSet('slotDate', today()->addDays(2)->toDateString())
        ->set('slotDate', today()->addDay()->toDateString())
        ->call('continueToVerify')
        ->assertHasErrors('slotDate');
});

it('requires a session for personal pages and protects the API separately', function () {
    config(['api.enabled' => true]);
    $this->get('/account')->assertRedirect();
    $this->getJson('/api/v1/me')->assertUnauthorized();

    $customer = User::factory()->create();
    $this->actingAs($customer);
    $this->get('/admin/inventory-units')->assertForbidden();
    $this->get('/technician/repair-jobs')->assertForbidden();
    $this->get('/agent/scrap-pickups')->assertForbidden();
});

it('preserves an independent repair shop identity through demo seeding', function () {
    config(['brand.name' => 'Maple Repairs', 'brand.email' => 'hello@example.test']);
    $this->seed();

    $this->assertDatabaseHas('settings', ['key' => 'brand.name', 'value' => 'Maple Repairs']);
    expect(brand('name'))->toBe('Maple Repairs')
        ->and(brand('email'))->toBe('hello@example.test')
        ->and(setting('seo.default_title'))->toStartWith('Maple Repairs');
    $this->get('/')->assertOk()->assertSee('Maple Repairs')->assertDontSee('images/logo.svg');
});
