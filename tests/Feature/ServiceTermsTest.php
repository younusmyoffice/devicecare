<?php

use App\Enums\PaymentMethod;
use App\Enums\RepairStatus;
use App\Models\AmcPlan;
use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\Payment;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\AmcService;
use App\Services\InvoiceService;
use App\Services\RepairService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
});

it('keeps diagnosis free in every booking mode even when a fee is stored', function () {
    $repairs = app(RepairService::class);
    Setting::set('brand.inspection_fee', 29900, 'brand', 'integer');

    foreach (['doorstep', 'pickup_drop', 'walk_in'] as $mode) {
        $job = $repairs->book(['service_mode' => $mode]);
        expect($job->inspection_fee)->toBe(0)->and($job->total)->toBe(0);
    }

    $this->get(route('repair.book'))->assertOk()
        ->assertSee('Free diagnosis')
        ->assertDontSee('Inspection fee');
});

it('bills nothing after a quote is declined, whatever fee is stored', function () {
    Storage::fake('public');
    Setting::set('brand.inspection_fee', 29900, 'brand', 'integer');
    $owner = User::factory()->create();
    $repairs = app(RepairService::class);
    $job = $repairs->book(['service_ids' => [Service::firstOrFail()->id]], $owner);
    $job = $repairs->transition($job, RepairStatus::Diagnosed);
    $job = $repairs->sendQuote($job, 150000);
    $this->actingAs($owner)->get(route('track.invoice', $job->code))->assertNotFound();
    $this->get(route('payables.pay', ['repair', $job->code]))->assertNotFound();

    $job = $repairs->rejectQuote($job);
    $job = $repairs->transition($job, RepairStatus::Completed);
    $job->recalculateTotals();
    expect($job->quote_amount)->toBe(150000)->and($job->total)->toBe(0);
    expect(fn () => $repairs->recordPayment($job, PaymentMethod::Cash, 150000))
        ->toThrow(ValidationException::class);
    $invoice = app(InvoiceService::class)->forRepair($job);
    expect($invoice->total)->toBe(0);
    $this->get(route('payables.pay', ['repair', $job->code]))->assertNotFound();
    expect(Payment::whereMorphedTo('payable', $job)->exists())->toBeFalse();
});

it('retains the original amount on legacy jobs when a quote is declined', function (int $fee) {
    Storage::fake('public');
    $owner = User::factory()->create();
    $repairs = app(RepairService::class);
    $job = $repairs->book(['service_ids' => [Service::firstOrFail()->id]], $owner);
    // Historic jobs may have been booked before free diagnosis took effect.
    expect($job->inspection_fee)->toBe(0);
    $job->update(['inspection_fee' => $fee]);
    Setting::set('brand.inspection_fee', 0, 'brand', 'integer');
    expect($job->fresh()->inspection_fee)->toBe($fee);
    $job = $repairs->transition($job, RepairStatus::Diagnosed);
    $job = $repairs->sendQuote($job, 150000);
    $this->actingAs($owner)->get(route('track.invoice', $job->code))->assertNotFound();
    $this->get(route('payables.pay', ['repair', $job->code]))->assertNotFound();

    $job = $repairs->rejectQuote($job);
    $job = $repairs->transition($job, RepairStatus::Completed);
    $job->recalculateTotals();
    expect($job->quote_amount)->toBe(150000)->and($job->total)->toBe($fee);
    expect(fn () => $repairs->recordPayment($job, PaymentMethod::Cash, 150000))
        ->toThrow(ValidationException::class);
    $invoice = app(InvoiceService::class)->forRepair($job);
    expect($invoice->total)->toBe($fee);
    if ($fee === 0) {
        $this->get(route('payables.pay', ['repair', $job->code]))->assertNotFound();
        expect(Payment::whereMorphedTo('payable', $job)->exists())->toBeFalse();
    } else {
        $this->get(route('payables.pay', ['repair', $job->code]))->assertOk();
        expect(Payment::whereMorphedTo('payable', $job)->sole()->amount)->toBe($fee);
    }
})->with([0, 29900]);

it('schedules the agreed annual visit count on purchase without duplicates on rerun', function (string $slug, int $count) {
    $this->travelTo(now()->startOfMonth());
    $plan = AmcPlan::where('slug', $slug)->sole();
    $plan->visits_per_year = $count;
    $plan->save();
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('business.amc.store', $slug), [
        'company_name' => 'Test purchaser',
        'devices_count' => $plan->min_devices,
    ])->assertRedirect(route('account.amc'));

    $contract = $plan->contracts()->whereBelongsTo($owner)->sole();
    $dates = $contract->visits()->orderBy('scheduled_for')->get()->map(fn ($visit) => $visit->scheduled_for->toDateString());
    $expected = collect(range(0, $count - 1))->map(fn ($index) => $contract->start_date->copy()->addMonths($index * intdiv(12, $count))->toDateString());
    expect($dates->all())->toBe($expected->all())
        ->and(app(AmcService::class)->scheduleVisits($contract))->toBe(0);
})->with([['essential-amc', 2], ['business-amc', 4], ['enterprise-amc', 12]]);

it('books pickup and walk-in API inspections using both the public aliases and the booking modes', function () {
    Setting::set('brand.inspection_fee', 0, 'brand', 'integer');
    $data = [
        'device_category_id' => DeviceCategory::active()->firstOrFail()->id,
        'brand_id' => Brand::active()->firstOrFail()->id,
        'service_ids' => [Service::active()->firstOrFail()->id],
        'customer_name' => 'Inspection test',
        'customer_phone' => '9876500014',
        'address' => ['line1' => '12 MG Road', 'city_id' => City::active()->firstOrFail()->id, 'pincode' => '560001'],
    ];

    foreach (['pickup' => 'pickup_drop', 'walkin' => 'walk_in', 'pickup_drop' => 'pickup_drop', 'walk_in' => 'walk_in'] as $input => $mode) {
        $response = $this->postJson('/api/v1/repair/bookings', $data + ['service_mode' => $input])
            ->assertCreated()->assertJsonPath('data.service_mode', $mode);
        expect(RepairJob::where('code', $response->json('data.code'))->sole()->inspection_fee)->toBe(0);
    }
});
