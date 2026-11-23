<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;

/**
 * Real WhatsApp Cloud API and MSG91 SMS sender. Selected only when the
 * WHATSAPP/SMS driver env is not "log" and credentials exist.
 */
class HttpNotificationDriver implements NotificationDriver
{
    public function send(NotificationLog $log): void
    {
        $channel = $log->channel;

        $response = match ($channel) {
            'whatsapp' => $this->sendWhatsApp($log),
            'sms' => $this->sendSms($log),
            default => null,
        };

        if ($response === null) {
            $log->update(['status' => 'failed', 'error' => 'Unsupported channel']);

            return;
        }

        if ($response->successful()) {
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } else {
            $log->update(['status' => 'failed', 'error' => substr($response->body(), 0, 500)]);
        }
    }

    protected function sendWhatsApp(NotificationLog $log)
    {
        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_number_id');

        if (! $token || ! $phoneId) {
            $log->update(['status' => 'failed', 'error' => 'WhatsApp credentials not configured']);

            return null;
        }

        return Http::withToken($token)->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => '91'.preg_replace('/\D+/', '', $log->recipient),
            'type' => 'text',
            'text' => ['body' => $log->body],
        ]);
    }

    protected function sendSms(NotificationLog $log)
    {
        $authKey = config('services.msg91.auth_key');

        if (! $authKey) {
            $log->update(['status' => 'failed', 'error' => 'MSG91 credentials not configured']);

            return null;
        }

        return Http::withHeaders(['authkey' => $authKey])->post('https://control.msg91.com/api/v5/flow/', [
            'template_id' => config('services.msg91.otp_template_id'),
            'recipients' => [[
                'mobiles' => '91'.preg_replace('/\D+/', '', $log->recipient),
                'message' => $log->body,
            ]],
        ]);
    }
}
