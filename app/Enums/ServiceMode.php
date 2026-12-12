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
            self::WalkIn => 'Shop Visit',
        };
    }

    /** @return array<int, self> */
    public static function available(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $mode) => $mode !== self::Doorstep || feature_enabled('doorstep_repair'),
        ));
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $mode) => $mode->value, self::available());
    }

    public static function default(): self
    {
        return feature_enabled('doorstep_repair') ? self::Doorstep : self::WalkIn;
    }

    public function requiresAddress(): bool
    {
        return $this !== self::WalkIn;
    }

    public function serviceabilityKey(): string
    {
        return match ($this) {
            self::Doorstep => 'repair',
            self::PickupDrop => 'pickup_drop',
            self::WalkIn => 'walk_in',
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
