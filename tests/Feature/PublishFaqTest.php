<?php

use App\Models\Faq;
use Illuminate\Support\Facades\Artisan;

it('shows what it would publish without writing during a dry run', function () {
    $this->artisan('app:publish-faq --dry-run')
        ->expectsOutputToContain('Dry run:')
        ->assertSuccessful();

    expect(Faq::count())->toBe(0);
});

it('publishes the draft repair FAQ entries once and stays idempotent', function () {
    $this->artisan('app:publish-faq')->assertSuccessful();

    $count = Faq::where('page', 'repair')->count();

    expect($count)->toBe(11)
        ->and(Faq::where('question', 'Is diagnosis free?')->sole()->is_active)->toBeTrue();

    Artisan::call('app:publish-faq');

    expect(Faq::count())->toBe($count)
        ->and(Artisan::output())->toContain('0 created, 0 updated, '.$count.' unchanged');
});

it('refuses to publish in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('app:publish-faq')->assertFailed();

    expect(Faq::count())->toBe(0);
});
