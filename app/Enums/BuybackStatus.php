<?php

namespace App\Enums;

enum BuybackStatus: string
{
    case Requested = 'requested';
    case AgentAssigned = 'agent_assigned';
    case Inspected = 'inspected';
    case OfferFinal = 'offer_final';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Paid = 'paid';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested, self::AgentAssigned => 'info',
            self::Inspected, self::OfferFinal => 'warning',
            self::Accepted, self::Paid, self::Received => 'success',
            self::Rejected, self::Cancelled => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::AgentAssigned, self::Cancelled],
            self::AgentAssigned => [self::Inspected, self::Cancelled],
            self::Inspected => [self::OfferFinal, self::Cancelled],
            self::OfferFinal => [self::Accepted, self::Rejected],
            self::Accepted => [self::Paid],
            self::Paid => [self::Received],
            self::Rejected, self::Received, self::Cancelled => [],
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
