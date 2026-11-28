<?php

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Enums\ScrapStatus;
use App\Models\Payout;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Services\Payouts\FakePayoutGateway;
use App\Services\Payouts\PayoutService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
    config(['payments.payouts.driver' => 'manual']);
});

function scrapPickupForPayout(): ScrapPickup
{
    return ScrapPickup::create([
        'code' => 'SCR-T'.fake()->unique()->numerify('#####'),
        'type' => 'household',
        'status' => ScrapStatus::Collected,
        'final_amount' => 75000,
        'estimated_amount' => 75000,
        'weight_total' => 5,
        'customer_name' => 'Payout Customer',
        'customer_phone' => '9876501234',
        'pincode' => '560038',
    ]);
}

it('records a manual payout with a downloadable receipt', function () {
    $pickup = scrapPickupForPayout();

    $payout = app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, [
        'name' => 'Payout Customer', 'vpa' => 'payout@upi',
    ], null, 'Scrap pickup');

    expect($payout->status)->toBe(PayoutStatus::Manual)
        ->and($payout->gateway)->toBe('manual')
        ->and($payout->beneficiary_vpa)->toBe('payout@upi');

    $pdf = app(PayoutService::class)->receipt($payout);
    expect($pdf)->toStartWith('%PDF');
});

it('validates the beneficiary details per payout method', function () {
    $pickup = scrapPickupForPayout();

    expect(fn () => app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, ['name' => 'A', 'vpa' => 'not-a-vpa']))
        ->toThrow(ValidationException::class);

    expect(fn () => app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Bank, ['name' => 'A', 'account' => '12', 'ifsc' => 'BAD']))
        ->toThrow(ValidationException::class);
});

it('sends payouts through the fake driver and retries failures', function () {
    config(['payments.payouts.driver' => 'fake']);
    $pickup = scrapPickupForPayout();

    FakePayoutGateway::$failNext = true;

    app(PayoutService::class)->send($pickup, 50000, PayoutMethod::Upi, ['name' => 'Retry Customer', 'vpa' => 'retry@upi']);

    $payout = Payout::latest('id')->first();
    expect($payout->status)->toBe(PayoutStatus::Failed)
        ->and($payout->failure_reason)->toContain('Simulated');

    $retried = app(PayoutService::class)->retry($payout);

    expect($retried->status)->toBe(PayoutStatus::Paid)
        ->and($retried->attempts)->toBe(2)
        ->and($retried->paid_at)->not->toBeNull();
});

it('does not create a duplicate payout for an already paid record', function () {
    $pickup = scrapPickupForPayout();

    $first = app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, ['name' => 'Dup', 'vpa' => 'dup@upi']);
    $second = app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, ['name' => 'Dup', 'vpa' => 'dup@upi']);

    expect($second->id)->toBe($first->id)
        ->and(Payout::where('payable_id', $pickup->id)->count())->toBe(1);
});

it('reconciles a payout from a signed webhook', function () {
    config(['payments.payouts.driver' => 'fake']);
    $pickup = scrapPickupForPayout();
    $payout = app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, ['name' => 'Hook', 'vpa' => 'hook@upi']);
    $payout->update(['status' => PayoutStatus::Processing]);

    $body = json_encode(['data' => ['transfer' => [
        'transferId' => $payout->reference,
        'status' => 'SUCCESS',
        'referenceId' => 'cf_transfer_1',
    ]]]);

    $signature = hash_hmac('sha256', $body, 'fake-payout-secret');

    $this->call('POST', '/webhooks/payouts', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
    ], $body)->assertOk();

    expect($payout->fresh()->status)->toBe(PayoutStatus::Paid)
        ->and($payout->fresh()->gateway_payout_id)->toBe('cf_transfer_1');
});

it('lets only the owner or staff download a payout receipt', function () {
    $pickup = scrapPickupForPayout();
    $payout = app(PayoutService::class)->send($pickup, 75000, PayoutMethod::Upi, ['name' => 'Owner', 'vpa' => 'owner@upi']);

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->get(route('payouts.receipt', $payout))->assertForbidden();

    $pickup->update(['user_id' => $stranger->id]);
    $this->actingAs($stranger)->get(route('payouts.receipt', $payout))->assertOk();

    $admin = User::where('phone', '9000000001')->firstOrFail();
    $this->actingAs($admin)->get(route('payouts.receipt', $payout))->assertOk();
});
