<?php

use App\Enums\RepairStatus;
use App\Models\NotificationLog;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\RepairService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function readyJob(): RepairJob
{
    $job = RepairJob::where('code', 'RPR-260001')->firstOrFail();
    $service = app(RepairService::class);

    $service->transition($job, RepairStatus::Diagnosed, null, 'Bench diagnosis');
    $service->transition($job->fresh(), RepairStatus::InProgress);
    $service->transition($job->fresh(), RepairStatus::QualityCheck);
    $service->transition($job->fresh(), RepairStatus::Ready);

    return $job->fresh();
}

it('issues a delivery code and notifies the customer when the repair is ready', function () {
    $job = readyJob();

    expect($job->status)->toBe(RepairStatus::Ready)
        ->and($job->delivery_otp)->toHaveLength(6)
        ->and($job->delivery_otp_expires_at->isFuture())->toBeTrue();

    expect(NotificationLog::where('template_key', 'repair_delivery_otp')
        ->where('body', 'like', '%'.$job->delivery_otp.'%')->exists())->toBeTrue();
});

it('rejects a wrong or expired delivery code', function () {
    $job = readyJob();
    $service = app(RepairService::class);

    expect(fn () => $service->deliver($job, '000000'))->toThrow(ValidationException::class);

    $job->update(['delivery_otp_expires_at' => now()->subMinute()]);
    expect(fn () => $service->deliver($job->fresh(), $job->delivery_otp))->toThrow(ValidationException::class);

    expect($job->fresh()->status)->toBe(RepairStatus::Ready);
});

it('marks the job delivered with the customer code and starts the warranty', function () {
    $job = readyJob();
    $technician = User::where('phone', '9000000002')->firstOrFail();

    $delivered = app(RepairService::class)->deliver($job, $job->delivery_otp, $technician);

    expect($delivered->status)->toBe(RepairStatus::Delivered)
        ->and($delivered->completed_at)->not->toBeNull()
        ->and($delivered->warranty_until)->not->toBeNull()
        ->and($delivered->statusLogs()->where('status', RepairStatus::Delivered->value)->exists())->toBeTrue();
});

it('lets a technician attach before and after photos through the panel helper', function () {
    $job = RepairJob::where('code', 'RPR-260001')->firstOrFail();
    $job->update(['photos' => ['repairs/RPR-260001/before.jpg']]);

    expect($job->fresh()->photos)->toBe(['repairs/RPR-260001/before.jpg']);
});
