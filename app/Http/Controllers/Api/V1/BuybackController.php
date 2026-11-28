<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BuybackRequestResource;
use App\Models\BuybackRequest;
use App\Models\DeviceModel;
use App\Services\BuybackPricingService;
use App\Services\BuybackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BuybackController extends Controller
{
    public function models(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:device_categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
        ]);

        $models = DeviceModel::active()
            ->whereHas('buybackPrices', fn ($q) => $q->where('is_active', true))
            ->with(['brand:id,name', 'buybackPrices' => fn ($q) => $q->where('is_active', true)])
            ->when($request->integer('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->integer('brand_id'), fn ($q, $id) => $q->where('brand_id', $id))
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $models->map(fn (DeviceModel $model) => [
                'id' => $model->id,
                'name' => $model->fullName(),
                'slug' => $model->slug,
                'base_prices' => $model->buybackPrices->map(fn ($price) => [
                    'variant' => $price->variant,
                    'max' => ['paise' => $price->base_price, 'formatted' => money($price->base_price)],
                    'floor' => ['paise' => $price->floor_price, 'formatted' => money($price->floor_price)],
                ])->values(),
            ]),
        ]);
    }

    public function quote(Request $request, BuybackPricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'device_model_id' => ['required', 'integer', 'exists:device_models,id'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['integer'],
        ]);

        $model = DeviceModel::with('brand')->findOrFail($data['device_model_id']);
        $estimate = $pricing->estimate($model, $data['answers'] ?? []);

        return response()->json([
            'device' => $model->fullName(),
            'base' => ['paise' => $estimate['base'], 'formatted' => money($estimate['base'])],
            'deductions' => $estimate['deductions'],
            'floor' => ['paise' => $estimate['floor'], 'formatted' => money($estimate['floor'])],
            'estimate' => ['paise' => $estimate['estimate'], 'formatted' => money($estimate['estimate'])],
        ]);
    }

    public function store(Request $request, BuybackService $buyback): JsonResponse
    {
        $data = $request->validate([
            'device_model_id' => ['required', 'integer', 'exists:device_models,id'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['integer'],
            'seller_name' => ['required', 'string', 'max:120'],
            'seller_phone' => ['required', 'string', 'max:20'],
            'seller_email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'array'],
            'address.line1' => ['required_with:address', 'string', 'max:190'],
            'address.pincode' => ['required_with:address', 'digits:6'],
            'pincode' => ['nullable', 'digits:6'],
            'slot_date' => ['nullable', 'date', 'after_or_equal:today'],
            'time_slot_id' => ['nullable', 'integer', 'exists:time_slots,id'],
            'imei' => ['nullable', 'string', 'max:40'],
        ]);

        $buybackRequest = $buyback->createRequest([
            'device_model_id' => $data['device_model_id'],
            'answers' => $data['answers'] ?? [],
            'seller_name' => $data['seller_name'],
            'seller_phone' => $data['seller_phone'],
            'seller_email' => $data['seller_email'] ?? null,
            'address_snapshot' => $data['address'] ?? null,
            'pincode' => $data['pincode'] ?? ($data['address']['pincode'] ?? null),
            'slot_date' => $data['slot_date'] ?? null,
            'time_slot_id' => $data['time_slot_id'] ?? null,
            'imei' => $data['imei'] ?? null,
        ], $request->user());

        return (new BuybackRequestResource($buybackRequest->load('deviceModel')))
            ->response()
            ->setStatusCode(201);
    }

    public function index(Request $request)
    {
        $requests = $request->user()->buybackRequests()
            ->with('deviceModel.brand')
            ->latest('id')
            ->paginate(20);

        return BuybackRequestResource::collection($requests);
    }

    public function show(Request $request, string $code): BuybackRequestResource
    {
        $buybackRequest = BuybackRequest::where('code', strtoupper($code))->with('deviceModel.brand')->firstOrFail();

        Gate::authorize('own', $buybackRequest);

        return new BuybackRequestResource($buybackRequest);
    }

    public function accept(Request $request, string $code, BuybackService $buyback): BuybackRequestResource
    {
        $buybackRequest = BuybackRequest::where('code', strtoupper($code))->firstOrFail();

        Gate::authorize('own', $buybackRequest);

        return new BuybackRequestResource($buyback->acceptOffer($buybackRequest)->load('deviceModel'));
    }
}
