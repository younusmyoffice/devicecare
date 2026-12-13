<?php

// Empty env lines (MAIL_URL=, MAIL_EHLO_DOMAIN=) broke production SMTP on 13 December 2026.

function reloadConfigFile(string $name): array
{
    return require config_path($name.'.php');
}

afterEach(function () {
    foreach (['MAIL_URL', 'MAIL_EHLO_DOMAIN', 'BACKUP_NOTIFICATION_EMAIL', 'MONITOR_ALERT_EMAIL', 'BRAND_EMAIL'] as $key) {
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

it('sends backup notifications to a real address, never the placeholder', function () {
    setTestEnv('BACKUP_NOTIFICATION_EMAIL', '');
    setTestEnv('MONITOR_ALERT_EMAIL', 'alerts@mydeviceservice.com');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('alerts@mydeviceservice.com');

    setTestEnv('BACKUP_NOTIFICATION_EMAIL', 'backups@mydeviceservice.com');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('backups@mydeviceservice.com');

    setTestEnv('BACKUP_NOTIFICATION_EMAIL', '');
    setTestEnv('MONITOR_ALERT_EMAIL', '');
    setTestEnv('BRAND_EMAIL', '');
    expect(reloadConfigFile('backup')['notifications']['mail']['to'])->toBe('support@mydeviceservice.com');
});
