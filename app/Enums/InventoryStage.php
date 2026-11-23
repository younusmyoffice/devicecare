<?php

namespace App\Enums;

enum InventoryStage: string
{
    case Acquired = 'acquired';
    case Testing = 'testing';
    case Refurbishing = 'refurbishing';
    case Qc = 'qc';
    case Listed = 'listed';
    case Sold = 'sold';
    case Parts = 'parts';
    case Scrap = 'scrap';

    public function label(): string
    {
        return match ($this) {
            self::Acquired => 'Acquired',
            self::Testing => 'Testing',
            self::Refurbishing => 'Refurbishing',
            self::Qc => 'Quality Check',
            self::Listed => 'Listed for Sale',
            self::Sold => 'Sold',
            self::Parts => 'Parts Harvest',
            self::Scrap => 'Scrap',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Acquired, self::Testing => 'info',
            self::Refurbishing, self::Qc => 'warning',
            self::Listed => 'success',
            self::Sold => 'success',
            self::Parts, self::Scrap => 'gray',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Acquired => [self::Testing, self::Scrap, self::Parts],
            self::Testing => [self::Refurbishing, self::Parts, self::Scrap],
            self::Refurbishing => [self::Qc, self::Parts, self::Scrap],
            self::Qc => [self::Listed, self::Refurbishing, self::Parts, self::Scrap],
            self::Listed => [self::Sold, self::Qc, self::Parts, self::Scrap],
            self::Sold => [],
            self::Parts, self::Scrap => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isSellable(): bool
    {
        return $this === self::Listed;
    }
}
