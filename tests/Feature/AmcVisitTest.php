<?php

use App\Enums\AmcStatus;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\User;
use App\Services\AmcService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
});

function amcContract(): AmcContract
{
    $user = User::factory()->create();
    $plan = AmcPlan::firstOrFail();

    $contract = AmcContract::create([
        'code' => 'AMC-V'.fake()->unique()->numerify('####'),
        'user_id' => $user->id,
        'amc_plan_id' => $plan->id,
        'company_name' => 'Visit Test Co',
        'devices_count' => 4,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'amount' => $plan->price_per_device * 4,
        'status' => AmcStatus::Active,
    ]);

    return $contract->load('plan');
}

it('schedules visits evenly and assigns technicians', function () {
    $contract = amcContract();

    $created = app(AmcService::class)->scheduleVisits($contract);

    expect($created)->toBeGreaterThan(0)
        ->and($contract->visits()->count())->toBe($created)
        ->and($contract->visits()->whereNotNull('technician_id')->count())->toBe($created);

    expect(app(AmcService::class)->scheduleVisits($contract))->toBe(0);
});

it('runs the check-in, OTP sign-off and report flow', function () {
    $contract = amcContract();
    app(AmcService::class)->scheduleVisits($contract);

    $visit = $contract->visits()->first();
    $technician = User::role('technician')->firstOrFail();

    app(AmcService::class)->checkIn($visit, $technician);
    $visit->refresh();

    expect($visit->status)->toBe('in_progress')
        ->and($visit->customer_otp)->toHaveLength(4);

    expect(fn () => app(AmcService::class)->complete($visit, $technician, '0000', ['Hardware inspection' => true]))
        ->toThrow(ValidationException::class);

    $completed = app(AmcService::class)->complete($visit, $technician, $visit->customer_otp, ['Hardware inspection' => true], 'Replaced fan', 'Schedule cleaning', 'CTO');

    expect($completed->status)->toBe('completed')
        ->and($completed->otp_verified_at)->not->toBeNull()
        ->and($completed->checklist['Hardware inspection'])->toBeTrue();

    expect(app(AmcService::class)->report($completed))->toStartWith('%PDF');
});

it('creates one renewal quotation and payments activate it', function () {
    $contract = amcContract();
    $owner = $contract->user;

    $renewal = app(AmcService::class)->renew($contract);

    expect($renewal->status)->toBe(AmcStatus::Draft)
        ->and($renewal->renewal_of_id)->toBe($contract->id)
        ->and(app(AmcService::class)->renew($contract)->id)->toBe($renewal->id);

    $this->actingAs($owner)->post(route('payables.verify', ['amc', $renewal->code]))->assertRedirect();

    expect($renewal->fresh()->status)->toBe(AmcStatus::Active);
});
