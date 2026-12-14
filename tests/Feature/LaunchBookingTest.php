<?php

use App\Enums\OtpPurpose;
use App\Enums\PaymentMethod;
use App\Enums\RepairStatus;
use App\Mail\OperationsAlert;
use App\Models\NotificationLog;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use App\Services\DeviceIntakeService;
use App\Services\OtpService;
use App\Services\PickupArea;
use App\Services\RepairService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config(['payments.cashfree.client_id' => 'fixture', 'payments.cashfree.client_secret' => 'ephemeral-test-value', 'features.shop' => false, 'features.buyback' => false, 'features.scrap' => false,
        'features.mobile_repair' => false, 'features.doorstep_repair' => false, 'features.amc' => false,
        'services.otp.driver' => 'email', 'services.sms.driver' => 'disabled', 'services.whatsapp.driver' => 'disabled']);
});

it('refuses disabled accounts and malformed authentication channels', function () {
    $user = User::factory()->create(['is_active' => false]);
    $this->postJson('/api/v1/auth/verify', ['email' => $user->email, 'code' => '123456'])->assertUnprocessable();
    $this->postJson('/api/v1/auth/verify', ['email' => $user->email, 'channel' => 'phone', 'code' => '123456'])->assertUnprocessable();
    expect($user->tokens()->count())->toBe(0);
});

it('keeps email OTPs single-use, purpose-specific, expiring and rate limited without a test bypass', function () {
    $otp = new class extends OtpService
    {
        protected function isTestMode(): bool
        {
            return false;
        }
    };
    config(['brand.otp_send_limit' => 4]);
    $email = 'booking-test@example.test';
    $old = $otp->sendEmail($email);
    $code = $otp->sendEmail($email);
    expect($otp->verifyEmail($email, $old))->toBeFalse()
        ->and($otp->verifyEmail($email, $code, OtpPurpose::Booking))->toBeFalse()
        ->and($otp->verifyEmail($email, $code))->toBeTrue()
        ->and($otp->verifyEmail($email, $code))->toBeFalse();
    $locked = $otp->sendEmail($email);
    for ($n = 0; $n < 5; $n++) {
        expect($otp->verifyEmail($email, '000000'))->toBeFalse();
    }
    expect($otp->verifyEmail($email, $locked))->toBeFalse();
    $expired = $otp->sendEmail($email);
    expect(fn () => $otp->sendEmail($email))->toThrow(ValidationException::class);
    $this->travel(11)->minutes();
    expect($otp->verifyEmail($email, $expired))->toBeFalse();
});

it('includes the booked pickup fee in the approved quote and collects the balance once', function () {
    $this->seed();
    Setting::set(PickupArea::CHARGE_KEY, 125);
    $customer = User::factory()->create();
    $repairs = app(RepairService::class);
    $job = $repairs->book(['service_mode' => 'pickup_drop', 'pincode' => '560005'], $customer);
    Setting::set(PickupArea::CHARGE_KEY, 250);
    expect(fn () => $repairs->transition($job, RepairStatus::Diagnosed))->toThrow(ValidationException::class);
    Storage::fake('local');
    app(DeviceIntakeService::class)->record($job, 'intake', [
        'condition_notes' => 'Screen cracked', 'visible_damage' => 'Crack', 'accessories' => ['Charger'], 'serial_number' => 'SN001', 'estimated_value' => 12000,
        'photos' => [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('back.jpg')],
    ], User::role('super_admin')->firstOrFail());
    $job = $repairs->sendQuote($repairs->transition($job, RepairStatus::Diagnosed), 200000);
    expect($job->quote_amount)->toBe(212500)->and($job->inspection_fee)->toBe(0);
    $job = $repairs->transition($repairs->approveQuote($job), RepairStatus::InProgress);
    $ready = $repairs->transition($job, RepairStatus::Ready);
    foreach (['repair_booked', 'quote_sent', 'repair_ready', 'repair_delivery_otp'] as $template) {
        $mail = NotificationLog::where('channel', 'email')->where('recipient', $customer->email)->where('template_key', $template)->sole();
        expect($mail->body)->toContain($job->code)->not->toMatch('/doorstep|buyback|scrap|refurbished|AMC/i');
    }
    $delivered = $repairs->deliver($ready, $ready->delivery_otp);
    $paid = $repairs->recordPayment($delivered, PaymentMethod::Cash, 212500);
    expect($paid->status)->toBe(RepairStatus::Completed);
    expect(fn () => $repairs->recordPayment($delivered, PaymentMethod::Upi, 212500))->toThrow(ValidationException::class);
    $this->actingAs($customer)->get(route('payables.pay', ['repair', $paid->code]))->assertNotFound();
    expect($paid->fresh()->amount_paid)->toBe(212500);
});

it('offers the correct unpaid balance in the account and handles signed Cashfree repair captures once', function () {
    config(['payments.mode' => 'live', 'payments.cashfree.webhook_secret' => 'local-fixture-signing-only']);
    Http::preventStrayRequests();
    Mail::fake();
    $owner = User::factory()->create();
    $job = RepairJob::factory()->for($owner, 'user')->create([
        'status' => RepairStatus::Delivered, 'quote_amount' => 179900, 'amount_paid' => 0, 'total' => 270000,
        'payment_status' => 'pending', 'approved_at' => now(), 'rejected_at' => null,
    ]);
    $payment = $job->payments()->create(['gateway' => 'cashfree', 'method' => 'cashfree', 'status' => 'pending', 'gateway_order_id' => 'test-repair-1', 'amount' => 179900]);
    $endpoint = route('payables.pay', ['repair', $job->code]);
    $this->actingAs($owner)->get(route('account.repairs.show', $job->code))->assertOk()->assertSee($endpoint, false);
    $notify = function (int $timestamp, float $amount = 1799, string $currency = 'INR') {
        $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => 'test-repair-1'],
            'payment' => ['cf_payment_id' => 'test-repair-capture', 'payment_currency' => $currency, 'payment_amount' => $amount]]]);
        $signature = base64_encode(hash_hmac('sha256', $timestamp.$body, 'local-fixture-signing-only', true));

        return $this->call('POST', '/webhooks/cashfree', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => $signature, 'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        ], $body);
    };
    $notify(time() - 3600)->assertStatus(400);
    $notify(time(), 10)->assertOk();
    $notify(time(), 1799, 'USD')->assertOk();
    expect($job->fresh()->amount_paid)->toBe(0);
    $notify(time() * 1000)->assertOk();
    $notify(time() * 1000)->assertOk();
    Mail::assertQueued(OperationsAlert::class, fn ($mail) => $mail->subjectLine === 'Online payment received' && str_contains($mail->bodyText, $job->code));
    expect($job->fresh()->amount_paid)->toBe(179900)
        ->and($job->fresh()->status)->toBe(RepairStatus::Completed)
        ->and($payment->fresh()->gateway_id)->toBe('test-repair-capture')
        ->and($job->payments()->count())->toBe(1);
    $this->get(route('account.repairs.show', $job->code))->assertDontSee($endpoint, false);
});

it('rejects a conflicting or incorrect amount on the repair payment return', function () {
    config(['payments.mode' => 'live', 'payments.cashfree.base_url' => 'https://processor.test']);
    Http::fake(['*' => Http::response([
        'payment_status' => 'SUCCESS', 'order_id' => 'wrong-order', 'cf_payment_id' => 'test-121', 'payment_amount' => 0.01,
    ])]);
    $owner = User::factory()->create();
    $job = RepairJob::factory()->for($owner, 'user')->create([
        'status' => RepairStatus::Ready, 'quote_amount' => 130000, 'amount_paid' => 0, 'payment_status' => 'pending', 'rejected_at' => null,
    ]);
    $job->payments()->create(['gateway' => 'cashfree', 'method' => 'cashfree', 'status' => 'pending', 'gateway_order_id' => 'test-expected', 'amount' => 130000]);
    $this->actingAs($owner)->post(route('payables.verify', ['repair', $job->code]), ['cf_payment_id' => 'test-121'])->assertSessionHas('error');
    expect($job->fresh()->amount_paid)->toBe(0);
});
