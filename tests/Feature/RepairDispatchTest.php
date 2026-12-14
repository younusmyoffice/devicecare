<?php

use App\Enums\RepairStatus;
use App\Mail\OperationsAlert;
use App\Models\ContactMessage;
use App\Models\NotificationLog;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Services\DeviceIntakeService;
use App\Services\RepairService;
use App\Services\ShopAlerts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->travelTo(now()->next('Tuesday')->setTime(10, 0));
    $this->customer = User::factory()->create();
    $this->manager = User::role('store_manager')->firstOrFail();
    $this->agent = User::role('pickup_agent')->firstOrFail();
    $this->job = app(RepairService::class)->book(['service_mode' => 'pickup_drop', 'slot_date' => today(), 'address_snapshot' => ['line1' => '12 Test Street', 'phone' => '9888888888', 'pincode' => '560005']], $this->customer);
});
it('sends actionable shop alerts and a daily summary to the configured shop address', function () {
    $repairs = app(RepairService::class);
    $job = $this->job;
    $job->update(['status' => RepairStatus::Diagnosed]);
    $job = $repairs->approveQuote($repairs->sendQuote($job, 10000));
    WarrantyClaim::create(['repair_job_id' => $job->id, 'user_id' => $job->user_id, 'issue' => 'Test issue', 'status' => 'open']);
    ContactMessage::create(['name' => 'A', 'phone' => '9876511111', 'message' => 'Please help.']);
    $job = $repairs->book(['service_mode' => 'walk_in'], $this->customer);
    $job->update(['status' => RepairStatus::Diagnosed]);
    $repairs->rejectQuote($repairs->sendQuote($job, 10000));
    app(ShopAlerts::class)->summary();
    foreach (['New repair booking', 'Quote approved', 'Quote declined', 'New warranty claim', 'New contact message', 'Daily repair summary'] as $title) {
        Mail::assertQueued(OperationsAlert::class, fn ($mail) => $mail->hasTo(brand('email')) && str_starts_with($mail->subjectLine, $title));
    }
});
it('limits an assigned run to its agent and requires intake and a valid single-use delivery code', function () {
    $job = $this->job;
    $url = route('staff.runs.update', $job);
    $this->actingAs($this->customer)->get(route('staff.runs'))->assertForbidden();
    $this->actingAs($this->agent)->get(route('staff.runs'))->assertOk()->assertDontSee($job->code);
    $this->post($url, ['action' => 'assign', 'agent' => $this->agent->id])->assertForbidden();
    $this->actingAs($this->manager)->post($url, ['action' => 'assign', 'agent' => $this->agent->id])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($this->agent)->get(route('staff.runs'))->assertOk()->assertSee($job->code)->assertSee('12 Test Street')->assertSee('9888888888')->assertSee('google.com/maps');
    $this->post($url, ['action' => 'pickup'])->assertSessionHasErrors('intake');
    $job->refresh()->update(['status' => 'in_progress', 'approved_at' => now(), 'quote_amount' => 55000]);
    $job = app(RepairService::class)->transition($job, RepairStatus::Ready);
    $code = $job->delivery_otp;
    $this->post($url, ['action' => 'dispatch'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post($url, ['action' => 'dispatch'])->assertStatus(409);
    expect(NotificationLog::where('template_key', 'repair_out_for_drop')->count())->toBe(1);
    $this->post($url, ['action' => 'deliver', 'otp' => '000000'])->assertSessionHasErrors('otp');
    $this->post($url, ['action' => 'deliver', 'otp' => $code])->assertRedirect()->assertSessionHasNoErrors();
    expect($job->fresh()->delivery_otp)->toBeNull()->and($job->fresh()->status)->toBe(RepairStatus::Delivered);
    $this->post($url, ['action' => 'deliver', 'otp' => $code])->assertStatus(409);
});

it('requires assignment to a technician as well as a runner before confirming pickup', function () {
    $job = $this->job;
    $job->forceFill(['pickup_agent_id' => $this->agent->id])->save();
    Storage::fake('local');
    app(DeviceIntakeService::class)->record($job, 'intake', [
        'condition_notes' => 'Intact', 'visible_damage' => 'None', 'accessories' => 'Charger', 'serial_number' => 'SN002', 'estimated_value' => 12000,
        'photos' => [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('back.jpg')],
    ], $this->agent);
    $url = route('staff.runs.update', $job);
    $this->actingAs($this->agent)->post($url, ['action' => 'pickup'])->assertSessionHasErrors('technician');
    app(RepairService::class)->assignTechnician($job, User::role('technician')->firstOrFail());
    $this->post($url, ['action' => 'pickup'])->assertRedirect()->assertSessionHasNoErrors();
    expect($job->fresh()->status)->toBe(RepairStatus::PickedUp);
});
