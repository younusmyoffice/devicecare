<?php

use App\Enums\RepairStatus;
use App\Filament\Admin\Pages\RepairSettings;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\RepairService;
use App\Services\StaffAuthorityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Setting::set('authority.store_manager.waive_limit', '50000', 'authority', 'integer');
    Setting::set('authority.admin.waive_limit', '500000', 'authority', 'integer');
    Setting::set('authority.store_manager.refund_limit', '100000', 'authority', 'integer');
    Setting::set('authority.admin.refund_limit', '1000000', 'authority', 'integer');
});

function waivedJob(): RepairJob
{
    $staff = User::role('store_manager')->firstOrFail();
    $service = Service::availableForRepair()->firstOrFail();
    $job = app(RepairService::class)->book([
        'service_ids' => [$service->id],
        'device_category_id' => $service->category_id,
    ], User::factory()->create());
    $job = app(RepairService::class)->transition($job, RepairStatus::Diagnosed, $staff, 'Diagnosed');
    $job = app(RepairService::class)->sendQuote($job, 300000);
    app(RepairService::class)->transition($job, RepairStatus::Approved, $staff, 'Approved');

    return $job->fresh();
}

it('reads the owner limits and allows only roles with a limit', function () {
    $service = app(StaffAuthorityService::class);
    $manager = User::role('store_manager')->firstOrFail();
    $admin = User::role('super_admin')->firstOrFail();
    $technician = User::factory()->create();
    $technician->assignRole('technician');

    expect($service->limitFor($manager, 'waive'))->toBe(50000)
        ->and($service->limitFor($admin, 'waive'))->toBe(500000)
        ->and($service->limitFor($technician, 'waive'))->toBe(0)
        ->and($service->allows($manager, 'waive', 50000))->toBeTrue()
        ->and($service->allows($manager, 'waive', 50001))->toBeFalse();
});

it('refuses a waive with no reason, above the limit, for a technician, or more than due', function () {
    $job = waivedJob();
    $manager = User::role('store_manager')->firstOrFail();
    $technician = User::factory()->create();
    $technician->assignRole('technician');
    $service = app(StaffAuthorityService::class);

    expect(fn () => $service->waiveRepairCharge($job, 10000, '', $manager))->toThrow(ValidationException::class);
    expect(fn () => $service->waiveRepairCharge($job, 60000, 'Goodwill', $manager))->toThrow(ValidationException::class);
    expect(fn () => $service->waiveRepairCharge($job, 10000, 'Goodwill', $technician))->toThrow(ValidationException::class);
    expect(fn () => $service->waiveRepairCharge($job, 400000, 'Goodwill', $manager))->toThrow(ValidationException::class);

    expect($job->fresh()->waived_amount)->toBe(0);
});

it('records an allowed waiver, lowers the amount due and logs the reason', function () {
    $job = waivedJob();
    $manager = User::role('store_manager')->firstOrFail();

    $before = $job->invoiceTotal();
    $job = app(StaffAuthorityService::class)->waiveRepairCharge($job, 25000, 'Customer waited three extra days', $manager);

    expect($job->waived_amount)->toBe(25000)
        ->and($job->waived_by)->toBe($manager->id)
        ->and($job->waived_reason)->toContain('three extra days')
        ->and($job->invoiceTotal())->toBe($before - 25000)
        ->and(DB::table('activity_log')->where('description', 'Repair charge waived')->exists())->toBeTrue();
});

it('refuses a refund above the limit and allows one inside it', function () {
    $manager = User::role('store_manager')->firstOrFail();
    $service = app(StaffAuthorityService::class);

    expect(fn () => $service->assert($manager, 'refund', 200000, 'Duplicate payment'))
        ->toThrow(ValidationException::class);
    expect($service->allows($manager, 'refund', 100000))->toBeTrue();
});

it('enforces the cumulative waiver ceiling against a stale copy and restricts settings to admins', function () {
    $manager = User::role('store_manager')->firstOrFail();
    $job = waivedJob();
    $limits = app(StaffAuthorityService::class);
    $limits->waiveRepairCharge($job, 30000, 'Delay', $manager);
    expect(fn () => $limits->waiveRepairCharge($job, 30000, 'Second request', $manager))->toThrow(ValidationException::class);
    $this->actingAs($manager);
    expect(RepairSettings::canAccess())->toBeFalse();
    $this->actingAs(User::role('super_admin')->firstOrFail());
    expect(RepairSettings::canAccess())->toBeTrue();
});

it('limits extra payment returns without reversing the underlying repair', function () {
    $manager = User::role('store_manager')->firstOrFail();
    $job = waivedJob();
    $service = app(StaffAuthorityService::class);
    $service->authoriseReturn($job, 'duplicate', 'ref123', 70000, 'Verified twice', $manager);
    foreach ([['unused_advance', 'other', 1000], ['wrong', 'ref123', 5000], ['repair', 'foo', 1000], ['wrong', 'second', 40000]] as [$kind,$ref,$amount]) {
        expect(fn () => $service->authoriseReturn($job, $kind, $ref, $amount, 'Verified', $manager))->toThrow(ValidationException::class);
    }
    expect(DB::table('repair_return_authorisations')->count())->toBe(1)->and($job->fresh()->invoiceTotal())->toBe($job->invoiceTotal());
});
