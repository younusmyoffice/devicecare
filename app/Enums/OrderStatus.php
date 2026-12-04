<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case ReturnRequested = 'return_requested';
    case ReturnApproved = 'return_approved';
    case ReturnReceived = 'return_received';
    case Returned = 'returned';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::Placed, self::Confirmed => 'info',
            self::Packed, self::Shipped => 'warning',
            self::Delivered => 'success',
            self::ReturnRequested, self::ReturnApproved, self::ReturnReceived, self::Returned => 'warning',
            self::Refunded, self::Cancelled => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Placed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packed, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::ReturnRequested],
            self::ReturnRequested => [self::ReturnApproved, self::Delivered],
            self::ReturnApproved => [self::ReturnReceived],
            self::ReturnReceived => [self::Returned],
            self::Returned => [self::Refunded],
            self::Refunded, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
