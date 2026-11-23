<?php

namespace App\Enums;

enum PartnerType: string
{
    case Technician = 'technician';
    case PickupAgent = 'pickup_agent';
    case Store = 'store_partner';

    public function label(): string
    {
        return match ($this) {
            self::Technician => 'Technician',
            self::PickupAgent => 'Pickup Agent',
            self::Store => 'Store Partner',
        };
    }

    public function role(): string
    {
        return match ($this) {
            self::Technician => 'technician',
            self::PickupAgent => 'pickup_agent',
            self::Store => 'store_manager',
        };
    }
}
