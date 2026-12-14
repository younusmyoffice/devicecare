<?php

use App\Models\User;
use App\Services\StaffFactor;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->seed();
});
it('enforces the same seven day deadline for staff panels, web and API while leaving customers optional', function () {
    $staff = User::role('super_admin')->firstOrFail();
    $this->actingAs($staff)->get('/account')->assertOk();
    $this->travel(7)->days();
    foreach (['super_admin', 'admin', 'store_manager', 'technician', 'support_agent', 'pickup_agent'] as $role) {
        $actor = User::role($role)->first() ?? User::factory()->create(['created_at' => now()->subDays(8)])->assignRole($role);
        expect(app(StaffFactor::class)->due($actor))->toBeTrue();
    }
    $this->get('/admin')->assertRedirect(route('factor.show'));
    $this->get('/staff/runs')->assertRedirect(route('factor.show'));
    $this->get(route('factor.show'))->assertOk()->assertSee('setup key');
    $this->getJson('/api/v1/staff/jobs')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/account')->assertOk();
});
it('encrypts the secret and consumes both authenticator steps and recovery codes only once', function () {
    $staff = User::role('technician')->firstOrFail();
    $this->actingAs($staff);
    $service = app(StaffFactor::class);
    $secret = $service->challenge($staff);
    $otp = app(Google2FA::class)->getCurrentOtp($secret);
    $this->post(route('factor.verify'), ['factor' => $otp])->assertOk()->assertViewHas('codes', fn ($codes) => count($codes) === 8);
    $staff->refresh();
    expect($staff->two_factor_secret)->not->toContain($secret);
    expect(fn () => $service->verify($staff, $otp))->toThrow(ValidationException::class);
    $this->get('/staff/runs')->assertOk();
    $this->flushSession();
    $this->get('/staff/runs')->assertRedirect(route('factor.show'));
});
it('stores recovery digests only and rejects repeated codes', function () {
    $u = User::factory()->create();
    $s = app(StaffFactor::class);
    $key = $s->challenge($u);
    $codes = $s->verify($u, app(Google2FA::class)->getCurrentOtp($key), $key);
    expect($u->fresh()->two_factor_recovery_codes)->not->toContain($codes[0]);
    $s->verify($u, $codes[0]);
    expect(fn () => $s->verify($u, $codes[0]))->toThrow(ValidationException::class);
});
