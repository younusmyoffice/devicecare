<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Sentry\Laravel\Integration;
use Throwable;

/**
 * Reports exceptions to Sentry when configured, otherwise to the log. Keeps
 * the application bootable without the Sentry SDK installed.
 */
class Monitoring
{
    public function report(Throwable $e): void
    {
        $driver = (string) config('infrastructure.monitoring.driver', 'log');

        if ($driver === 'sentry' && class_exists(Integration::class)) {
            Integration::captureUnhandledException($e);

            return;
        }

        Log::error($e->getMessage(), [
            'exception' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'reporting_driver' => $driver,
        ]);
    }

    public function enabled(): bool
    {
        return config('infrastructure.monitoring.driver') === 'sentry' && filled(config('infrastructure.monitoring.dsn'));
    }
}
