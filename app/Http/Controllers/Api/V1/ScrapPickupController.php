<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScrapPickupResource;
use App\Models\ScrapPickup;
use App\Services\ScrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ScrapPickupController extends Controller
{
    public function store(Request $request, ScrapService $scrap): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'type' => ['nullable', 'string', 'in:household,business'],
            'address' => ['required', 'array'],
            'address.line1' => ['required', 'string', 'max:190'],
            'address.line2' => ['nullable', 'string', 'max:190'],
            'address.pincode' => ['required', 'digits:6'],
            'pincode' => ['nullable', 'digits:6'],
            'slot_date' => ['nullable', 'date', 'after_or_equal:today'],
            'time_slot_id' => ['nullable', 'integer', 'exists:time_slots,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['numeric', 'min:0.1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $items = [];

        foreach ($data['items'] as $itemId => $qty) {
            $items[(int) $itemId] = (float) $qty;
        }

        $pickup = $scrap->createPickup([
            'type' => $data['type'] ?? 'household',
            'city_id' => $data['city_id'],
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'address_snapshot' => $data['address'],
            'pincode' => $data['pincode'] ?? $data['address']['pincode'],
            'slot_date' => $data['slot_date'] ?? null,
            'time_slot_id' => $data['time_slot_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], $items, $request->user());

        return (new ScrapPickupResource($pickup->load('items.scrapItem')))
            ->response()
            ->setStatusCode(201);
    }

    public function index(Request $request)
    {
        $pickups = $request->user()->scrapPickups()
            ->with('items.scrapItem')
            ->latest('id')
            ->paginate(20);

        return ScrapPickupResource::collection($pickups);
    }

    public function show(Request $request, string $code): ScrapPickupResource
    {
        $pickup = ScrapPickup::where('code', strtoupper($code))->with('items.scrapItem')->firstOrFail();

        Gate::authorize('own', $pickup);

        return new ScrapPickupResource($pickup);
    }
}
