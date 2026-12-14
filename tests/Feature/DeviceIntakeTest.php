<?php

use App\Livewire\Staff\DeviceIntakeForm;
use App\Mail\RepairJobCardMail;
use App\Models\DeviceIntake;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\DeviceIntakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    Storage::fake('local');
    Mail::fake();
});

function intakeJob(): RepairJob
{
    $job = RepairJob::query()->whereNotNull('user_id')->firstOrFail();
    $job->update(['technician_id' => User::role('technician')->firstOrFail()->id]);

    return $job->fresh();
}

function intakePayload(): array
{
    return [
        'condition_notes' => 'Screen scratches, keyboard complete, ports clean.',
        'visible_damage' => 'Small dent on the lid.',
        'accessories' => 'charger, bag',
        'serial_number' => 'SN-INTAKE-01',
        'estimated_value' => '45000',
        'photos' => [
            UploadedFile::fake()->image('front.jpg'),
            UploadedFile::fake()->image('lid.jpg'),
        ],
    ];
}

it('records an intake, emails the job card, and shows the record on the PDF', function () {
    $job = intakeJob();
    $staff = User::role('store_manager')->firstOrFail();

    $intake = app(DeviceIntakeService::class)->record($job, DeviceIntake::STAGE_INTAKE, intakePayload(), $staff);

    expect($intake->estimated_value)->toBe(4500000)
        ->and($intake->accessoriesList())->toBe(['charger', 'bag'])
        ->and($intake->photos)->toHaveCount(2)
        ->and($intake->recorded_by)->toBe($staff->id);

    foreach ($intake->photos as $path) {
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    Mail::assertSent(RepairJobCardMail::class, fn (RepairJobCardMail $mail) => $mail->job->is($job));

    $this->actingAs($job->user)->get(route('repair.jobcard', $job->code))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('refuses a record without enough photos, without a value or without condition notes', function () {
    $job = intakeJob();
    $staff = User::role('store_manager')->firstOrFail();
    $service = app(DeviceIntakeService::class);

    foreach ([
        ['photos' => [UploadedFile::fake()->image('one.jpg')]],
        ['serial_number' => ''], ['visible_damage' => ''], ['accessories' => ''],
        ['photos' => ['.env', 'other-job.jpg']],
        ['photos' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->create('two.jpg', 1, 'text/plain')]],
        ['estimated_value' => '0'],
        ['condition_notes' => ''],
    ] as $override) {
        expect(fn () => $service->record($job, DeviceIntake::STAGE_INTAKE, array_merge(intakePayload(), $override), $staff))
            ->toThrow(ValidationException::class);
    }

    expect($job->intakes()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('keeps the record read-only for staff and lets an admin correct it with an audit trail', function () {
    $job = intakeJob();
    $manager = User::role('store_manager')->firstOrFail();
    $intake = app(DeviceIntakeService::class)->record($job, DeviceIntake::STAGE_INTAKE, intakePayload(), $manager);

    expect(fn () => app(DeviceIntakeService::class)->record($job, DeviceIntake::STAGE_INTAKE, intakePayload(), $manager))
        ->toThrow(ValidationException::class);
    expect(fn () => app(DeviceIntakeService::class)->correct($intake, intakePayload(), $manager))
        ->toThrow(ValidationException::class);

    $admin = User::role('super_admin')->firstOrFail();
    app(DeviceIntakeService::class)->correct($intake, array_merge(intakePayload(), ['condition_notes' => 'Corrected note']), $admin);

    expect($intake->fresh()->condition_notes)->toBe('Corrected note');
    expect(DB::table('activity_log')->where('description', 'like', '%corrected by admin%')->exists())->toBeTrue();
});

it('lets the phone page record a handover for an assigned technician and refuses other staff', function () {
    $job = intakeJob();
    $technician = $job->technician;

    Livewire::actingAs($technician)
        ->test(DeviceIntakeForm::class, ['job' => $job, 'stage' => 'handover'])
        ->set('conditionNotes', 'Returned in good condition.')
        ->set('estimatedValue', '45000')
        ->set('newPhotos', [UploadedFile::fake()->image('back.jpg'), UploadedFile::fake()->image('screen.jpg')])
        ->call('save')
        ->assertHasNoErrors();

    expect($job->fresh()->handoverRecord()?->stage)->toBe('handover');

    $other = User::factory()->create();
    $other->assignRole('technician');
    $this->actingAs($other)->get(route('staff.devices.record', [$job->code, 'intake']))->assertForbidden();

    $customer = User::factory()->create();
    $this->actingAs($customer)->get(route('staff.devices.record', [$job->code, 'intake']))->assertForbidden();
});

it('shows the saved record read-only on the phone page', function () {
    $job = intakeJob();
    $manager = User::role('store_manager')->firstOrFail();
    app(DeviceIntakeService::class)->record($job, DeviceIntake::STAGE_INTAKE, intakePayload(), $manager);

    Livewire::actingAs($manager)
        ->test(DeviceIntakeForm::class, ['job' => $job->fresh(), 'stage' => 'intake'])
        ->assertSet('conditionNotes', 'Screen scratches, keyboard complete, ports clean.')
        ->assertSee('read-only')
        ->assertDontSee('Save record');
});

it('only allows a pickup agent to access an assigned device', function () {
    $agent = User::role('pickup_agent')->firstOrFail();
    $job = intakeJob();
    $url = route('staff.devices.record', [$job->code, 'intake']);
    $this->actingAs($agent)->get($url)->assertForbidden();
    $job->forceFill(['pickup_agent_id' => $agent->id])->save();
    $this->get($url)->assertOk();
});
