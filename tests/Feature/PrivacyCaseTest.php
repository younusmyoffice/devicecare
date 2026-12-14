<?php

use App\Mail\OperationsAlert;
use App\Models\ConsentRecord;
use App\Models\Grievance;
use App\Models\PrivacyRequest;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\GrievanceService;
use App\Services\PrivacyCaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Mail::fake();
});

it('opens a guest privacy request with a 30 day due date and emails both sides', function () {
    $response = $this->post(route('privacy.request.store'), [
        'type' => 'correction',
        'name' => 'Asha Rao',
        'email' => 'asha@example.test',
        'field' => 'phone',
        'value' => '9876543210',
        'details' => 'My phone number is wrong.',
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    $request = PrivacyRequest::sole();

    expect($request->status)->toBe('received')
        ->and($request->reference)->toStartWith('PRV-')
        ->and($request->due_at->isSameDay(now()->addDays(30)))->toBeTrue()
        ->and($request->channel)->toBe('web');

    Mail::assertSent(OperationsAlert::class, fn ($mail) => $mail->hasTo('asha@example.test'));
    Mail::assertSent(OperationsAlert::class, fn ($mail) => $mail->hasTo(brand('email')));
});

it('needs the extra detail for correction, withdrawal and nomination requests', function () {
    foreach ([
        ['type' => 'correction'],
        ['type' => 'consent_withdrawal', 'details' => 'Stop all'],
        ['type' => 'nomination', 'details' => 'Nominate my brother'],
    ] as $override) {
        $this->post(route('privacy.request.store'), array_merge([
            'name' => 'Asha Rao', 'email' => 'asha@example.test',
        ], $override))->assertSessionHasErrors();
    }

    expect(PrivacyRequest::count())->toBe(0);
});

it('lets an admin complete a request and emails the customer', function () {
    $staff = User::role('super_admin')->firstOrFail();
    $request = app(PrivacyCaseService::class)->open([
        'type' => 'export', 'name' => 'Asha', 'email' => 'asha@example.test',
    ], null, '127.0.0.1');

    $request = app(PrivacyCaseService::class)->complete($request, $staff);

    expect($request->status)->toBe('completed')->and($request->completed_at)->not->toBeNull();
    Mail::assertSent(OperationsAlert::class, fn ($mail) => str_contains($mail->subjectLine, 'complete'));
});

it('anonymises a deleted account but keeps repair and warranty records', function () {
    $staff = User::role('super_admin')->firstOrFail();
    $user = RepairJob::query()->whereNotNull('user_id')->firstOrFail()->user;
    $repairs = $user->repairJobs()->count();

    $request = app(PrivacyCaseService::class)->open([
        'type' => 'deletion', 'name' => $user->name, 'email' => $user->email,
    ], $user, '127.0.0.1');

    app(PrivacyCaseService::class)->completeDeletion($request, $staff);

    $user->refresh();
    expect($user->name)->toBe('Deleted customer')
        ->and($user->email)->toBeNull()
        ->and($user->repairJobs()->count())->toBe($repairs)
        ->and($request->fresh()->status)->toBe('completed');
});

it('acknowledges a grievance within two working days and resolves it within 30 days', function () {
    $this->travelTo(Carbon::parse('2026-12-19 10:00:00')); // Saturday
    $staff = User::role('store_manager')->firstOrFail();

    $this->post(route('grievance.store'), [
        'name' => 'Ravi', 'email' => 'ravi@example.test', 'subject' => 'Late repair',
        'message' => 'My laptop repair is three weeks late.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $grievance = Grievance::sole();
    // Saturday + 2 working days skips Sunday: Monday and Tuesday.
    expect($grievance->due_acknowledge_at->toDateString())->toBe('2026-12-22')
        ->and($grievance->due_resolve_at->toDateString())->toBe('2027-01-18');

    $service = app(GrievanceService::class);
    expect(fn () => $service->resolve($grievance, '', $staff))->toThrow(ValidationException::class);

    $grievance = $service->acknowledge($grievance, $staff);
    expect($grievance->status)->toBe('acknowledged');

    $grievance = $service->resolve($grievance, 'Repair finished and delivered free of charge.', $staff);
    expect($grievance->status)->toBe('resolved')->and($grievance->resolution)->toContain('delivered');
    Mail::assertSent(OperationsAlert::class, fn ($mail) => str_contains($mail->subjectLine, 'resolved'));
});

it('alerts staff about overdue privacy cases and grievance deadlines', function () {
    $request = PrivacyRequest::create([
        'reference' => 'PRV-OVERDUE1', 'name' => 'Asha', 'email' => 'asha@example.test',
        'type' => 'export', 'status' => 'received', 'due_at' => now()->subDay(),
    ]);
    $grievance = Grievance::create([
        'reference' => 'GRV-OVERDUE1', 'name' => 'Ravi', 'email' => 'ravi@example.test',
        'subject' => 'Late', 'message' => 'Very late repair work.',
        'status' => 'received', 'due_acknowledge_at' => now()->subDays(2), 'due_resolve_at' => now()->subDay(),
    ]);

    $this->artisan('privacy:check-deadlines')->assertSuccessful();

    Mail::assertSent(OperationsAlert::class, fn ($mail) => str_contains($mail->bodyText, $request->reference)
        && str_contains($mail->bodyText, $grievance->reference));
});

it('records the cookie choice and lets the customer withdraw marketing consent in one click', function () {
    Mail::fake();
    $this->postJson(route('consent.cookie'), ['value' => 'all'])->assertOk();

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('account.marketing.opt-in'))->assertRedirect();
    expect($user->fresh()->marketing_opt_in_at)->not->toBeNull();

    $this->post(route('account.marketing.withdraw'))->assertRedirect();

    expect($user->fresh()->marketing_opt_out_at)->not->toBeNull();
    expect(ConsentRecord::where('subject_key', ConsentRecord::COOKIE)->count())->toBe(1)
        ->and(ConsentRecord::where('subject_key', ConsentRecord::MARKETING)->count())->toBe(2)
        ->and(ConsentRecord::first()->version)->not->toBeEmpty();
});

it('tracks account self-service separately and protects cases and deletion from other users', function () {
    $user = User::factory()->create(['email' => null, 'phone' => '9898989898', 'phone_verified_at' => now()]);
    $this->actingAs($user)->get(route('account.data.export'))->assertOk();
    $this->post(route('account.delete-request'), ['reason' => 'Leave'])->assertSessionHasNoErrors();
    $case = PrivacyRequest::where('type', 'deletion')->sole();
    expect($case->status)->toBe('received')->and(PrivacyRequest::where('type', 'export')->sole()->status)->toBe('completed');
    $this->get(route('privacy.request'))->assertSee($case->reference);
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('privacy.request'))->assertDontSee($case->reference);
    expect(fn () => app(PrivacyCaseService::class)->completeDeletion($case, $other))->toThrow(HttpException::class);
    $user->createToken('test');
    $staff = User::role('super_admin')->firstOrFail();
    app(PrivacyCaseService::class)->completeDeletion($case, $staff);
    expect($user->fresh()->is_active)->toBeFalse()->and($user->tokens()->exists())->toBeFalse();
    expect(fn () => app(PrivacyCaseService::class)->completeDeletion($case, $staff))->toThrow(ValidationException::class);
});
