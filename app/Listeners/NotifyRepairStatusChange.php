<?php

namespace App\Listeners;

use App\Enums\RepairStatus;
use App\Events\RepairStatusChanged;
use App\Services\NotificationService;
use App\Services\ShopAlerts;

class NotifyRepairStatusChange
{
    public function __construct(protected NotificationService $notifications) {}

    public function handle(RepairStatusChanged $event): void
    {
        $alert = match ($event->to) {
            RepairStatus::Booked => 'New repair booking',
            RepairStatus::Approved => 'Quote approved',
            RepairStatus::Rejected => 'Quote declined',
            default => null,
        };
        if ($alert) {
            app(ShopAlerts::class)->send($alert, $event->job->code);
        }
        $key = match ($event->to) {
            RepairStatus::Booked => 'repair_booked',
            RepairStatus::TechnicianAssigned => 'technician_assigned',
            RepairStatus::PickedUp => 'repair_picked_up',
            RepairStatus::Diagnosed => 'repair_diagnosed',
            RepairStatus::Approved => 'repair_approved',
            RepairStatus::Rejected => 'repair_rejected',
            RepairStatus::InProgress => 'repair_in_progress',
            RepairStatus::QualityCheck => 'repair_quality_check',
            RepairStatus::OnHold => 'repair_on_hold',
            RepairStatus::QuoteSent => 'quote_sent',
            RepairStatus::Ready => 'repair_ready',
            RepairStatus::Delivered => 'repair_delivered',
            RepairStatus::Completed => 'repair_completed',
            RepairStatus::Cancelled => 'repair_cancelled',
        };

        $job = $event->job;
        $trackUrl = route('track.show', ['code' => $job->code]);

        $this->notifications->send($key, $job->user, [
            'name' => $job->user?->name ?? 'Customer',
            'code' => $job->code,
            'status' => $event->to->label(),
            'device' => $job->deviceLabel(),
            'track_url' => $trackUrl,
            'approve_url' => $job->approval_token ? route('repair.quote.show', ['job' => $job->code, 'token' => $job->approval_token]) : $trackUrl,
            'amount' => money((int) ($job->quote_amount ?? $job->total)),
            'technician' => $job->technician?->name ?? 'Our technician',
            'outcome_warning' => $event->to === RepairStatus::QuoteSent && $job->isOutcomeUncertain()
                ? __('Uncertain outcome').': '.$job->uncertain_reason.' '.__('The fault may return. This charge is not refundable. The 30-day warranty still covers the replaced part and workmanship.').' '.__('Refund Policy').': '.route('pages.show', 'refund-policy')
                : '',
        ]);
    }
}
