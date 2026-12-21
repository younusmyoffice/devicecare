<?php

use App\Mail\OperationsAlert;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\DirectoryListing;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemOperator;
use Spatie\Backup\Config\Config;

function healthyBackup(string $disk = 'drill'): void
{
    Storage::fake($disk);
    config(['backup.backup.destination.disks' => [$disk], 'backup.backup.name' => 'DeviceCare']);
    Storage::disk($disk)->put('DeviceCare-uploads/'.now()->format('Y-m-d-H-i-s').'.zip', 'fixture');
    Storage::disk($disk)->put('DeviceCare/'.now()->format('Y-m-d-H-i-s').'.zip', 'fixture');
}

function healthySignals(int $status = 200): void
{
    Storage::fake('local');
    Storage::fake('public');
    Storage::disk('local')->makeDirectory('logs');
    config([
        'monitoring.health_url' => 'https://devicecare.test/up',
        'monitoring.alert_email' => null,
        'monitoring.log_path' => Storage::disk('local')->path('logs'),
    ]);
    Http::fake(['https://devicecare.test/up' => Http::response($status === 200 ? 'ok' : 'down', $status)]);
    cache()->put('scheduler_last_run', now());
    healthyBackup();
}

it('passes when the app, database, queue, scheduler and backup are healthy', function () {
    healthySignals();
    Mail::fake();

    $this->artisan('app:health-check')->assertSuccessful();

    Mail::assertNothingSent();
});

it('requires a recent backup on every configured disk', function () {
    healthySignals();
    Storage::fake('s3');
    config([
        'backup.backup.destination.disks' => ['local', 's3'],
        'backup.backup.name' => 'DeviceCare',
    ]);
    $backup = 'DeviceCare/'.now()->format('Y-m-d-H-i-s').'.zip';
    Storage::disk('local')->put($backup, 'fixture');
    foreach (['local', 's3'] as $disk) {
        Storage::disk($disk)->put('DeviceCare-uploads/'.basename($backup), 'fixture');
    }
    Storage::disk('s3')->put($backup, 'fixture');

    $this->artisan('app:health-check')->assertSuccessful();

    Storage::disk('s3')->deleteDirectory('DeviceCare');

    $this->artisan('app:health-check')->assertFailed();
});

it('builds the s3 backup disk from the Backblaze settings', function () {
    config([
        'filesystems.disks.s3.key' => 'test-key',
        'filesystems.disks.s3.secret' => 'test-secret',
        'filesystems.disks.s3.region' => 'eu-central-003',
        'filesystems.disks.s3.bucket' => 'mydeviceservicebucketprd',
        'filesystems.disks.s3.endpoint' => 'https://s3.eu-central-003.backblazeb2.com',
        'filesystems.disks.s3.use_path_style_endpoint' => false,
    ]);

    expect(Storage::disk('s3')->getAdapter())->toBeInstanceOf(AwsS3V3Adapter::class);
});

it('cleans old backups on local and s3 disks', function () {
    Storage::fake('local');
    Storage::fake('s3');
    config([
        'backup.backup.destination.disks' => ['local', 's3'],
        'backup.backup.name' => 'DeviceCare',
    ]);
    $old = 'DeviceCare/2020-01-01-00-00-00.zip';
    $new = 'DeviceCare/'.now()->format('Y-m-d-H-i-s').'.zip';

    foreach (['local', 's3'] as $disk) {
        Storage::disk($disk)->put($old, 'old');
        Storage::disk($disk)->put($new, 'new');
    }

    $this->artisan('backup:clean', ['--disable-notifications' => true])->assertSuccessful();

    foreach (['local', 's3'] as $disk) {
        expect(Storage::disk($disk)->exists($old))->toBeFalse()
            ->and(Storage::disk($disk)->exists($new))->toBeTrue();
    }
});

it('emails the configured address when a check fails', function () {
    healthySignals(500);
    config(['monitoring.alert_email' => 'ops@devicecare.test']);
    Mail::fake();

    $this->artisan('app:health-check')->assertFailed();

    Mail::assertSent(OperationsAlert::class, fn (OperationsAlert $mail) => str_contains($mail->subjectLine, 'mydeviceservice health alert'));
});

it('logs instead of emailing when no alert address is configured', function () {
    healthySignals(503);
    Mail::fake();
    Log::spy();

    $this->artisan('app:health-check')
        ->expectsOutputToContain('Alert logged locally')
        ->assertFailed();

    Mail::assertNothingSent();
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => $message === 'mydeviceservice health check failed')->once();
});

it('fails when recent errors exceed the configured threshold', function () {
    healthySignals();
    config([
        'monitoring.alert_email' => 'ops@devicecare.test',
        'monitoring.error_threshold' => 2,
        'monitoring.error_window_minutes' => 15,
    ]);
    $stamp = now()->format('Y-m-d H:i:s');
    Storage::disk('local')->put('logs/laravel.log', implode("\n", [
        "[{$stamp}] production.ERROR: first failure",
        "[{$stamp}] production.CRITICAL: second failure",
        "[{$stamp}] production.ERROR: third failure",
    ])."\n");
    Mail::fake();

    $this->artisan('app:health-check')->assertFailed();

    Mail::assertSent(OperationsAlert::class, fn (OperationsAlert $mail) => str_contains($mail->subjectLine, 'mydeviceservice health alert'));
});

it('produces a composer and npm audit report and emails it', function () {
    config([
        'monitoring.alert_email' => 'ops@devicecare.test',
        'monitoring.composer_bin' => 'composer',
        'monitoring.npm_bin' => 'npm',
    ]);
    Storage::fake('local');
    Mail::fake();
    Process::fake([
        '*composer*audit*' => Process::result(json_encode([
            'advisories' => ['vendor/pkg' => [['advisoryId' => 'CVE-2026-1']]],
            'abandoned' => [],
        ])),
        '*npm*audit*' => Process::result(json_encode([
            'metadata' => ['vulnerabilities' => ['total' => 2]],
            'vulnerabilities' => ['left-pad' => ['severity' => 'high']],
        ])),
    ]);

    $this->artisan('app:audit-report')->assertSuccessful();

    $path = config('monitoring.audit_report_path').'/audit-'.now()->format('Y-m-d').'.json';
    expect(Storage::disk('local')->exists($path))->toBeTrue();

    $report = json_decode(Storage::disk('local')->get($path), true);
    expect($report['composer']['advisories'])->toBe(1)
        ->and($report['npm']['advisories'])->toBe(2);

    Mail::assertSent(OperationsAlert::class, fn (OperationsAlert $mail) => str_contains($mail->subjectLine, '3 advisories'));
});

it('logs the audit report when no address is configured', function () {
    config([
        'monitoring.alert_email' => null,
        'monitoring.composer_bin' => 'composer',
        'monitoring.npm_bin' => 'npm',
    ]);
    Storage::fake('local');
    Mail::fake();
    Log::spy();
    Process::fake([
        '*composer*audit*' => Process::result(json_encode(['advisories' => []])),
        '*npm*audit*' => Process::result(json_encode(['metadata' => ['vulnerabilities' => ['total' => 0]]])),
    ]);

    $this->artisan('app:audit-report')
        ->expectsOutputToContain('Report logged locally')
        ->assertSuccessful();

    Mail::assertNothingSent();
    Log::shouldHaveReceived('info')->withArgs(fn (string $message) => $message === 'mydeviceservice weekly dependency audit')->once();
});

it('marks the audit report incomplete when a tool cannot run', function () {
    config([
        'monitoring.alert_email' => 'ops@devicecare.test',
        'monitoring.composer_bin' => 'composer',
        'monitoring.npm_bin' => 'npm',
    ]);
    Storage::fake('local');
    Mail::fake();
    Process::fake([
        '*composer*audit*' => Process::result('', 'composer: command not found', 127),
        '*npm*audit*' => Process::result(json_encode(['metadata' => ['vulnerabilities' => ['total' => 0]]])),
    ]);

    $this->artisan('app:audit-report')->assertFailed();

    Mail::assertSent(OperationsAlert::class, fn (OperationsAlert $mail) => str_contains($mail->subjectLine, 'incomplete'));
});

it('fails health for a missing or stale upload archive independently of database dumps', function () {
    healthySignals();
    $disk = Storage::disk('drill');
    $disk->deleteDirectory('DeviceCare-uploads');
    $this->artisan('app:health-check')->expectsOutputToContain('Last files backup')->assertFailed();
    $old = 'DeviceCare-uploads/'.now()->subWeek()->format('Y-m-d-H-i-s').'.zip';
    $disk->put($old, 'fixture');
    touch($disk->path($old), now()->subWeek()->timestamp);
    $this->artisan('app:health-check')->assertFailed();
});

it('backs up both upload roots without recursively copying archives, logs or generated assets', function () {
    foreach (['local', 'public', 's3'] as $disk) {
        Storage::fake($disk);
    }
    $private = Storage::disk('local');
    $public = Storage::disk('public');
    $private->put('device-intakes/sample.jpg', 'intake');
    $private->put('MyTest/previous.zip', 'old');
    $public->put('invoices/test.pdf', 'invoice');
    $private->put('logs/app.log', 'log');
    $public->put('build/script.js', 'asset');
    $config = config('upload_backup');
    $config['backup']['name'] = 'MyTest-uploads';
    $config['backup']['destination']['disks'] = ['local', 's3'];
    $config['backup']['password'] = null;
    $files = &$config['backup']['source']['files'];
    $files['include'] = [$private->path(''), $public->path('')];
    $files['relative_path'] = dirname(rtrim($private->path(''), '/'));
    $files['exclude'] = [$private->path('MyTest'), $private->path('logs'), $public->path('build')];
    config(['upload_backup' => $config, 'backup.backup.source.files.relative_path' => $files['relative_path']]);
    app()->forgetInstance(Config::class);
    $this->artisan('backup:run', ['--only-files' => true, '--config' => 'upload_backup', '--disable-notifications' => true])->assertSuccessful();
    foreach (['local', 's3'] as $disk) {
        $archive = collect(Storage::disk($disk)->files('MyTest-uploads'))->sole();
        $zip = new ZipArchive;
        expect($zip->open(Storage::disk($disk)->path($archive)))->toBeTrue();
        expect($zip->getFromName('local/device-intakes/sample.jpg'))->toBe('intake')
            ->and($zip->getFromName('public/invoices/test.pdf'))->toBe('invoice')
            ->and(collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))
                ->reject(fn ($path) => str_ends_with($path, '/'))->values()->all())
            ->toEqualCanonicalizing(['local/device-intakes/sample.jpg', 'public/invoices/test.pdf']);
        $zip->close();
    }
});

it('does not read backup disks on staging while still checking the six operational signals', function () {
    healthySignals();
    config(['app.url' => 'https://staging.mydeviceservice.com', 'backup.backup.destination.disks' => []]);
    $status = Artisan::call('app:health-check', ['--json' => true, '--no-alert' => true]);
    $checks = json_decode(Artisan::output(), true)['results'];
    expect($status)->toBe(0)
        ->and($checks)->toHaveCount(6)
        ->and(array_column($checks, 'check'))->not->toContain('Last database backup', 'Last files backup');
});

it('requires production backups even during the payment hold', function () {
    healthySignals();
    config(['app.url' => 'https://mydeviceservice.com', 'app.env' => 'staging', 'backup.backup.destination.disks' => []]);
    $this->artisan('app:health-check', ['--no-alert' => true])->assertFailed();
});

it('rejects an off-site archive that differs from the latest local copy', function () {
    healthySignals();
    Storage::fake('s3');
    config(['backup.backup.destination.disks' => ['local', 's3']]);
    foreach (['DeviceCare', 'DeviceCare-uploads'] as $dir) {
        $path = $dir.'/'.now()->format('Y-m-d-H-i-s').'.zip';
        Storage::disk('local')->put($path, 'fixture');
        Storage::disk('s3')->put($path, 'short');
    }
    $this->artisan('app:health-check', ['--no-alert' => true])->assertFailed();
});

it('uses one listing per prefix and checks single-part ETags without object requests', function (bool $matches) {
    healthySignals();
    config(['backup.backup.destination.disks' => ['s3', 'local']]);
    $driver = Mockery::mock(FilesystemOperator::class);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('getDriver')->twice()->andReturn($driver);
    Storage::set('s3', $disk);
    foreach (['DeviceCare', 'DeviceCare-uploads'] as $dir) {
        $path = $dir.'/'.now()->format('Y-m-d-H-i-s').'.zip';
        Storage::disk('local')->put($path, 'fixture');
        $etag = md5($matches ? 'fixture' : 'changed');
        $file = new FileAttributes($path, 7, null, time(), null, ['ETag' => '"'.$etag.'"']);
        $driver->shouldReceive('listContents')->once()->with($dir, false)
            ->andReturn(new DirectoryListing([$file]));
    }
    $this->artisan('app:health-check', ['--no-alert' => true])->assertExitCode($matches ? 0 : 1);
})->with([true, false]);
