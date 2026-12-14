<?php

namespace App\Support;

/**
 * Owner decision, 14 December 2026: every paid repair carries 30 days of cover
 * from handover. Diagnosis, data backup and data recovery carry no warranty.
 * Staff cannot choose a different period.
 */
class RepairWarranty
{
    public const DAYS = 30;

    /** A job with at least one paid service gets the repair warranty. */
    public static function daysFor(bool $hasPaidService): int
    {
        return $hasPaidService ? self::DAYS : 0;
    }

    public static function label(int $days): string
    {
        return $days > 0
            ? __(':days-day warranty', ['days' => $days])
            : __('No warranty');
    }

    /** Normalise a stored service period to the launch rule. */
    public static function normalise(mixed $days): int
    {
        return (int) $days > 0 ? self::DAYS : 0;
    }
}
