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
        $templates = NotificationTemplate::where('key', $key)->get();
        $emailCopy = match ($key) {
            'technician_assigned' => ['Technician assigned — {{code}}', 'A technician has been assigned to your repair. {{track_url}}'],
            'repair_picked_up' => ['Device picked up — {{code}}', 'We collected your device. {{track_url}}'],
            'repair_diagnosed' => ['Diagnosis complete — {{code}}', 'We finished the diagnosis. Please wait for the written quote. {{track_url}}'],
            'repair_approved' => ['Quote approved — {{code}}', 'We recorded your approval. {{track_url}}'],
            'repair_rejected' => ['Quote declined — {{code}}', 'We recorded your decision. We will arrange handover. {{track_url}}'],
            'repair_in_progress' => ['Repair in progress — {{code}}', 'Work has started on your device. {{track_url}}'],
            'repair_quality_check' => ['Quality check — {{code}}', 'Your device is being tested. {{track_url}}'],
            'repair_on_hold' => ['Repair on hold — {{code}}', 'Your repair is on hold. Please contact us for details. {{track_url}}'],
            'repair_delivered' => ['Device delivered — {{code}}', 'We recorded handover of your device. {{track_url}}'],
            'repair_completed' => ['Repair complete — {{code}}', 'Your repair record is complete. {{track_url}}'],
            'repair_cancelled' => ['Booking cancelled — {{code}}', 'We cancelled your repair booking. {{track_url}}'],
            'warranty_update' => ['Warranty claim update — {{code}}', 'Your warranty claim status is {{status}}. {{track_url}}'],
            'repair_booked' => ['Booking confirmed — {{code}}', 'Repair {{code}} is booked. Track it here: {{track_url}}'],
            'quote_sent' => ['Your repair quote — {{code}}', 'Review the written quote for {{code}} ({{amount}}): {{approve_url}}'],
            'repair_out_for_drop' => ['Out for drop — {{code}}', 'Your device is on its way. Share your delivery code only when you receive it. {{track_url}}'],
            'repair_ready' => ['Ready for handover — {{code}}', 'Your repair {{code}} is ready. We will send your handover code separately. {{track_url}}'],
            'repair_delivery_otp' => ['Handover code — {{repair_code}}', 'Your handover code for {{repair_code}} is {{code}}. Valid for {{minutes}} minutes. Share it only when you receive your device.'],
            'repair_unclaimed' => ['Your repaired device is waiting — {{code}}', 'Your device for repair {{code}} is ready and waiting at our shop. Please collect it during shop hours. If you need a pickup and drop, reply to this email.'],
            'repair_abandonment_notice' => ['Notice about your uncollected device — {{code}}', 'Our records show your device for repair {{code}} is still with us. Please contact us within 30 days to arrange collection. If you do not, we may dispose of or recycle the device under our Service Delivery Policy.'],
            default => null,
        };
        // Send a single launch-safe email even if both mail aliases were imported.
        if ($emailCopy) {
            $templates = $templates->whereNotIn('channel', ['email', 'mail']);
            $templates->push(new NotificationTemplate(['key' => $key, 'channel' => 'email', 'is_active' => true,
                'subject' => __($emailCopy[0]), 'body' => __($emailCopy[1])]));
        }
        $templates = $templates->where('is_active', true);

        $pushSent = false;

        foreach ($templates as $template) {
            if ($template->channel === 'mail') {
                $template->channel = 'email';
            }
            if (in_array($template->channel, ['sms', 'whatsapp'], true) && config('services.'.$template->channel.'.driver') === 'disabled') {
                continue;
            }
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

            // A quote with an uncertain outcome always carries the warning, whatever the template says.
            if (! empty($data['outcome_warning']) && in_array($template->channel, ['mail', 'email'], true)) {
                $rendered['body'] .= "\n\n".$data['outcome_warning'];
            }

            $log = NotificationLog::create([
                'user_id' => $user?->id,
                'channel' => $template->channel,
                'template_key' => $key,
                'recipient' => $recipient,
                'subject' => $rendered['subject'],
                'body' => $rendered['body'],
                'status' => 'queued',
            ]);

            SendNotificationJob::dispatch($log->id)->afterCommit();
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

            SendNotificationJob::dispatch($log->id)->afterCommit();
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

        SendNotificationJob::dispatch($log->id)->afterCommit();
    }
}
