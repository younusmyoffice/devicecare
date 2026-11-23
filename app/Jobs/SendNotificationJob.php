<?php

namespace App\Jobs;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use App\Services\Notifications\HttpNotificationDriver;
use App\Services\Notifications\LogNotificationDriver;
use App\Services\Notifications\MailNotificationDriver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $logId)
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $log = NotificationLog::find($this->logId);

        if (! $log || $log->status === 'sent') {
            return;
        }

        $this->driverFor($log->channel)->send($log);
    }

    protected function driverFor(string $channel): NotificationDriver
    {
        if ($channel === 'email') {
            return app(MailNotificationDriver::class);
        }

        $driver = $channel === 'whatsapp'
            ? config('services.whatsapp.driver', 'log')
            : config('services.sms.driver', 'log');

        return $driver === 'log'
            ? app(LogNotificationDriver::class)
            : app(HttpNotificationDriver::class);
    }
}
