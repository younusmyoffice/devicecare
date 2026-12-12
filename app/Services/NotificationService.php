<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Queue notifications for every active template matching the key.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(string $key, ?User $user = null, array $data = [], ?string $phone = null, ?string $email = null): void
    {
        $templates = NotificationTemplate::where('key', $key)->where('is_active', true)->get();

        $pushSent = false;

        foreach ($templates as $template) {
            if (! $pushSent && $user) {
                app(WebPushService::class)->sendToUser($user->id, [
                    'title' => $template->render($data)['subject'] ?: brand('name'),
                    'body' => Str::limit($template->render($data)['body'], 160),
                    'url' => $data['track_url'] ?? route('account.dashboard'),
                ]);
                $pushSent = true;
            }

            $recipient = match ($template->channel) {
                NotificationChannel::Email->value => $email ?? $user?->email,
                default => $phone ?? $user?->phone,
            };

            if (! $recipient) {
                continue;
            }

            $rendered = $template->render($data);

            $log = NotificationLog::create([
                'user_id' => $user?->id,
                'channel' => $template->channel,
                'template_key' => $key,
                'recipient' => $recipient,
                'subject' => $rendered['subject'],
                'body' => $rendered['body'],
                'status' => 'queued',
            ]);

            SendNotificationJob::dispatch($log->id);
        }
    }

    public function sendOtp(string $phone, string $code): void
    {
        if (config('services.otp.driver') === 'email') {
            $email = User::where('phone', $phone)->value('email');

            if ($email) {
                $this->sendOtpEmail($email, $code);

                return;
            }
        }

        $templates = NotificationTemplate::where('key', 'otp')->where('is_active', true)->get();

        foreach ($templates as $template) {
            $rendered = $template->render(['code' => $code, 'minutes' => 10]);

            $log = NotificationLog::create([
                'channel' => $template->channel,
                'template_key' => 'otp',
                'recipient' => $phone,
                'subject' => $rendered['subject'],
                'body' => $rendered['body'],
                'status' => 'queued',
            ]);

            SendNotificationJob::dispatch($log->id);
        }
    }

    public function sendOtpEmail(string $email, string $code): void
    {
        $subject = brand('name').' sign-in code';
        $body = "Your {$subject} is {$code}. It expires in 10 minutes. If you did not request it, ignore this email.";

        $log = NotificationLog::create([
            'channel' => NotificationChannel::Email->value,
            'template_key' => 'otp',
            'recipient' => $email,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);

        SendNotificationJob::dispatch($log->id);
    }
}
