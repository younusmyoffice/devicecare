<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\Faq;
use App\Services\ScrapService;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function city(City $city, ScrapService $scrap): View
    {
        abort_unless(City::visible()->whereKey($city->id)->exists(), 404);

        return view('pages.locations.city', [
            'city' => $city,
            'areas' => $city->areas()->where('is_active', true)->orderBy('name')->get(),
            'categories' => DeviceCategory::repairable()->get(),
            'pincodeCount' => $city->pincodes()->where('is_active', true)->count(),
            'rates' => $scrap->rateCard($city->id)->filter(fn ($row) => $row['rate'] > 0)->take(6),
            'faqs' => Faq::visible()->where('page', 'locations')->orderBy('sort_order')->take(5)->get(),
        ]);
    }

    public function area(City $city, Area $area): View
    {
        abort_unless(City::visible()->whereKey($city->id)->exists(), 404);
        abort_unless($area->city_id === $city->id, 404);

        return view('pages.locations.area', [
            'city' => $city,
            'area' => $area,
            'categories' => DeviceCategory::repairable()->get(),
            'pincodes' => $city->pincodes()->where('is_active', true)->take(12)->pluck('pincode'),
        ]);
    }
}
