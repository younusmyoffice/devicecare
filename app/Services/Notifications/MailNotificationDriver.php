<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationDriver;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;

class MailNotificationDriver implements NotificationDriver
{
    /**
     * The policy that matches each customer email, shown in the footer.
     *
     * @var array<string, array{slug: string, label: string}>
     */
    public const POLICY_LINKS = [
        'otp_login' => ['slug' => 'privacy-policy', 'label' => 'Privacy Policy'],
        'repair_booked' => ['slug' => 'cancellation-policy', 'label' => 'Cancellation Policy'],
        'quote_sent' => ['slug' => 'refund-policy', 'label' => 'Refund Policy'],
        'repair_ready' => ['slug' => 'warranty', 'label' => 'Warranty Policy'],
        'repair_completed' => ['slug' => 'warranty', 'label' => 'Warranty Policy'],
        'order_placed' => ['slug' => 'refund-policy', 'label' => 'Refund Policy'],
        'warranty_claim' => ['slug' => 'warranty', 'label' => 'Warranty Policy'],
        'invoice_issued' => ['slug' => 'refund-policy', 'label' => 'Refund Policy'],
    ];

    /** @return array{slug: string, label: string}|null */
    public function policyFor(?string $templateKey): ?array
    {
        return self::POLICY_LINKS[(string) $templateKey] ?? null;
    }

    public function send(NotificationLog $log): void
    {
        $subject = $log->subject ?: brand('name').' update';
        $policy = $this->policyFor($log->template_key);

        Mail::send('emails.branded', [
            'subjectLine' => $subject,
            'bodyText' => $log->body,
            'policySlug' => $policy['slug'] ?? null,
            'policyLabel' => $policy['label'] ?? null,
        ], function ($message) use ($log, $subject) {
            $message->to($log->recipient)->subject($subject);
        });

        $log->update(['status' => 'sent', 'sent_at' => now()]);
    }
}
