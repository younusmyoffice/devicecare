<?php

use Database\Seeders\DatabaseSeeder;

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

    \Livewire\Livewire::test(\App\Livewire\Repair\BookingWizard::class)
        ->assertSet('slotDate', today()->addDays(2)->toDateString())
        ->set('slotDate', today()->addDay()->toDateString())
        ->call('continueToVerify')
        ->assertHasErrors('slotDate');
});
