<?php

namespace App\Enums;

enum RepairStatus: string
{
    case Booked = 'booked';
    case TechnicianAssigned = 'technician_assigned';
    case PickedUp = 'picked_up';
    case Diagnosed = 'diagnosed';
    case QuoteSent = 'quote_sent';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case InProgress = 'in_progress';
    case QualityCheck = 'quality_check';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case OnHold = 'on_hold';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::TechnicianAssigned => 'Technician Assigned',
            self::PickedUp => 'Picked Up / On the Way',
            self::Diagnosed => 'Diagnosed',
            self::QuoteSent => 'Quote Sent',
            self::Approved => 'Quote Approved',
            self::Rejected => 'Quote Rejected',
            self::InProgress => 'Repair In Progress',
            self::QualityCheck => 'Quality Check',
            self::Ready => 'Ready',
            self::Delivered => 'Delivered',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::OnHold => 'On Hold',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Booked => 'gray',
            self::TechnicianAssigned, self::PickedUp => 'info',
            self::Diagnosed, self::QuoteSent => 'warning',
            self::Approved => 'success',
            self::Rejected, self::Cancelled => 'danger',
            self::InProgress, self::QualityCheck => 'warning',
            self::Ready => 'success',
            self::Delivered, self::Completed => 'success',
            self::OnHold => 'gray',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Booked => [self::TechnicianAssigned, self::PickedUp, self::Diagnosed, self::Cancelled],
            self::TechnicianAssigned => [self::PickedUp, self::Diagnosed, self::OnHold, self::Cancelled],
            self::PickedUp => [self::Diagnosed, self::OnHold, self::Cancelled],
            self::Diagnosed => [self::QuoteSent, self::InProgress, self::Ready, self::Cancelled],
            self::QuoteSent => [self::Approved, self::Rejected, self::Cancelled],
            self::Approved => [self::InProgress, self::OnHold],
            self::Rejected => [self::Ready, self::Completed, self::Cancelled],
            self::InProgress => [self::QualityCheck, self::OnHold, self::Ready],
            self::OnHold => [self::InProgress, self::Diagnosed, self::Cancelled],
            self::QualityCheck => [self::Ready],
            self::Ready => [self::Delivered, self::Completed],
            self::Delivered => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function isActive(): bool
    {
        return ! $this->isFinal();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
