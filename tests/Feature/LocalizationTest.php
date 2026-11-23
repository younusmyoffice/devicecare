<?php

use App\Models\User;

beforeEach(function () {
    $this->seed();
});

it('switches the public site to Hindi and back to English', function () {
    $this->from('/')->get('/language/hi')->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('रिपेयर')
        ->assertSee('लैपटॉप खरीदें');

    expect(session('locale'))->toBe('hi');

    $this->from('/')->get('/language/en')->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('Buy Laptops')
        ->assertDontSee('रिपेयर');
});

it('rejects unsupported locales', function () {
    $this->get('/language/fr')->assertNotFound();
});

it('renders account pages in both locales', function () {
    $user = User::where('phone', '9000000004')->firstOrFail();
    $this->actingAs($user);

    foreach (['/account', '/account/addresses', '/account/orders', '/account/repairs', '/account/referrals'] as $path) {
        $this->get($path)->assertSuccessful();
    }

    $this->from('/account')->get('/language/hi')->assertRedirect('/account');

    $this->get('/account')
        ->assertSuccessful()
        ->assertSee('सक्रिय रिपेयर');
});
