<?php

namespace App\Enums;

enum PayoutMethod: string
{
    case Upi = 'upi';
    case Cash = 'cash';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Upi => 'UPI',
            self::Cash => 'Cash',
            self::Bank => 'Bank Transfer',
        };
    }
}
