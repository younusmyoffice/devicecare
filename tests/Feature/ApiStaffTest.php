<?php

use App\Enums\AmcStatus;
use App\Enums\RepairStatus;
use App\Enums\ScrapStatus;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\AmcVisit;
use App\Models\RepairJob;
use App\Models\ScrapItem;
use App\Models\ScrapPickup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    $this->technician = User::where('phone', '9000000002')->firstOrFail();
    $this->otherTechnician = User::where('phone', '9000000006')->firstOrFail();
    $this->otherTechnician->assignRole('technician');

    $this->job = RepairJob::create([
        'code' => 'RPR-STAFF1',
        'user_id' => null,
        'technician_id' => $this->technician->id,
        'device_details' => ['unknown_model' => true],
        'service_mode' => 'doorstep',
        'address_snapshot' => ['name' => 'Asha', 'phone' => '9000000001', 'line1' => 'Road', 'pincode' => '560038'],
        'pincode' => '560038',
        'status' => RepairStatus::TechnicianAssigned,
        'inspection_fee' => 0,
        'warranty_days' => 90,
        'approval_token' => str_repeat('a', 48),
    ]);
});

it('lists and shows only the technician own jobs', function () {
    $otherJob = RepairJob::create([
        'code' => 'RPR-STAFF2',
        'technician_id' => $this->otherTechnician->id,
        'service_mode' => 'doorstep',
        'status' => RepairStatus::TechnicianAssigned,
        'inspection_fee' => 0,
        'warranty_days' => 90,
        'approval_token' => str_repeat('b', 48),
    ]);

    Sanctum::actingAs($this->technician);

    $this->getJson('/api/v1/staff/jobs')
        ->assertOk()
        ->assertJsonFragment(['code' => 'RPR-STAFF1'])
        ->assertJsonMissing(['code' => $otherJob->code]);

    $this->getJson('/api/v1/staff/jobs/RPR-STAFF1')->assertOk();
    $this->getJson('/api/v1/staff/jobs/'.$otherJob->code)->assertForbidden();
});

it('allows a valid status transition and rejects an invalid one', function () {
    Sanctum::actingAs($this->technician);

    $this->patchJson('/api/v1/staff/jobs/RPR-STAFF1/status', ['status' => 'picked_up', 'note' => 'On the way'])
        ->assertOk()
        ->assertJsonPath('data.status', 'picked_up');

    $this->patchJson('/api/v1/staff/jobs/RPR-STAFF1/status', ['status' => 'ready'])
        ->assertStatus(422);
});

it('refuses job actions to customers and non-assigned technicians', function () {
    $customer = User::where('phone', '9000000004')->firstOrFail();
    Sanctum::actingAs($customer);
    $this->getJson('/api/v1/staff/jobs')->assertForbidden();

    Sanctum::actingAs($this->otherTechnician);
    $this->patchJson('/api/v1/staff/jobs/RPR-STAFF1/status', ['status' => 'picked_up'])->assertForbidden();
});

it('stores technician photos privately and restricts the download to assigned staff', function () {
    Storage::fake('local');
    Storage::fake('public');
    Sanctum::actingAs($this->technician);

    $this->postJson('/api/v1/staff/jobs/RPR-STAFF1/photos', [
        'photos' => [UploadedFile::fake()->image('before.jpg')],
    ])->assertCreated()->assertJsonCount(1, 'data.photos');

    Storage::disk('public')->assertMissing($this->job->fresh()->photos[0]);
    Storage::disk('local')->assertExists($this->job->fresh()->photos[0]);
    $this->getJson('/api/v1/staff/jobs/RPR-STAFF1/photos/0')->assertDownload();
    Sanctum::actingAs($this->otherTechnician);
    $this->getJson('/api/v1/staff/jobs/RPR-STAFF1/photos/0')->assertForbidden();
    expect($this->job->fresh()->photos)->toHaveCount(1);
});

it('checks in and completes an amc visit with the customer otp', function () {
    $contract = AmcContract::create([
        'code' => 'AMC-STAFF1',
        'user_id' => User::where('phone', '9000000004')->value('id'),
        'company_name' => 'Asha Traders',
        'amc_plan_id' => AmcPlan::value('id'),
        'devices_count' => 2,
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'amount' => 100000,
        'status' => AmcStatus::Active,
    ]);

    $visit = AmcVisit::create([
        'amc_contract_id' => $contract->id,
        'scheduled_for' => now()->addDay(),
        'status' => 'scheduled',
        'type' => 'routine',
    ]);

    Sanctum::actingAs($this->technician);

    $this->getJson('/api/v1/staff/visits')->assertOk();
    $this->postJson('/api/v1/staff/visits/'.$visit->id.'/check-in')->assertOk();

    $otp = $visit->fresh()->customer_otp;

    $this->postJson('/api/v1/staff/visits/'.$visit->id.'/complete', ['otp' => '0000'])
        ->assertStatus(422);

    $this->postJson('/api/v1/staff/visits/'.$visit->id.'/complete', [
        'otp' => $otp,
        'checklist' => ['cleaned' => true],
    ])->assertOk()->assertJsonPath('data.status', 'completed');
});

it('weighs a scrap pickup and pays it through the fake payout driver', function () {
    config(['services.payouts.driver' => 'fake']);

    $pickup = ScrapPickup::create([
        'code' => 'SCR-STAFF1',
        'type' => 'household',
        'status' => ScrapStatus::AgentAssigned,
        'agent_id' => $this->technician->id,
        'customer_name' => 'Asha',
        'customer_phone' => '9000000001',
        'address_snapshot' => ['line1' => 'Road', 'pincode' => '560038'],
        'pincode' => '560038',
        'estimated_amount' => 0,
    ]);

    $item = $pickup->items()->create([
        'scrap_item_id' => ScrapItem::value('id'),
        'qty_estimated' => 5,
        'rate' => 2000,
        'amount' => 10000,
    ]);

    Sanctum::actingAs($this->technician);

    $this->getJson('/api/v1/staff/pickups')->assertOk();

    $this->postJson('/api/v1/staff/pickups/SCR-STAFF1/weigh', [
        'items' => [['id' => $item->id, 'qty' => 6.5]],
    ])->assertOk()->assertJsonPath('data.final_amount.paise', 13000);

    $this->postJson('/api/v1/staff/pickups/SCR-STAFF1/pay', [
        'method' => 'cash',
        'reference' => 'CASH-1',
        'beneficiary' => ['name' => 'Asha', 'phone' => '9000000001'],
    ])->assertOk()->assertJsonPath('data.status', 'paid');

    expect($pickup->fresh()->paid_at)->not->toBeNull();
});

it('rejects invalid, oversized and excessive repair photos without saving any file', function () {
    Storage::fake('local');
    Storage::fake('public');
    Sanctum::actingAs($this->technician);
    $endpoint = '/api/v1/staff/jobs/RPR-STAFF1/photos';

    foreach ([UploadedFile::fake()->create('text.jpg', 1, 'text/plain'), UploadedFile::fake()->image('large.jpg')->size(5121)] as $file) {
        $this->postJson($endpoint, ['photos' => [$file]])->assertUnprocessable()->assertJsonValidationErrors('photos.0');
    }
    $this->postJson($endpoint, ['photos' => array_fill(0, 9, UploadedFile::fake()->image('valid.jpg'))])
        ->assertUnprocessable()->assertJsonValidationErrors('photos');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    expect(Storage::disk('public')->allFiles())->toBeEmpty()
        ->and($this->job->fresh()->photos)->toBeEmpty();
});
