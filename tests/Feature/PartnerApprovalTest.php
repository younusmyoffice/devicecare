<?php

use App\Models\NotificationLog;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Services\PartnerApproval;
use Illuminate\Support\Facades\URL;

it('links an existing account once and requires that applicant to accept the signed invitation', function () {
    $this->seed();
    $applicant = User::factory()->create(['phone' => '9111111111']);
    $record = PartnerApplication::create(['name' => $applicant->name, 'type' => 'technician', 'phone' => $applicant->phone, 'email' => $applicant->email, 'status' => 'pending']);
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
    $service = app(PartnerApproval::class);
    $service->approve($record);
    $service->approve($record);
    expect($record->fresh()->user_id)->toBe($applicant->id)->and($applicant->hasRole('technician'))->toBeFalse();
    $link = URL::temporarySignedRoute('partner.invite.accept', now()->addHour(), ['application' => $record->id]);
    $this->post($link)->assertForbidden();
    $this->actingAs($applicant)->post($link)->assertRedirect();
    expect($applicant->fresh()->hasRole('technician'))->toBeTrue();
    $this->post($link)->assertGone();
});

it('notifies a rejected partner once', function () {
    $this->seed();
    $applicant = User::factory()->create(['phone' => '9111111111']);
    $record = PartnerApplication::create(['name' => $applicant->name, 'type' => 'pickup_agent', 'phone' => $applicant->phone, 'status' => 'pending']);
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
    app(PartnerApproval::class)->reject($record);
    app(PartnerApproval::class)->reject($record);
    expect($record->fresh()->status)->toBe('rejected')
        ->and(NotificationLog::where('recipient', $record->phone)->where('template_key', 'partner_rejected')->count())->toBe(1);
});

it('keeps a repeated partner submission pending once', function () {
    $data = ['name' => 'Applicant', 'type' => 'pickup_agent', 'phone' => '9111111234'];
    $this->post(route('partner.store'), $data)->assertRedirect();
    $this->post(route('partner.store'), $data)->assertRedirect();
    expect(PartnerApplication::where('phone', $data['phone'])->where('type', $data['type'])->count())->toBe(1);
});
