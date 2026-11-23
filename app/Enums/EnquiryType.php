<?php

namespace App\Enums;

enum EnquiryType: string
{
    case BulkEwaste = 'bulk_ewaste';
    case BulkLaptops = 'bulk_laptops';
    case Rental = 'rental';
    case Amc = 'amc';

    public function label(): string
    {
        return match ($this) {
            self::BulkEwaste => 'Bulk E-waste',
            self::BulkLaptops => 'Bulk Laptop Purchase',
            self::Rental => 'Laptop Rental',
            self::Amc => 'AMC Contract',
        };
    }
}
