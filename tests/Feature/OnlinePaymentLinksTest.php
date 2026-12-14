<?php

use App\Enums\PaymentStatus;
use App\Enums\RepairStatus;
use App\Models\RepairJob;

function approvedUnpaidRepair(): RepairJob
{
    test()->seed();
    $job = RepairJob::whereNotNull('approval_token')->whereNotNull('user_id')->firstOrFail();
    $job->forceFill([
        'status' => RepairStatus::Approved,
        'payment_status' => PaymentStatus::Pending,
        'quote_amount' => 150000,
        'amount_paid' => 0,
    ])->save();

    return $job->fresh();
}

it('offers online payment on the quote and repair pages while links are on', function () {
    config(['payments.show_online_links' => true]);
    $job = approvedUnpaidRepair();

    $this->actingAs($job->user)->get(route('repair.quote.show', [$job, $job->approval_token]))
        ->assertOk()->assertSee('Pay online now')->assertDontSee('Pay by cash or UPI when you collect your device.');
    $this->actingAs($job->user)->get('/account/repairs/'.$job->code)
        ->assertOk()->assertSee('Pay online now');
});

it('hides online payment and asks for cash or UPI while links are off', function () {
    config(['payments.show_online_links' => false]);
    $job = approvedUnpaidRepair();

    $this->actingAs($job->user)->get(route('repair.quote.show', [$job, $job->approval_token]))
        ->assertOk()->assertDontSee('Pay online now')->assertDontSee(route('payables.pay', ['repair', $job->code]))
        ->assertSee('Pay by cash or UPI when you collect your device.');
    $this->actingAs($job->user)->get('/account/repairs/'.$job->code)
        ->assertOk()->assertDontSee('Pay online now')->assertSee('Pay by cash or UPI when you collect your device.');
});
