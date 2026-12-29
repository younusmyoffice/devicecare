<?php

use Dotenv\Dotenv;

// Empty env lines (MAIL_URL=, MAIL_EHLO_DOMAIN=) broke production SMTP on 13 December 2026.

function reloadConfigFile(string $name): array
{
    return require config_path($name.'.php');
}

afterEach(function () {
    foreach (['MAIL_URL', 'MAIL_EHLO_DOMAIN', 'BACKUP_NOTIFICATION_EMAIL', 'MONITOR_ALERT_EMAIL', 'BRAND_EMAIL', 'CACHE_PREFIX'] as $key) {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    }
});

function setTestEnv(string $key, string $value): void
{
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

it('treats an empty MAIL_URL as unset so the smtp mailer keeps its transport', function () {
    setTestEnv('MAIL_URL', '');

    expect(reloadConfigFile('mail')['mailers']['smtp']['url'])->toBeNull();
});

it('falls back to the APP_URL host when MAIL_EHLO_DOMAIN is empty', function () {
    setTestEnv('MAIL_EHLO_DOMAIN', '');

    expect(reloadConfigFile('mail')['mailers']['smtp']['local_domain'])
        ->toBe(parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST))
        ->not->toBe('');
});

it('keeps an app-specific cache prefix when CACHE_PREFIX is empty', function () {
    setTestEnv('CACHE_PREFIX', '');

    expect(reloadConfigFile('cache')['prefix'])
        ->not->toBe('')
        ->toContain('-cache-');
});

it('sends backup notifications to a real address, never the placeholder', function () {
    setTestEnv('BACKUP_NOTIFICATION_EMAIL', '');
    setTestEnv('MONITOR_ALERT_EMAIL', 'alerts@mydeviceservice.com');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('alerts@mydeviceservice.com');

    setTestEnv('BACKUP_NOTIFICATION_EMAIL', 'backups@mydeviceservice.com');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('backups@mydeviceservice.com');

    setTestEnv('BACKUP_NOTIFICATION_EMAIL', '');
    setTestEnv('MONITOR_ALERT_EMAIL', '');
    setTestEnv('BRAND_EMAIL', '');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('contact@mydeviceservice.com');
});

it('preserves operational defaults when optional environment lines are empty', function () {
    $keys = ['MONITOR_HEALTH_URL', 'MONITOR_LOG_PATH', 'REDIS_PREFIX', 'SANCTUM_STATEFUL_DOMAINS', 'VAPID_SUBJECT', 'AI_MODEL', 'LOG_DEPRECATIONS_CHANNEL', 'BRAND_STATE', 'BRAND_STATE_CODE'];
    $originals = [];
    foreach ($keys as $key) {
        $originals[$key] = env($key);
        setTestEnv($key, '');
    }

    try {
        expect(reloadConfigFile('monitoring')['health_url'])->toBe(rtrim(env('APP_URL'), '/').'/up')
            ->and(reloadConfigFile('monitoring')['log_path'])->toBe(storage_path('logs'))
            ->and(reloadConfigFile('database')['redis']['options']['prefix'])->toEndWith('-database-')
            ->and(reloadConfigFile('sanctum')['stateful'])->toContain('localhost')
            ->and(reloadConfigFile('ai')['model'])->not->toBeEmpty()
            ->and(reloadConfigFile('logging')['deprecations']['channel'])->toBe('null')
            ->and(reloadConfigFile('brand')['state'])->toBe('Karnataka')
            ->and(reloadConfigFile('brand')['state_code'])->toBe('29');
    } finally {
        foreach ($originals as $key => $value) {
            if ($value === null) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                setTestEnv($key, (string) $value);
            }
        }
    }
});

it('parses the production template and uses the shop address and hours when overrides are empty', function () {
    $template = Dotenv::parse(file_get_contents(base_path('.env.production.example')));
    $expected = ['BRAND_ADDRESS' => 'No. 51 & 52, 2nd Cross, New Bamboo Bazaar, Bangalore – 560051', 'BRAND_HOURS' => 'Mon–Sat, 9:00–20:00'];
    $originals = [];
    try {
        foreach (array_keys($expected) as $key) {
            $originals[$key] = env($key);
            expect($template)->toHaveKey($key);
            setTestEnv($key, (string) $template[$key]);
        }
        $brand = reloadConfigFile('brand');
        expect($brand['address'])->toBe($expected['BRAND_ADDRESS'])
            ->and($brand['hours'])->toBe($expected['BRAND_HOURS']);
        setTestEnv('BRAND_ADDRESS', 'Test location');
        setTestEnv('BRAND_HOURS', 'Test hours');
        $custom = reloadConfigFile('brand');
        expect($custom['address'])->toBe('Test location')->and($custom['hours'])->toBe('Test hours');
    } finally {
        foreach ($originals as $key => $value) {
            if ($value === null) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                setTestEnv($key, (string) $value);
            }
        }
    }
});
