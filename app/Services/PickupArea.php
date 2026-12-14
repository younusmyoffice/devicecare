<?php

namespace App\Services;

use App\Models\Setting;

class PickupArea
{
    public const PINCODES_KEY = 'service_area.pickup_pincodes';

    public const CHARGE_KEY = 'service_area.pickup_charge';

    public const BEYOND_CITY_KEY = 'service_area.pickup_beyond_city';

    /**
     * Pickup and drop beyond Bengaluru city limits is off until the lawyer
     * approves the service-delivery wording (BLOCKERS.md).
     */
    public function beyondCityEnabled(): bool
    {
        return filter_var(setting(self::BEYOND_CITY_KEY, false), FILTER_VALIDATE_BOOLEAN);
    }

    /** Charge in paise. The admin form stores whole rupees. */
    public function charge(): int
    {
        $rupees = (int) round((float) setting(self::CHARGE_KEY, 0));

        return max(0, $rupees * 100);
    }

    /**
     * @return array<int, array{pincode: string, place: string, beyond_city: bool}>
     */
    public function defaults(): array
    {
        $rows = [];
        foreach (config('pickup') as $group => $entries) {
            foreach ($entries as $code => $name) {
                $rows[] = ['pincode' => (string) $code, 'place' => $name, 'beyond_city' => $group === 'nearby'];
            }
        }

        return $rows;
    }

    public function allowlist(): array
    {
        $rows = Setting::get(self::PINCODES_KEY, $this->defaults());

        if (is_string($rows)) {
            $rows = json_decode($rows, true) ?: [];
        }

        if (! is_array($rows)) {
            return [];
        }

        $list = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $pincode = (string) ($row['pincode'] ?? '');
            if (! preg_match('/^[1-9][0-9]{5}$/D', $pincode) || ! (config("pickup.city.$pincode") || config("pickup.nearby.$pincode"))) {
                continue;
            }

            $list[$pincode] = [
                'pincode' => $pincode,
                'place' => (string) ($row['place'] ?? ''),
                'beyond_city' => config("pickup.nearby.$pincode") !== null || filter_var($row['beyond_city'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        ksort($list);

        return array_values($list);
    }

    /**
     * @return array{pincode: string, place: string, beyond_city: bool}|null
     */
    public function entryFor(string $pincode): ?array
    {
        foreach ($this->allowlist() as $entry) {
            if ($entry['pincode'] === $pincode) {
                return $entry;
            }
        }

        return null;
    }

    public function covered(string $pincode): bool
    {
        $entry = $this->entryFor($pincode);

        return $entry !== null && (! $entry['beyond_city'] || $this->beyondCityEnabled());
    }
}
