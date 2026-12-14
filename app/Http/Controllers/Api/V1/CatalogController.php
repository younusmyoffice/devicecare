<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Services\PricingService;
use App\Services\ScrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => DeviceCategory::repairable()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (DeviceCategory $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon,
                    'models_count' => $category->models()->where('is_active', true)->count(),
                ]),
        ]);
    }

    public function brands(Request $request): JsonResponse
    {
        $request->validate(['category_id' => ['nullable', 'integer', 'exists:device_categories,id']]);

        $brands = Brand::active()->when(! feature_enabled('mobile_repair'), fn ($b) => $b->whereHas('models.category', fn ($q) => $q->repairable()))
            ->when($request->integer('category_id'), fn ($q, $id) => $q->whereHas('models', fn ($m) => $m->where('category_id', $id)))
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $brands->map(fn (Brand $brand) => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'logo' => $brand->logo_path,
            ]),
        ]);
    }

    public function models(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:device_categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $models = DeviceModel::active()->whereHas('category', fn ($q) => $q->repairable())
            ->with(['brand:id,name', 'category:id,name'])
            ->when($request->integer('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->integer('brand_id'), fn ($q, $id) => $q->where('brand_id', $id))
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $models->map(fn (DeviceModel $model) => [
                'id' => $model->id,
                'name' => $model->name,
                'full_name' => $model->fullName(),
                'slug' => $model->slug,
                'year' => $model->year,
                'specs' => $model->specs ?? [],
                'brand_id' => $model->brand_id,
                'category_id' => $model->category_id,
            ]),
        ]);
    }

    public function repairPrices(Request $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'device_model_id' => ['required', 'integer', 'exists:device_models,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        ]);

        $model = DeviceModel::active()->whereHas('category', fn ($q) => $q->repairable())->with('category', 'brand')->findOrFail($data['device_model_id']);

        $services = Service::availableForRepair()
            ->where(fn ($q) => $q->where('category_id', $model->category_id)->orWhereNull('category_id'))
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'device' => $model->fullName(),
            'services' => $services->map(function (Service $service) use ($pricing, $model, $data) {
                $price = $pricing->priceFor($service, $model, $data['city_id'] ?? null);

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'description' => $service->description,
                    'warranty_days' => $service->warranty_days,
                    'price' => [
                        'min' => $price['min'],
                        'max' => $price['max'],
                        'formatted' => money($price['min']).($price['max'] > $price['min'] ? ' – '.money($price['max']) : ''),
                    ],
                ];
            }),
        ]);
    }

    public function cities(): JsonResponse
    {
        return response()->json([
            'data' => City::visible()->orderBy('sort_order')->get()->map(fn (City $city) => [
                'id' => $city->id,
                'name' => $city->name,
                'slug' => $city->slug,
                'state' => $city->state,
            ]),
        ]);
    }

    public function scrapRates(Request $request, ScrapService $scrap): JsonResponse
    {
        $request->validate(['city_id' => ['nullable', 'integer', 'exists:cities,id']]);

        $cityId = $request->integer('city_id') ?: City::where('is_active', true)->orderBy('sort_order')->value('id');

        return response()->json([
            'city_id' => $cityId,
            'data' => $scrap->rateCard($cityId)->map(fn (array $row) => [
                'id' => $row['id'],
                'name' => $row['name'],
                'category' => $row['category'],
                'unit' => $row['unit'],
                'rate' => ['paise' => $row['rate'], 'formatted' => money($row['rate'])],
            ]),
        ]);
    }
}
