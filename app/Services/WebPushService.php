<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Web push is optional. Without VAPID keys (or in local/testing) messages are
 * logged instead of sent so the rest of the app keeps working.
 */
class WebPushService
{
    public function enabled(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    public function publicKey(): ?string
    {
        return config('services.webpush.public_key');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(PushSubscription $subscription, array $payload): bool
    {
        if (! $this->enabled()) {
            Log::info('Web push (log driver)', ['user' => $subscription->user_id, 'payload' => $payload]);

            return true;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('services.webpush.subject', config('app.url')),
                'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key'),
            ],
        ]);

        $webPush->queueNotification(
            Subscription::create($subscription->toWebPushSubscription()),
            json_encode($payload)
        );

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                return true;
            }

            if ($report->isSubscriptionExpired()) {
                $subscription->delete();
            }

            Log::warning('Web push failed', ['endpoint' => $subscription->endpoint, 'reason' => $report->getReason()]);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function sendToUser(int $userId, array $payload): int
    {
        $sent = 0;

        PushSubscription::where('user_id', $userId)->each(function (PushSubscription $subscription) use ($payload, &$sent) {
            if ($this->send($subscription, $payload)) {
                $sent++;
            }
        });

        return $sent;
    }
}
