<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccountController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('city'));
    }

    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:190'],
            'gstin' => ['sometimes', 'nullable', 'string', 'max:20'],
            'city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id'],
        ]);

        $request->user()->update($data);

        return new UserResource($request->user()->fresh('city'));
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'repairs' => [
                'total' => $user->repairJobs()->count(),
                'active' => $user->repairJobs()->whereNotIn('status', ['completed', 'cancelled', 'delivered'])->count(),
            ],
            'orders' => [
                'total' => $user->orders()->count(),
                'active' => $user->orders()->whereNotIn('status', ['delivered', 'cancelled', 'refunded'])->count(),
            ],
            'buybacks' => [
                'total' => $user->buybackRequests()->count(),
                'pending' => $user->buybackRequests()->whereNotIn('status', ['completed', 'cancelled', 'rejected'])->count(),
            ],
            'scrap_pickups' => [
                'total' => $user->scrapPickups()->count(),
                'pending' => $user->scrapPickups()->whereNotIn('status', ['paid', 'cancelled'])->count(),
            ],
            'reward_points' => $user->reward_points,
            'referral_code' => $user->referral_code,
            'referral_link' => $user->referral_code ? url('/?ref='.$user->referral_code) : null,
        ]);
    }

    public function rewards(Request $request): JsonResponse
    {
        $transactions = $request->user()->rewardTransactions()->latest('id')->paginate(25);

        return response()->json([
            'balance' => $request->user()->reward_points,
            'data' => $transactions->through(fn ($transaction) => [
                'points' => $transaction->points,
                'type' => $transaction->type,
                'reason' => $transaction->reason,
                'at' => $transaction->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function addresses(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->addresses()->with('city')->get()->map(fn (Address $address) => [
                'id' => $address->id,
                'label' => $address->label,
                'name' => $address->name,
                'phone' => $address->phone,
                'line1' => $address->line1,
                'line2' => $address->line2,
                'landmark' => $address->landmark,
                'city' => $address->city?->name,
                'pincode' => $address->pincode,
                'is_default' => $address->is_default,
            ]),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'line1' => ['required', 'string', 'max:190'],
            'line2' => ['nullable', 'string', 'max:190'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'pincode' => ['required', 'digits:6'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['is_default'])) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address = $request->user()->addresses()->create($data);

        return response()->json([
            'data' => ['id' => $address->id, 'label' => $address->label, 'pincode' => $address->pincode],
        ], 201);
    }

    public function destroyAddress(Request $request, Address $address): JsonResponse
    {
        Gate::authorize('own', $address);

        $address->delete();

        return response()->json(['message' => 'Address removed.']);
    }
}
