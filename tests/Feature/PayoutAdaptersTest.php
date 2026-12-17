<?php

use App\Services\Payouts\CashfreePayoutGateway;
use App\Services\Payouts\RazorpayXPayoutGateway;
use Illuminate\Support\Facades\Http;

it('submits RazorpayX beneficiary and payout amounts and reconciles their status', function (bool $upi) {
    config(['payments.payouts.razorpayx.base_url' => 'https://payout.test', 'payments.payouts.razorpayx.key' => 'fixture',
        'payments.payouts.razorpayx.secret' => 'api-fixture', 'payments.payouts.razorpayx.webhook_secret' => 'fixture-secret', 'payments.payouts.razorpayx.account_number' => '1234']);
    Http::preventStrayRequests();
    Http::fake([
        '*/contacts' => Http::response(['id' => 'contact']), '*/fund_accounts' => Http::response(['id' => 'fund']),
        '*/payouts' => Http::response(['id' => 'transfer', 'status' => 'queued']),
        '*/payouts/transfer' => Http::response(['status' => 'processed']),
    ]);
    $driver = new RazorpayXPayoutGateway;
    $details = ['name' => 'Tester', 'phone' => '9999999999', 'account' => '123456789', 'ifsc' => 'TEST0123456', 'vpa' => $upi ? 'test@bank' : null];
    $fund = $driver->createBeneficiary($details);
    $result = $driver->initiatePayout(['amount' => 12550, 'reference' => 'test-reference', 'beneficiary_id' => $fund['id']] + $details);
    expect($result['status'])->toBe('processing')->and($driver->fetchStatus($result['id'])['status'])->toBe('paid');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payouts') && $request['amount'] === 12550 && $request['mode'] === ($upi ? 'UPI' : 'NEFT'));
    expect($driver->verifyWebhook('body', hash_hmac('sha256', 'body', 'fixture-secret')))->toBeTrue()
        ->and($driver->verifyWebhook('body', hash_hmac('sha256', 'body', 'api-fixture')))->toBeFalse();
})->with([true, false]);

it('converts paise at the Cashfree transfer boundary and handles a reversed payout', function () {
    config(['payments.payouts.cashfree.base_url' => 'https://payout.test', 'payments.payouts.cashfree.client_id' => 'fixture',
        'payments.payouts.cashfree.client_secret' => 'fixture-secret']);
    Http::preventStrayRequests();
    Http::fake([
        '*/beneficiary' => Http::response(['status' => 'SUCCESS', 'data' => ['beneficiaryId' => 'bene']]),
        '*/requestTransfer' => Http::response(['status' => 'SUCCESS', 'data' => ['referenceId' => 'ref', 'transfer' => ['status' => 'PENDING']]]),
        '*getTransferStatus*' => Http::response(['data' => ['transfer' => ['status' => 'REVERSED']]]),
    ]);
    $driver = new CashfreePayoutGateway;
    $fund = $driver->createBeneficiary(['name' => 'Tester', 'account' => '123456789', 'ifsc' => 'TEST0123456']);
    $result = $driver->initiatePayout(['amount' => 12550, 'reference' => 'ref', 'beneficiary_id' => $fund['id']]);
    expect($result['status'])->toBe('processing')->and($driver->fetchStatus('ref')['status'])->toBe('failed');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/requestTransfer') && $request['amount'] === 125.5 && $request['transferMode'] === 'banktransfer');
});
