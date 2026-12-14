<?php

use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\RepairService;
use App\Services\UnclaimedDeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Setting::set('repairs.unclaimed_process', '1', 'repairs', 'boolean');
});

function readyJobAt(int $daysAgo): RepairJob
{
    $staff = User::role('store_manager')->firstOrFail();
    $service = Service::availableForRepair()->firstOrFail();
    $job = app(RepairService::class)->book([
        'service_ids' => [$service->id],
        'device_category_id' => $service->category_id,
    ], User::factory()->create(['email' => 'unclaimed@example.test']));
    $job = app(RepairService::class)->transition($job, RepairStatus::Diagnosed, $staff, 'Diagnosed');
    $job = app(RepairService::class)->sendQuote($job, 200000);
    $job = app(RepairService::class)->transition($job, RepairStatus::Approved, $staff, 'Approved');
    $job = app(RepairService::class)->transition($job, RepairStatus::InProgress, $staff, 'Started');
    $job = app(RepairService::class)->transition($job, RepairStatus::Ready, $staff, 'Ready');

    $job->update(['ready_at' => now()->subDays($daysAgo)]);

    return $job->fresh();
}

it('sends the 7, 30 and 90 day reminders once each with a call task', function () {
    $job = readyJobAt(40);

    $this->artisan('repairs:unclaimed-reminders')->assertSuccessful();

    $job->refresh();
    expect($job->unclaimed_reminders_sent)->toBe(2)
        ->and($job->last_unclaimed_reminder_at)->not->toBeNull()
        ->and(DB::table('crm_follow_ups')->where('user_id', $job->user_id)->count())->toBe(2)
        ->and(DB::table('activity_log')->where('description', 'Uncollected-device reminder sent')->count())->toBe(2);

    $this->travel(60)->days();
    $this->artisan('repairs:unclaimed-reminders')->assertSuccessful();

    expect($job->fresh()->unclaimed_reminders_sent)->toBe(3);
});

it('refuses the notice and abandonment until the waiting periods are met', function () {
    $job = readyJobAt(100);
    $staff = User::role('store_manager')->firstOrFail();
    $admin = User::role('super_admin')->firstOrFail();
    $service = app(UnclaimedDeviceService::class);

    expect(fn () => $service->sendAbandonmentNotice($job, $staff))->toThrow(ValidationException::class);

    $job->update(['ready_at' => now()->subDays(200), 'unclaimed_reminders_sent' => 3]);
    $job = $service->sendAbandonmentNotice($job->fresh(), $staff);
    expect($job->abandonment_notice_at)->not->toBeNull();

    expect(fn () => $service->markAbandoned($job->fresh(), 'Sent for recycling', $admin))->toThrow(ValidationException::class);
    expect(fn () => $service->markAbandoned($job->fresh(), 'Sent for recycling', $staff))->toThrow(ValidationException::class);

    $job->update(['abandonment_notice_at' => now()->subDays(31)]);
    expect(fn () => $service->markAbandoned($job->fresh(), '', $admin))->toThrow(ValidationException::class);

    $job = $service->markAbandoned($job->fresh(), 'Recycled by approved e-waste partner', $admin);
    expect($job->abandoned_at)->not->toBeNull()
        ->and($job->abandoned_by)->toBe($admin->id)
        ->and(DB::table('activity_log')->where('description', 'like', 'Device marked abandoned%')->exists())->toBeTrue();
});

it('keeps the abandonment steps switched off by default while reminders still run', function () {
    Setting::set('repairs.unclaimed_process', '0', 'repairs', 'boolean');
    $service = app(UnclaimedDeviceService::class);
    $job = readyJobAt(200);
    $job->update(['unclaimed_reminders_sent' => 3]);

    expect($service->processEnabled())->toBeFalse();
    expect(fn () => $service->sendAbandonmentNotice($job, User::role('store_manager')->firstOrFail()))
        ->toThrow(ValidationException::class);

    $this->artisan('repairs:unclaimed-reminders')->assertSuccessful();
    expect($job->fresh()->unclaimed_reminders_sent)->toBe(3);
});

it('requires six calendar months and blocks disposal after collection', function () {
    $this->travelTo(now()->setDate(2026, 9, 30));
    $job = readyJobAt(182);
    $staff = User::role('super_admin')->firstOrFail();
    $job->update(['unclaimed_reminders_sent' => 3]);
    $service = app(UnclaimedDeviceService::class);
    expect(fn () => $service->sendAbandonmentNotice($job, $staff))->toThrow(ValidationException::class);
    $this->travel(3)->days();
    $job = $service->sendAbandonmentNotice($job, $staff);
    $this->travel(31)->days();
    $job->update(['status' => RepairStatus::Delivered]);
    expect(fn () => $service->markAbandoned($job, 'Device collected', $staff))->toThrow(ValidationException::class);
});
