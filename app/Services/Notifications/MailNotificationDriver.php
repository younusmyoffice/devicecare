<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;

class MailNotificationDriver implements NotificationDriver
{
    public function send(NotificationLog $log): void
    {
        Mail::raw($log->body, function ($message) use ($log) {
            $message->to($log->recipient)
                ->subject($log->subject ?: config('brand.name').' update');
        });

        $log->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
