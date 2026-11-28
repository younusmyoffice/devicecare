<?php

namespace App\Enums;

enum ScrapStatus: string
{
    case Requested = 'requested';
    case Scheduled = 'scheduled';
    case AgentAssigned = 'agent_assigned';
    case Collected = 'collected';
    case Paid = 'paid';
    case Delivered = 'delivered';
    case Processed = 'processed';
    case CertificateIssued = 'certificate_issued';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested, self::Scheduled, self::AgentAssigned => 'info',
            self::Collected => 'warning',
            self::Paid, self::Delivered, self::Processed, self::CertificateIssued => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::Scheduled, self::AgentAssigned, self::Cancelled],
            self::Scheduled => [self::AgentAssigned, self::Cancelled],
            self::AgentAssigned => [self::Collected, self::Cancelled],
            self::Collected => [self::Paid],
            self::Paid => [self::Delivered],
            self::Delivered => [self::Processed],
            self::Processed => [self::CertificateIssued],
            self::CertificateIssued, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
