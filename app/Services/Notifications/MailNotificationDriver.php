<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;

class MailNotificationDriver implements NotificationDriver
{
    public function send(NotificationLog $log): void
    {
        $subject = $log->subject ?: brand('name').' update';

        Mail::send('emails.branded', [
            'subjectLine' => $subject,
            'bodyText' => $log->body,
        ], function ($message) use ($log, $subject) {
            $message->to($log->recipient)->subject($subject);
        });

        $log->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
