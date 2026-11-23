<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Razorpay = 'razorpay';
    case Cashfree = 'cashfree';
    case Cod = 'cod';
    case Cash = 'cash';
    case Upi = 'upi';
    case Bank = 'bank';
    case Store = 'store';

    public function label(): string
    {
        return match ($this) {
            self::Razorpay => 'Online (Razorpay)',
            self::Cashfree => 'Online (Cashfree)',
            self::Cod => 'Cash on Delivery',
            self::Cash => 'Cash',
            self::Upi => 'UPI',
            self::Bank => 'Bank Transfer',
            self::Store => 'Pay at Store',
        };
    }

    public function isOnline(): bool
    {
        return $this === self::Razorpay || $this === self::Cashfree;
    }
}
