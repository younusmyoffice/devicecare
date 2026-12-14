<?php

use App\Enums\RepairStatus;
use App\Filament\Admin\Resources\RepairJobs\Pages\ListRepairJobs;
use App\Models\NotificationLog;
use App\Models\Service;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\RepairDocumentService;
use App\Services\RepairService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function uncertainJob(): array
{
    $staff = User::role('store_manager')->firstOrFail();
    $service = Service::availableForRepair()->firstOrFail();
    $job = app(RepairService::class)->book([
        'service_ids' => [$service->id],
        'device_category_id' => $service->category_id,
    ], User::factory()->create());
    $job = app(RepairService::class)->transition($job, RepairStatus::Diagnosed, $staff, 'Diagnosed');
    $job = app(RepairService::class)->flagUncertain($job, 'Liquid damage; the board may fail again.', $staff);
    $job = app(RepairService::class)->sendQuote($job, 450000);

    return [$job->fresh(), $staff];
}

it('needs a reason and refuses to clear the flag after approval', function () {
    [$job, $staff] = uncertainJob();
    $service = app(RepairService::class);

    expect($job->isOutcomeUncertain())->toBeTrue()
        ->and($job->uncertain_reason)->toContain('Liquid damage');

    expect(fn () => $service->flagUncertain($job, '  ', $staff))->toThrow(ValidationException::class);

    $service->approveQuote($job, 'shop', null, $staff, true);
    expect($job->fresh()->outcomeWasAcknowledged())->toBeTrue();

    expect(fn () => $service->clearUncertain($job->fresh(), $staff))->toThrow(ValidationException::class);
    expect($job->fresh()->isOutcomeUncertain())->toBeTrue();
});

it('refuses online approval without the acknowledgement and records it with the tick', function () {
    [$job] = uncertainJob();
    $url = route('repair.quote.approve', [$job->code, $job->approval_token]);

    $this->post($url)->assertSessionHasErrors('outcome_ack');
    expect($job->fresh()->status)->toBe(RepairStatus::QuoteSent);

    $this->post($url, ['outcome_ack' => '1'])->assertRedirect();

    $job->refresh();
    expect($job->status)->toBe(RepairStatus::Approved)
        ->and($job->outcome_ack_channel)->toBe('online')
        ->and($job->outcome_acknowledged_at)->not->toBeNull()
        ->and($job->outcome_ack_ip)->toBe('127.0.0.1');
});

it('shows the warning on the quote page, the quotation PDF and the quote email', function () {
    [$job] = uncertainJob();

    $this->get(route('repair.quote.show', [$job->code, $job->approval_token]))
        ->assertOk()
        ->assertSee('Uncertain outcome')
        ->assertSee('Liquid damage')
        ->assertSee('not refundable')
        ->assertSee('I understand this repair may not last');

    $this->get(route('repair.quote.pdf', [$job->code, $job->approval_token]))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    expect(NotificationLog::where('template_key', 'quote_sent')->get()
        ->contains(fn (NotificationLog $log) => str_contains($log->body, 'Uncertain outcome')))->toBeTrue();
});

it('prints the acknowledgement on the invoice and the job card', function () {
    [$job, $staff] = uncertainJob();
    app(RepairService::class)->approveQuote($job, 'shop', null, $staff, true);
    $job = $job->fresh();
    $job->update(['quote_amount' => 450000, 'payment_status' => 'paid', 'amount_paid' => 450000]);

    expect($job->uncertainOutcomeLine())->toContain('Uncertain outcome (customer acknowledged on');

    $invoice = app(InvoiceService::class)->forRepair($job);
    expect(Storage::disk('local')->exists($invoice->pdf_path))->toBeTrue();
    Storage::disk('public')->assertMissing($invoice->pdf_path);

    $pdf = app(RepairDocumentService::class)->jobCard($job)->output();
    expect(strlen($pdf))->toBeGreaterThan(1000);

    $html = view('pages.pdf.invoice', ['invoice' => $invoice, 'job' => $job])->render();
    expect($html)->toContain('Uncertain outcome (customer acknowledged on');
});

it('records what staff offered when a flagged repair returns under warranty', function () {
    [$job] = uncertainJob();
    $claim = $job->warrantyClaims()->create([
        'user_id' => $job->user_id,
        'issue' => 'Same fault came back',
        'status' => 'open',
        'uncertain_offer' => 'Free re-diagnosis; customer told the board is no longer repairable.',
    ]);

    expect($claim->fresh()->uncertain_offer)->toContain('Free re-diagnosis');
    expect($job->fresh()->warrantyClaims()->exists())->toBeTrue();
});

it('prevents direct approval and changing or replacing a recorded acceptance', function () {
    [$job,$staff] = uncertainJob();
    $service = app(RepairService::class);
    expect(fn () => $service->transition($job, RepairStatus::Approved))->toThrow(ValidationException::class);
    $approved = $service->approveQuote($job, 'phone', null, $staff, true);
    expect(fn () => $approved->update(['outcome_uncertain' => false]))->toThrow(ValidationException::class);
    expect(fn () => $service->approveQuote($job, 'shop', null, $staff, true))->toThrow(ValidationException::class);
    expect($job->fresh()->outcome_ack_channel)->toBe('phone');
});

it('mounts the actual Filament quote modal and validates a conditional reason', function () {
    $this->actingAs(User::role('super_admin')->firstOrFail());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $job = app(RepairService::class)->book(['service_mode' => 'walk_in'], User::factory()->create());
    $job = app(RepairService::class)->transition($job, RepairStatus::Diagnosed);
    Livewire::test(ListRepairJobs::class)
        ->callTableAction('sendQuote', $job, ['amount' => 4200, 'uncertain' => true, 'warning_reason' => '', 'diagnosis' => 'Screen'])
        ->assertHasTableActionErrors(['warning_reason' => 'required']);
    expect($job->refresh()->status)->toBe(RepairStatus::Diagnosed);
});
