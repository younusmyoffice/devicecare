<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ServiceMode;
use App\Http\Controllers\Controller;
use App\Http\Resources\RepairJobResource;
use App\Models\RepairJob;
use App\Services\OtpService;
use App\Services\RepairService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RepairBookingController extends Controller
{
    public function store(Request $request, RepairService $repairs): JsonResponse
    {
        $request->merge(['service_mode' => match ($request->input('service_mode')) {
            'pickup' => ServiceMode::PickupDrop->value,
            'walkin' => ServiceMode::WalkIn->value,
            default => $request->input('service_mode'),
        }]);

        $requiresAddress = fn () => in_array($request->input('service_mode'), [ServiceMode::Doorstep->value, ServiceMode::PickupDrop->value], true);

        $data = $request->validate([
            'device_category_id' => ['required', 'integer', 'exists:device_categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'device_model_id' => ['nullable', 'integer', 'exists:device_models,id'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],
            'service_mode' => ['required', 'string', Rule::in(ServiceMode::values())],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'address' => [Rule::requiredIf($requiresAddress), 'array'],
            'address.line1' => [Rule::requiredIf($requiresAddress), 'nullable', 'string', 'max:190'],
            'address.line2' => ['nullable', 'string', 'max:190'],
            'address.landmark' => ['nullable', 'string', 'max:190'],
            'address.city_id' => [Rule::requiredIf($requiresAddress), 'nullable', 'integer', 'exists:cities,id'],
            'address.pincode' => [Rule::requiredIf($requiresAddress), 'nullable', 'digits:6'],
            'pincode' => ['nullable', 'digits:6'],
            'slot_date' => ['nullable', 'date', 'after_or_equal:today'],
            'time_slot_id' => ['nullable', 'integer', 'exists:time_slots,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'device_details' => ['nullable', 'array'],
        ]);

        $mode = ServiceMode::from($data['service_mode']);
        $phone = app(OtpService::class)->normalise($data['customer_phone']);
        $address = null;
        $snapshot = ['name' => $data['customer_name'], 'phone' => $phone, 'mode' => $mode->value];

        if ($mode->requiresAddress()) {
            $address = array_merge($data['address'], [
                'name' => $data['customer_name'],
                'phone' => $phone,
                'label' => $mode === ServiceMode::PickupDrop ? 'Pickup address' : 'Service address',
            ]);
            $snapshot = $address;
        }

        $job = $repairs->book([
            'device_category_id' => $data['device_category_id'],
            'brand_id' => $data['brand_id'],
            'device_model_id' => $data['device_model_id'] ?? null,
            'service_ids' => $data['service_ids'],
            'service_mode' => $mode->value,
            'address' => $address,
            'address_snapshot' => $snapshot,
            'pincode' => $mode->requiresAddress() ? ($data['pincode'] ?? $address['pincode']) : null,
            'slot_date' => $data['slot_date'] ?? null,
            'time_slot_id' => $data['time_slot_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'device_details' => $data['device_details'] ?? [],
        ], $request->user());

        return (new RepairJobResource($job->load('services', 'statusLogs')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $code): RepairJobResource
    {
        $job = RepairJob::where('code', strtoupper($code))
            ->with(['services', 'statusLogs', 'deviceModel', 'brand'])
            ->firstOrFail();

        $user = $request->user('sanctum');
        if ($job->user_id) {
            abort_unless($user && $user->is_active && $job->user_id === $user->id, 403);
        } else {
            $phone = $request->query('phone');
            abort_unless(is_string($phone) && app(OtpService::class)->isValidIndianMobile($phone) && hash_equals((string) ($job->address_snapshot['phone'] ?? ''), app(OtpService::class)->normalise((string) $phone)), 403);
        }

        return new RepairJobResource($job);
    }

    public function index(Request $request)
    {
        $jobs = $request->user()->repairJobs()
            ->with(['services', 'statusLogs'])
            ->latest('id')
            ->paginate(20);

        return RepairJobResource::collection($jobs);
    }
}
