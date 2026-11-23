<?php

namespace App\Enums;

enum ServiceMode: string
{
    case Doorstep = 'doorstep';
    case PickupDrop = 'pickup_drop';
    case WalkIn = 'walk_in';

    public function label(): string
    {
        return match ($this) {
            self::Doorstep => 'Doorstep Repair',
            self::PickupDrop => 'Pickup & Drop',
            self::WalkIn => 'Walk-in at Store',
        };
    }

    public function fee(): int
    {
        return match ($this) {
            self::Doorstep => 0,
            self::PickupDrop => 0,
            self::WalkIn => 0,
        };
    }
}
