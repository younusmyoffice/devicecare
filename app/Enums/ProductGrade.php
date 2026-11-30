<?php

namespace App\Enums;

enum ProductGrade: string
{
    case Unassessed = 'unassessed';

    case APlus = 'a_plus';
    case A = 'a';
    case B = 'b';
    case C = 'c';

    public function label(): string
    {
        return match ($this) {
            self::Unassessed => 'Not assessed',
            self::APlus => 'A+',
            self::A => 'A',
            self::B => 'B',
            self::C => 'C',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Unassessed => 'Condition has not been inspected.',
            self::APlus => 'Like new — no visible marks, battery 90%+.',
            self::A => 'Excellent — minor signs of use, no scratches on screen.',
            self::B => 'Good — light scratches or dents, fully functional.',
            self::C => 'Fair — visible wear, fully functional, priced lower.',
        };
    }
}
