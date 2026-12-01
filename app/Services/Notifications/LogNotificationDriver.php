<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

class LogNotificationDriver implements NotificationDriver
{
    public function send(NotificationLog $log): void
    {
        Log::channel('single')->info('Notification dispatched', [
            'id' => $log->id,
            'channel' => $log->channel,
            'template' => $log->template_key,
        ]);

        $log->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
