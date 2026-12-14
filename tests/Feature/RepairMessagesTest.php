<?php

use App\Enums\RepairStatus;
use App\Mail\OperationsAlert;
use App\Models\NotificationLog;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Services\RepairService;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed();
    Mail::fake();
});
it('notifies once at every customer milestone and shows claim status only in the verified timeline', function () {
    $user = User::factory()->create();
    $s = app(RepairService::class);
    $job = $s->book(['service_mode' => 'walk_in'], $user);
    $job = $s->assignTechnician($job, User::role('technician')->firstOrFail());
    foreach ([RepairStatus::PickedUp, RepairStatus::Diagnosed] as $status) {
        $job = $s->transition($job, $status);
    }
    $job = $s->approveQuote($s->sendQuote($job, 50000));
    foreach ([RepairStatus::InProgress, RepairStatus::QualityCheck, RepairStatus::Ready] as $status) {
        $job = $s->transition($job, $status);
    }
    $job = $s->deliver($job, $job->delivery_otp);
    $claim = WarrantyClaim::create(['repair_job_id' => $job->id, 'user_id' => $user->id, 'status' => 'open', 'issue' => 'Display']);
    $claim->update(['status' => 'approved']);
    $claim->update(['resolution' => 'Replace part']);
    $emails = NotificationLog::where('recipient', $user->email)->where('channel', 'email')->get();
    foreach (['repair_booked', 'technician_assigned', 'repair_picked_up', 'repair_diagnosed', 'quote_sent', 'repair_approved', 'repair_in_progress', 'repair_quality_check', 'repair_ready', 'repair_delivered'] as $key) {
        $mail = $emails->where('template_key', $key)->sole();
        expect($mail->subject.$mail->body)->toContain($job->code)->not->toMatch('/buyback|scrap|insurance|doorstep|AMC|90.day warranty/i');
    }
    expect($emails->where('template_key', 'warranty_update'))->toHaveCount(2);
    $this->get(route('track.show', $job))->assertDontSee('Warranty claim #'.$claim->id);
    $this->actingAs($user)->get(route('track.show', $job))->assertOk()->assertSee('Warranty claim #'.$claim->id)->assertSee('Approved');
});
it('requires the configured Google review URL, waits three days and never asks twice', function () {
    $u = User::factory()->create();
    $job = RepairJob::factory()->for($u, 'user')->create(['status' => 'delivered', 'completed_at' => now()->subDays(2), 'rejected_at' => null]);
    $run = fn () => $this->artisan('repairs:request-reviews')->assertSuccessful();
    Setting::set('repairs.google_review_url', 'https://g.page/r/test/review');
    $run();
    expect($job->fresh()->review_requested_at)->toBeNull();
    $this->travel(1)->day();
    Setting::set('repairs.google_review_url', '');
    $run();
    expect($job->fresh()->review_requested_at)->toBeNull();
    Setting::set('repairs.google_review_url', 'https://g.page/r/test/review');
    $run();
    $run();
    expect($job->fresh()->review_requested_at)->not->toBeNull();
    expect(Mail::queued(OperationsAlert::class, fn ($m) => $m->hasTo($u->email) && str_contains($m->bodyText, 'https://g.page/r/test/review')))->toHaveCount(1);
});
