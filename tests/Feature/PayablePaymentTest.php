<?php

use App\Enums\AmcStatus;
use App\Models\AmcContract;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

it('lets a customer pay an AMC contract and activates it', function () {
    $user = User::factory()->create();

    $contract = AmcContract::create([
        'code' => 'AMC-T'.fake()->unique()->numerify('####'),
        'user_id' => $user->id,
        'company_name' => 'Test Co',
        'devices_count' => 3,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'amount' => 250000,
        'status' => AmcStatus::Draft,
    ]);

    $this->actingAs($user)->get(route('payables.pay', ['amc', $contract->code]))
        ->assertOk()
        ->assertSee('2,500');

    $this->actingAs($user)->post(route('payables.verify', ['amc', $contract->code]))->assertRedirect();

    expect($contract->fresh()->status)->toBe(AmcStatus::Active)
        ->and($contract->fresh()->payments()->where('status', 'paid')->count())->toBe(1);
});

it('prevents other customers from paying someone else\'s contract', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $contract = AmcContract::create([
        'code' => 'AMC-S'.fake()->unique()->numerify('####'),
        'user_id' => $owner->id,
        'company_name' => 'Owner Co',
        'devices_count' => 1,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'amount' => 100000,
        'status' => AmcStatus::Draft,
    ]);

    $this->actingAs($other)->get(route('payables.pay', ['amc', $contract->code]))->assertForbidden();
});
