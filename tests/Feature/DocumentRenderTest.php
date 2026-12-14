<?php

use App\Enums\AmcStatus;
use App\Enums\CertificateType;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\AmcVisit;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Services\AmcService;
use App\Services\CertificateService;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    Storage::fake('public');
});

function pdfIsValid(string $bytes): void
{
    expect(substr($bytes, 0, 5))->toBe('%PDF-')
        ->and(strlen($bytes))->toBeGreaterThan(1000);
}

it('renders the GST invoice for a shop order', function () {
    $order = Order::query()->has('items')->firstOrFail();
    $invoice = app(InvoiceService::class)->forOrder($order);

    expect($invoice->number)->not->toBeEmpty();
    pdfIsValid(Storage::disk('local')->get($invoice->pdf_path));
    Storage::disk('public')->assertMissing($invoice->pdf_path);
});

it('renders the invoice for a repair job', function () {
    $job = RepairJob::query()->whereNotNull('quote_amount')->firstOrFail();
    $invoice = app(InvoiceService::class)->forRepair($job);

    pdfIsValid(Storage::disk('local')->get($invoice->pdf_path));
    Storage::disk('public')->assertMissing($invoice->pdf_path);
});

it('renders the job card and the repair quotation for the right people only', function () {
    $job = RepairJob::query()->whereNotNull('quote_amount')->whereNotNull('approval_token')->firstOrFail();

    $this->actingAs($job->user)->get(route('repair.jobcard', $job->code))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    $this->get(route('repair.quote.pdf', [$job->code, $job->approval_token]))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    $this->get(route('repair.quote.pdf', [$job->code, 'wrong-token']))->assertForbidden();
});

it('stops technicians from downloading job cards for jobs not assigned to them', function () {
    $job = RepairJob::query()->whereNotNull('technician_id')->firstOrFail();
    $other = User::factory()->create();
    $other->assignRole('technician');

    $this->actingAs($other)->get(route('repair.jobcard', $job->code))->assertForbidden();
    $this->actingAs($job->technician)->get(route('repair.jobcard', $job->code))->assertOk();
});

it('renders recycling and data-destruction certificates', function () {
    $pickup = ScrapPickup::query()->firstOrFail();
    $service = app(CertificateService::class);

    foreach ([CertificateType::Recycling, CertificateType::DataDestruction] as $type) {
        $certificate = $service->issue($pickup, $type, ['SN-TEST-001'], 12.5);
        pdfIsValid(Storage::disk('public')->get($certificate->file_path));
    }
});

it('renders the AMC visit report', function () {
    // Payout receipts are covered in PayoutTest.
    $plan = AmcPlan::firstOrFail();
    $contract = AmcContract::create([
        'code' => 'AMC-DOC1',
        'user_id' => User::factory()->create()->id,
        'amc_plan_id' => $plan->id,
        'company_name' => 'Document Test Co',
        'devices_count' => 3,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'amount' => $plan->price_per_device * 3,
        'status' => AmcStatus::Active,
    ]);
    app(AmcService::class)->scheduleVisits($contract->load('plan'));

    pdfIsValid(app(AmcService::class)->report(AmcVisit::query()->firstOrFail()));
});

it('renders the branded email layout with brand details', function () {
    $html = view('emails.branded', [
        'subjectLine' => 'Your repair is ready',
        'bodyText' => "Hello,\nYour repair RPR-1 is ready for delivery.",
    ])->render();

    expect($html)->toContain('Your repair is ready')
        ->toContain('RPR-1')
        ->toContain(brand('name'));
});

it('only moves legacy files after explicit application and retains the original on a hash mismatch', function () {
    $public = Storage::disk('public');
    $local = Storage::disk('local');
    $path = 'invoices/INV-1234567.pdf';
    $public->put($path, 'invoice proof');
    $this->artisan('repairs:private-files')->assertSuccessful();
    $public->assertExists($path);
    $local->put($path, 'different content');
    $this->artisan('repairs:private-files --apply')->assertFailed();
    $public->assertExists($path);
    $local->delete($path);
    $this->artisan('repairs:private-files --apply')->assertSuccessful();
    expect($local->get($path))->toBe('invoice proof');
    $public->assertMissing($path);
});
