<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Reversed = 'reversed';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Reversed => 'Reversed',
            self::Manual => 'Paid manually',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Paid, self::Manual => 'success',
            self::Failed, self::Reversed => 'danger',
            self::Processing => 'warning',
            default => 'gray',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Paid, self::Manual, self::Failed, self::Reversed], true);
    }
}
