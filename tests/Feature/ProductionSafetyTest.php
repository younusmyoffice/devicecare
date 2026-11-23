<?php

use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;

it('creates the first super admin from the console', function () {
    $this->artisan('app:create-admin', [
        '--name' => 'Ops Lead',
        '--email' => 'ops@example.com',
        '--phone' => '9812345678',
        '--password' => 'long-password',
    ])->assertSuccessful();

    $user = User::where('email', 'ops@example.com')->firstOrFail();

    expect($user->hasRole('super_admin'))->toBeTrue()
        ->and($user->type->value)->toBe('staff')
        ->and($user->is_active)->toBeTrue();
});

it('validates the admin email and phone', function () {
    expect(fn () => $this->artisan('app:create-admin', [
        '--name' => 'Ops Lead',
        '--email' => 'not-an-email',
        '--phone' => '123',
        '--password' => 'short',
    ]))->toThrow(ValidationException::class);

    expect(User::where('email', 'not-an-email')->exists())->toBeFalse();
});

it('refuses a duplicate admin email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    expect(fn () => $this->artisan('app:create-admin', [
        '--name' => 'Ops Lead',
        '--email' => 'taken@example.com',
        '--phone' => '9812345678',
        '--password' => 'long-password',
    ]))->toThrow(ValidationException::class);
});

it('does not accept the fixed test OTP outside local', function () {
    $this->app['env'] = 'production';

    $code = app(OtpService::class)->send('9812345670');

    expect($code)->toMatch('/^\d{6}$/')
        ->and($code)->not->toBe('123456')
        ->and(app(OtpService::class)->verify('9812345670', '123456'))->toBeFalse();
});

it('seeds no demo accounts in production', function () {
    $this->app['env'] = 'production';

    app(DatabaseSeeder::class)->run();

    expect(User::where('phone', '9000000001')->exists())->toBeFalse()
        ->and(User::where('phone', '9000000004')->exists())->toBeFalse();
});
