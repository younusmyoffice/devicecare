<?php

use App\Enums\PaymentMethod;
use App\Mail\ShopReceipt;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\RepairService;
use Illuminate\Support\Facades\Mail;

it('issues numbered cash and UPI PDFs, separates staff totals and protects downloads', function () {
    $this->seed();
    Mail::fake();
    config(['brand.gst_registered' => false]);
    $user = User::factory()->create();
    $job = RepairJob::factory()->for($user, 'user')->create(['status' => 'ready', 'approved_at' => now(), 'quote_amount' => 240000, 'amount_paid' => 0, 'total' => 240000, 'rejected_at' => null, 'payment_status' => 'pending']);
    $admin = User::role('super_admin')->firstOrFail();
    $second = User::role('store_manager')->firstOrFail();
    app(RepairService::class)->recordPayment($job, PaymentMethod::Cash, 40000, $admin);
    app(RepairService::class)->recordPayment($job, PaymentMethod::Upi, 200000, $second);
    $rows = $job->receipts()->with('job')->orderBy('id')->get();
    expect($rows)->toHaveCount(2)->and($rows[0]->number())->not->toBe($rows[1]->number());
    Mail::assertQueued(ShopReceipt::class, 2);
    Mail::assertQueued(ShopReceipt::class, fn ($mail) => $mail->hasTo($user->email) && count($mail->attachments()) === 1);
    $url = route('receipt.download', $rows[0]);
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($user)->get(route('staff.receipts'))->assertForbidden();
    $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($admin)->get(route('staff.receipts'))->assertOk()->assertSee($rows[0]->number())->assertSee($second->name)->assertViewHas('total', ['cash' => 40000, 'upi' => 200000]);
    $this->get(route('staff.receipts', ['day' => today()->subDay()->toDateString()]))->assertDontSee($rows[0]->number());
    $invoice = app(InvoiceService::class)->forRepair($job->refresh());
    $invoice->customer_gstin = 'stale-gstin';
    foreach (['invoice', 'jobcard', 'quotation', 'receipt'] as $type) {
        $html = view('pages.pdf.'.$type, ['job' => $job, 'invoice' => $invoice, 'receipt' => $rows[0]])->render();
        expect($html)->toContain('Not registered under GST')->not->toMatch('/TAX INVOICE|GSTIN|\bHSN\b|\bSAC\b|SGST|CGST|IGST|Taxable value/i');
        if ($type !== 'receipt') {
            $job->warranty_days = 0;
            expect(view('pages.pdf.'.$type, compact('job', 'invoice'))->render())->toContain('No warranty');
        }
        if ($type === 'invoice') {
            expect($html)->toContain('>INVOICE<');
        }
    }
});
