<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case PendingCustomer = 'pending_customer';
    case PendingInternal = 'pending_internal';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Open => [self::PendingCustomer, self::PendingInternal, self::Resolved, self::Closed],
            self::PendingCustomer => [self::Open, self::PendingInternal, self::Resolved, self::Closed],
            self::PendingInternal => [self::Open, self::PendingCustomer, self::Resolved, self::Closed],
            self::Resolved => [self::Open, self::Closed],
            self::Closed => [],
        }, true);
    }
}
