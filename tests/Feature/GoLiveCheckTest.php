<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'app.debug' => false,
        'app.staging_basic_auth' => false,
        'app.staging_noindex' => false,
        'features.shop' => false,
        'features.buyback' => false,
        'features.scrap' => false,
        'features.mobile_repair' => false,
        'features.doorstep_repair' => false,
        'services.sms.driver' => 'disabled',
        'services.whatsapp.driver' => 'disabled',
        'services.shiprocket.driver' => 'disabled',
    ]);
});

it('lists the missing launch work in plain words', function () {
    Artisan::call('app:go-live-check');
    $output = Artisan::output();

    expect($output)->toContain('Public launch is not ready')
        ->toContain('Website runs in production mode')
        ->toContain('needs production')
        ->toContain('Staging password prompt is off')
        ->toContain('Search engines may index the site');
});

it('treats disabled SMS, WhatsApp, shipping and other services as decisions, not failures', function () {
    Artisan::call('app:go-live-check');
    $output = Artisan::output();

    expect($output)->toContain('off by owner decision')
        ->toContain('Off by owner decision');

    foreach (['SMS', 'WhatsApp', 'Courier shipping', 'Shop is off', 'Buyback is off', 'Scrap and e-waste is off'] as $item) {
        expect(preg_match('/  - .*'.preg_quote($item, '/').'/', $output))->toBe(0);
    }
});

it('reports the actual launch switches, MFA and the freshness of each disk independently', function () {
    config(['backup.backup.name' => 'LaunchCheck', 'backup.backup.destination.disks' => ['local', 's3'], 'ai.enabled' => false]);
    foreach (['local', 's3'] as $disk) {
        $store = Storage::fake($disk);
        $store->put('LaunchCheck/db.zip', 'db');
        if ($disk === 'local') {
            $store->put('LaunchCheck-uploads/files.zip', 'files');
        }
    }
    Artisan::call('app:go-live-check');
    $out = Artisan::output();
    foreach (['Database backup scheduled', 'Files backup scheduled', 'Files backup fresh on local', 'Staff 2FA enforced', 'Brand email set', 'Shop hours set', 'AI off', 'Unclaimed-device process', 'Pickup beyond city'] as $label) {
        expect($out)->toMatch('/'.preg_quote($label, '/').'[^\\n]*PASS/');
    }
    expect($out)->toMatch('/Files backup fresh on s3[^\\n]*FAIL/');
    config(['ai.enabled' => true]);
    Artisan::call('app:go-live-check');
    expect(Artisan::output())->toMatch('/AI off[^\\n]*FAIL/');
});
