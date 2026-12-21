<?php

namespace App\Services;

final class BackupPolicy
{
    public static function enabled(): bool
    {
        // Both Hostinger sites use APP_ENV=staging during the payment hold.
        $host = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));

        return $host === 'mydeviceservice.com'
            || (app()->runningUnitTests() && $host !== 'staging.mydeviceservice.com');
    }
}
