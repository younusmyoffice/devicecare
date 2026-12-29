<?php

use App\Services\Notifications\MailNotificationDriver;

beforeEach(function () {
    config([
        'brand.name' => 'Mydeviceservice.com',
        'brand.phone' => '+91 85530 92000',
        'brand.support_email' => 'support@mydeviceservice.com',
        'brand.email' => 'support@mydeviceservice.com',
        'brand.address' => 'No. 51 & 52, 2nd Cross, New Bamboo Bazaar, Bangalore – 560051',
    ]);
});

it('renders each customer email with the brand, support contact and policy link', function (string $key, string $policySlug) {
    $driver = app(MailNotificationDriver::class);
    $policy = $driver->policyFor($key);

    $html = view('emails.branded', [
        'subjectLine' => 'Your update',
        'bodyText' => 'Hello. This is a test message.',
        'policySlug' => $policy['slug'] ?? null,
        'policyLabel' => $policy['label'] ?? null,
    ])->render();

    expect($html)->toContain('Mydeviceservice.com')
        ->not->toContain('DeviceCare')
        ->not->toContain('care@')
        ->toContain(e(config('brand.address')))
        ->toContain('support@mydeviceservice.com')
        ->toContain('+91 85530 92000')
        ->toContain(route('pages.show', $policySlug));
})->with([
    ['otp_login', 'privacy-policy'],
    ['repair_booked', 'cancellation-policy'],
    ['quote_sent', 'refund-policy'],
    ['repair_ready', 'warranty'],
    ['invoice_issued', 'refund-policy'],
    ['warranty_claim', 'warranty'],
]);

it('has a plain brand name and no care address in the seeded templates', function () {
    $seeder = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

    expect($seeder)->not->toContain('care@')
        ->toContain("['brand.name', 'Mydeviceservice.com', 'brand']")
        ->toContain("['brand.email', config('brand.email'), 'brand']");
});
