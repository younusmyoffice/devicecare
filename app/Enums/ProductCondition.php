<?php

namespace App\Enums;

enum ProductCondition: string
{
    case Refurbished = 'refurbished';
    case SecondHand = 'second_hand';
    case OpenBox = 'open_box';

    public function label(): string
    {
        return match ($this) {
            self::Refurbished => 'Refurbished',
            self::SecondHand => 'Second-hand',
            self::OpenBox => 'Open Box',
        };
    }
}
