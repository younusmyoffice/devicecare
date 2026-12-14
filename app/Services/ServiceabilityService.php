<?php

namespace App\Services;

use App\Models\City;
use App\Models\Pincode;

class ServiceabilityService
{
    public const SERVICES = [
        'repair' => 'repair_doorstep',
        'pickup_drop' => 'pickup_drop',
        'scrap' => 'scrap_pickup',
        'buyback' => 'buyback',
        'delivery' => 'delivery',
    ];

    public function recordFor(string $pincode, ?int $cityId = null): ?Pincode
    {
        return Pincode::query()
            ->where('pincode', $pincode)
            ->where('is_active', true)
            ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
            ->orderBy('city_id')
            ->first();
    }

    public function check(string $pincode, string $service = 'repair'): bool
    {
        if ($service === 'pickup_drop') {
            return app(PickupArea::class)->covered($pincode);
        }

        $record = $this->recordFor($pincode);

        if (! $record) {
            return false;
        }

        $column = self::SERVICES[$service] ?? 'repair_doorstep';

        return (bool) $record->{$column};
    }

    public function cityFor(string $pincode): ?City
    {
        return $this->recordFor($pincode)?->city;
    }

    /**
     * @return array<int, string>
     */
    public function availableServices(string $pincode): array
    {
        $features = [
            'repair' => 'repairs',
            'pickup_drop' => 'repairs',
            'scrap' => 'scrap',
            'buyback' => 'buyback',
            'delivery' => 'shop',
        ];

        return collect(self::SERVICES)
            ->filter(fn (string $column, string $service) => feature_enabled($features[$service]) && ($service !== 'repair' || feature_enabled('doorstep_repair')) && $this->check($pincode, $service))
            ->keys()
            ->all();
    }

    public function deliveryEstimate(string $pincode): string
    {
        return $this->check($pincode, 'delivery') ? '2–4 business days' : 'Currently unavailable';
    }
}
