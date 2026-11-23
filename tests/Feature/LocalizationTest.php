<?php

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
