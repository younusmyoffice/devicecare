<?php

use App\Livewire\Auth\Login;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();

    config([
        'services.otp.driver' => 'email',
        'services.sms.driver' => 'disabled',
        'brand.otp_send_limit' => 3,
    ]);
});

it('signs up and signs in with an email OTP', function () {
    Livewire::test(Login::class)
        ->set('email', 'New.Customer@Example.com')
        ->set('phone', '9876500999')
        ->set('name', 'Email Customer')
        ->call('sendOtp')
        ->assertSet('otpSent', true)
        ->assertSet('email', 'new.customer@example.com')
        ->set('otp', '123456')
        ->call('verify')
        ->assertHasNoErrors();

    $this->assertAuthenticated();

    $user = User::where('email', 'new.customer@example.com')->sole();
    expect($user->name)->toBe('Email Customer')
        ->and($user->phone)->toBe('9876500999')
        ->and($user->email_verified_at)->not->toBeNull();

    expect(NotificationLog::where('recipient', 'new.customer@example.com')
        ->where('channel', 'email')->where('template_key', 'otp')->exists())->toBeTrue();
});

it('signs in an existing email account without a phone number', function () {
    $user = User::factory()->create(['email' => 'returning@example.com', 'phone' => null]);

    Livewire::test(Login::class)
        ->set('email', 'returning@example.com')
        ->call('sendOtp')
        ->set('otp', '123456')
        ->call('verify')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('applies the same send limit to email OTPs', function () {
    $otp = app(OtpService::class);

    $otp->sendEmail('limit@example.com');
    $otp->sendEmail('limit@example.com');
    $otp->sendEmail('limit@example.com');

    expect(fn () => $otp->sendEmail('limit@example.com'))
        ->toThrow(ValidationException::class);
});

it('sends a phone OTP to the linked email when the email driver is active', function () {
    $user = User::factory()->create(['phone' => '9876500888', 'email' => 'phone.owner@example.com']);

    app(OtpService::class)->send($user->phone);

    expect(NotificationLog::where('recipient', 'phone.owner@example.com')->where('template_key', 'otp')->exists())->toBeTrue();
});

it('asks for an email when a phone has no linked address under the email driver', function () {
    expect(fn () => app(OtpService::class)->send('9876500777'))
        ->toThrow(ValidationException::class);
});

it('supports email OTP through the mobile API', function () {
    $this->postJson('/api/v1/auth/otp', ['email' => 'api.email@example.com'])
        ->assertOk()
        ->assertJsonPath('message', 'OTP sent to your email address.');

    $this->postJson('/api/v1/auth/verify', [
        'email' => 'api.email@example.com',
        'code' => '123456',
        'name' => 'API Email User',
    ])->assertCreated()->assertJsonPath('user.name', 'API Email User');

    expect(User::where('email', 'api.email@example.com')->exists())->toBeTrue();
});

it('reports disabled messaging drivers as an owner decision in the go-live check', function () {
    $this->app['env'] = 'production';

    Setting::set('payments.active_gateways', ['cashfree'], 'payments', 'json');
    config([
        'payments.mode' => 'live',
        'payments.payouts.driver' => 'manual',
        'payments.cashfree.client_id' => 'cf_client',
        'payments.cashfree.client_secret' => 'cf_secret',
        'payments.cashfree.webhook_secret' => 'cf_webhook',
        'services.otp.driver' => 'email',
        'services.sms.driver' => 'disabled',
        'services.whatsapp.driver' => 'disabled',
        'services.shiprocket.driver' => 'disabled',
    ]);

    Artisan::call('app:go-live-check');
    $output = Artisan::output();

    expect($output)->toContain('off by owner decision')
        ->and($output)->toContain('SMS is ready or off by decision')
        ->and($output)->toContain('WhatsApp is ready or off by decision')
        ->and($output)->toContain('Courier shipping is ready or off by decision')
        ->and($output)->toContain('Payments take real money')
        ->and($output)->not->toContain('Razorpay RAZORPAY_KEY');
});
