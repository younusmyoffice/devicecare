<?php

use App\Models\Address;
use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->intruder = User::factory()->create(['phone' => '9811100001']);
    $this->intruder->assignRole('customer');
});

/** A different customer must never see or act on someone else's records. */
it('blocks access to another customer\'s repair, job card and warranty actions', function () {
    $job = RepairJob::query()->whereNotNull('user_id')->firstOrFail();
    expect($job->user_id)->not->toBe($this->intruder->id);

    $this->actingAs($this->intruder);
    expect($this->get(route('account.repairs.show', $job->code))->status())->toBeIn([403, 404]);
    expect($this->get(route('repair.jobcard', $job->code))->status())->toBe(403);
    expect($this->post(route('account.repairs.rate', $job->code), ['rating' => 1])->status())->toBeIn([403, 404]);
    expect($this->post(route('account.repairs.warranty', $job->code), ['issue' => 'x'])->status())->toBeIn([403, 404]);
});

it('blocks access to another customer\'s order, invoice and return', function () {
    $order = Order::query()->whereNotNull('user_id')->firstOrFail();

    $this->actingAs($this->intruder);
    expect($this->get(route('account.orders.show', $order->code))->status())->toBeIn([403, 404]);
    expect($this->get(route('account.orders.invoice', $order->code))->status())->toBeIn([403, 404]);
    expect($this->post(route('account.orders.return', $order->code), ['reason' => 'x'])->status())->toBeIn([403, 404]);
    expect($this->get(route('orders.thank-you', $order->code))->status())->toBeIn([403, 404]);
    expect($this->get(route('checkout.pay', $order->code))->status())->toBeIn([403, 404]);
});

it('blocks accepting or rejecting another customer\'s buyback offer', function () {
    $request = BuybackRequest::query()->whereNotNull('user_id')->first();
    if (! $request) {
        $this->markTestSkipped('no seeded buyback request with an owner');
    }

    $this->actingAs($this->intruder);
    expect($this->post(route('account.sell.accept', $request->code))->status())->toBeIn([403, 404]);
    expect($this->post(route('account.sell.reject', $request->code))->status())->toBeIn([403, 404]);
    expect($request->fresh()->status)->toEqual($request->status);
});

it('blocks deleting another customer\'s address', function () {
    $address = Address::query()->whereNotNull('user_id')->firstOrFail();

    $this->actingAs($this->intruder);
    expect($this->post(route('account.addresses.delete', $address))->status())->toBeIn([403, 404]);
    expect(Address::find($address->id))->not->toBeNull();
});

it('blocks paying for another customer\'s repair through the payment page', function () {
    $job = RepairJob::query()->whereNotNull('user_id')->whereNotNull('quote_amount')->firstOrFail();

    $this->actingAs($this->intruder);
    expect($this->get(route('payables.pay', ['repair', $job->code]))->status())->toBeIn([403, 404]);
});

it('does not leak other customers\' records in the data export', function () {
    $this->actingAs($this->intruder);
    $json = $this->get(route('account.data.export'))->assertOk()->getContent();

    $foreign = RepairJob::query()->where('user_id', '!=', $this->intruder->id)->value('code');
    expect($json)->not->toContain((string) $foreign);
});

it('sends security headers on public pages', function () {
    $response = $this->get('/');

    $response->assertOk();
    foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'] as $header) {
        expect($response->headers->has($header))->toBeTrue("missing {$header}");
    }
});
