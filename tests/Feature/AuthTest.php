<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

it('signs in a new customer with an OTP', function () {
    Livewire::test(Login::class)
        ->set('phone', '9876543210')
        ->call('sendOtp')
        ->assertSet('otpSent', true)
        ->set('otp', '123456')
        ->set('name', 'Test User')
        ->call('verify')
        ->assertHasNoErrors();

    $this->assertAuthenticated();

    expect(User::where('phone', '9876543210')->first())
        ->not->toBeNull()
        ->name->toBe('Test User');
});

it('rejects an invalid OTP', function () {
    Livewire::test(Login::class)
        ->set('phone', '9876543211')
        ->call('sendOtp')
        ->set('otp', '000000')
        ->call('verify')
        ->assertHasErrors('otp');

    $this->assertGuest();
});

it('blocks disabled accounts from signing in', function () {
    $user = User::factory()->create(['phone' => '9876543212', 'is_active' => false]);

    Livewire::test(Login::class)
        ->set('phone', $user->phone)
        ->call('sendOtp')
        ->set('otp', '123456')
        ->call('verify')
        ->assertHasErrors('phone');

    $this->assertGuest();
});
