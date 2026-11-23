<?php

namespace App\Support;

/**
 * All money is stored as integer paise. These helpers convert and format
 * using Indian digit grouping (lakh/crore) without relying on ext-intl.
 */
class Money
{
    public static function toPaise(int|float|string $rupees): int
    {
        if (is_string($rupees)) {
            $rupees = (float) str_replace([',', '₹', ' '], '', $rupees);
        }

        return (int) round($rupees * 100);
    }

    public static function toRupees(int $paise): float
    {
        return round($paise / 100, 2);
    }

    /**
     * Format paise as "₹1,25,000" (decimals only when non-zero or requested).
     */
    public static function format(int $paise, bool $withDecimals = false): string
    {
        $negative = $paise < 0;
        $paise = abs($paise);
        $rupees = intdiv($paise, 100);
        $paisa = $paise % 100;

        $formatted = self::group($rupees);

        if ($withDecimals || $paisa > 0) {
            $formatted .= '.'.str_pad((string) $paisa, 2, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-₹' : '₹').$formatted;
    }

    public static function formatRange(int $minPaise, int $maxPaise): string
    {
        if ($minPaise === $maxPaise) {
            return self::format($minPaise);
        }

        return self::format($minPaise).' – '.self::format($maxPaise);
    }

    public static function group(int|string $number): string
    {
        $number = (string) $number;
        $negative = str_starts_with($number, '-');
        $number = ltrim($number, '-');

        if (strlen($number) <= 3) {
            return ($negative ? '-' : '').$number;
        }

        $last3 = substr($number, -3);
        $rest = substr($number, 0, -3);
        $groups = [];

        while (strlen($rest) > 2) {
            array_unshift($groups, substr($rest, -2));
            $rest = substr($rest, 0, -2);
        }

        if ($rest !== '') {
            array_unshift($groups, $rest);
        }

        return ($negative ? '-' : '').implode(',', $groups).','.$last3;
    }

    public static function rupeesInWords(int $paise): string
    {
        $rupees = intdiv(abs($paise), 100);

        return self::numberToWords($rupees).' Rupees Only';
    }

    private static function numberToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $words = [];
        $groups = [
            [10000000, 'Crore'],
            [100000, 'Lakh'],
            [1000, 'Thousand'],
            [100, 'Hundred'],
        ];

        foreach ($groups as [$value, $label]) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $number %= $value;
                $words[] = self::numberToWords($count).' '.$label;
            }
        }

        if ($number >= 20) {
            $words[] = $tens[intdiv($number, 10)];
            $number %= 10;
        }

        if ($number > 0) {
            $words[] = $units[$number];
        }

        return implode(' ', $words);
    }
}
