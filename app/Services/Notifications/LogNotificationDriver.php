<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

class LogNotificationDriver implements NotificationDriver
{
    public function send(NotificationLog $log): void
    {
        Log::channel('single')->info('Notification ('.$log->channel.') to '.$log->recipient, [
            'subject' => $log->subject,
            'body' => $log->body,
            'template' => $log->template_key,
        ]);

        $log->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
