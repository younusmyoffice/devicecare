<?php

namespace App\Services;

use App\Models\City;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Models\ServicePrice;

class PricingService
{
    /**
     * Resolve a price range for a service, preferring model + city specific
     * overrides, then model, then city, then category default, then base price.
     *
     * @return array{min: int, max: int}
     */
    public function priceFor(Service $service, ?DeviceModel $model = null, ?int $cityId = null): array
    {
        $candidates = [
            ['device_model_id' => $model?->id, 'city_id' => $cityId],
            ['device_model_id' => $model?->id, 'city_id' => null],
            ['device_model_id' => null, 'city_id' => $cityId],
            ['device_model_id' => null, 'city_id' => null],
        ];

        foreach ($candidates as $match) {
            if ($match['device_model_id'] === null && $match['city_id'] === null) {
                continue;
            }

            $price = ServicePrice::query()
                ->where('service_id', $service->id)
                ->where('device_model_id', $match['device_model_id'])
                ->when($match['city_id'], fn ($q) => $q->where('city_id', $match['city_id']))
                ->when(! $match['city_id'], fn ($q) => $q->whereNull('city_id'))
                ->first();

            if ($price) {
                return ['min' => $price->min_price, 'max' => $price->max_price];
            }
        }

        // Category-wide default price rows (device_model_id null, city null) are
        // already covered above; fall back to the service base price.
        $base = $service->base_price;
        $min = $base > 0 ? (int) round($base * 0.8) : 0;

        return ['min' => $min, 'max' => $base > 0 ? (int) round($base * 1.6) : 0];
    }

    /**
     * @param  array<int, int>  $serviceIds
     * @return array{min: int, max: int}
     */
    public function estimateForServices(array $serviceIds, ?DeviceModel $model = null, ?int $cityId = null): array
    {
        $services = Service::whereIn('id', $serviceIds)->get();

        $min = 0;
        $max = 0;

        foreach ($services as $service) {
            $price = $this->priceFor($service, $model, $cityId);
            $min += $price['min'];
            $max += $price['max'];
        }

        return ['min' => $min, 'max' => $max];
    }

    public function currentCityId(): ?int
    {
        $slug = session('city_slug') ?? request()->cookie('city_slug');

        if (! $slug) {
            return City::where('is_active', true)->orderBy('sort_order')->value('id');
        }

        return City::where('slug', $slug)->value('id');
    }
}
