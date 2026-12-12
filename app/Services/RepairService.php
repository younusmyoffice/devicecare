<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RepairStatus;
use App\Enums\ServiceMode;
use App\Events\RepairStatusChanged;
use App\Models\Address;
use App\Models\City;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RepairService
{
    public function __construct(protected PricingService $pricing) {}

    public static function inspectionFee(): int
    {
        return (int) Setting::get('brand.inspection_fee', config('brand.inspection_fee'));
    }

    /**
     * Create a repair booking with priced services and an address snapshot.
     *
     * @param  array<string, mixed>  $data
     */
    public function book(array $data, ?User $user = null): RepairJob
    {
        return DB::transaction(function () use ($data, $user) {
            app(BookingCapacityService::class)->ensureAvailable($data['time_slot_id'] ?? null, $data['slot_date'] ?? null);

            $addressId = $data['address_id'] ?? null;
            $addressSnapshot = $data['address_snapshot'] ?? null;

            if (! $addressId && $user && ! empty($data['address'])) {
                $address = Address::create(array_merge($data['address'], ['user_id' => $user->id]));
                $addressId = $address->id;
                $addressSnapshot = $address->toSnapshot();
            }

            $cityId = $data['city_id'] ?? City::where('slug', session('city_slug'))->value('id')
                ?? City::where('is_active', true)->orderBy('sort_order')->value('id');

            $services = Service::whereIn('id', $data['service_ids'] ?? [])->get();
            $warrantyDays = max(30, (int) $services->max('warranty_days'));

            $job = RepairJob::create([
                'code' => CodeGenerator::next('RPR'),
                'user_id' => $user?->id,
                'device_category_id' => $data['device_category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'device_model_id' => $data['device_model_id'] ?? null,
                'device_details' => $data['device_details'] ?? [],
                'service_mode' => $data['service_mode'] ?? ServiceMode::default()->value,
                'address_id' => $addressId,
                'address_snapshot' => $addressSnapshot,
                'pincode' => $data['pincode'] ?? ($addressSnapshot['pincode'] ?? null),
                'slot_date' => $data['slot_date'] ?? null,
                'time_slot_id' => $data['time_slot_id'] ?? null,
                'status' => RepairStatus::Booked,
                'inspection_fee' => self::inspectionFee(),
                'warranty_days' => $warrantyDays,
                'approval_token' => Str::random(48),
                'notes' => $data['notes'] ?? null,
                'photos' => $data['photos'] ?? null,
            ]);

            foreach ($services as $service) {
                $price = $this->pricing->priceFor($service, $job->deviceModel, $cityId);
                $job->services()->create([
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'price' => $price['min'],
                ]);
            }

            $job->recalculateTotals();

            event(new RepairStatusChanged($job, RepairStatus::Booked, RepairStatus::Booked, $user, 'Booking created'));

            return $job->fresh(['services', 'statusLogs']);
        });
    }

    public function assignTechnician(RepairJob $job, User $technician): RepairJob
    {
        return DB::transaction(function () use ($job, $technician) {
            $job->update([
                'technician_id' => $technician->id,
                'assigned_at' => now(),
            ]);

            return $this->transition($job, RepairStatus::TechnicianAssigned, null, 'Assigned to '.$technician->name);
        });
    }

    public function sendQuote(RepairJob $job, int $quoteAmountPaise, array $serviceIds = [], ?string $diagnosis = null): RepairJob
    {
        return DB::transaction(function () use ($job, $quoteAmountPaise, $serviceIds, $diagnosis) {
            if ($diagnosis !== null) {
                $job->update(['diagnosis' => $diagnosis]);
            }

            if ($serviceIds !== []) {
                $job->services()->delete();

                foreach (Service::whereIn('id', $serviceIds)->get() as $service) {
                    $price = $this->pricing->priceFor($service, $job->deviceModel);
                    $job->services()->create([
                        'service_id' => $service->id,
                        'name' => $service->name,
                        'price' => $price['min'],
                    ]);
                }
            }

            $job->update([
                'quote_amount' => $quoteAmountPaise,
                'quote_sent_at' => now(),
            ]);

            $job->recalculateTotals();

            return $this->transition($job, RepairStatus::QuoteSent, null, 'Quote of '.money($quoteAmountPaise).' sent for approval');
        });
    }

    public function approveQuote(RepairJob $job): RepairJob
    {
        return $this->transition($job, RepairStatus::Approved, $job->user, 'Quote approved by customer');
    }

    public function rejectQuote(RepairJob $job, ?string $reason = null): RepairJob
    {
        return $this->transition($job, RepairStatus::Rejected, $job->user, $reason ?? 'Quote rejected by customer');
    }

    /**
     * Issue the hand-over code the customer reads out when the device is
     * delivered. Stored for 30 minutes and sent over SMS/WhatsApp.
     */
    public function issueDeliveryOtp(RepairJob $job): string
    {
        $code = (string) random_int(100000, 999999);

        $job->update([
            'delivery_otp' => $code,
            'delivery_otp_expires_at' => now()->addMinutes(30),
        ]);

        $phone = $job->user?->phone ?? data_get($job->address_snapshot, 'phone');

        app(NotificationService::class)->send('repair_delivery_otp', $job->user, [
            'name' => $job->user?->name ?? data_get($job->address_snapshot, 'name', 'there'),
            'code' => $code,
            'repair_code' => $job->code,
            'minutes' => 30,
        ], $phone);

        return $code;
    }

    public function verifyDeliveryOtp(RepairJob $job, string $code): bool
    {
        return $job->delivery_otp !== null
            && hash_equals($job->delivery_otp, trim($code))
            && $job->delivery_otp_expires_at !== null
            && $job->delivery_otp_expires_at->isFuture();
    }

    /** Marks the job delivered once the customer's hand-over code matches. */
    public function deliver(RepairJob $job, string $code, ?User $actor = null): RepairJob
    {
        if (! $this->verifyDeliveryOtp($job, $code)) {
            throw ValidationException::withMessages([
                'otp' => 'That delivery code is incorrect or has expired. Send a new code and try again.',
            ]);
        }

        return $this->transition($job, RepairStatus::Delivered, $actor, 'Delivered with customer sign-off code');
    }

    public function recordPayment(RepairJob $job, PaymentMethod $method, int $amountPaise, ?User $actor = null): RepairJob
    {
        return DB::transaction(function () use ($job, $method, $amountPaise, $actor) {
            $paid = $job->amount_paid + $amountPaise;
            $total = $job->invoiceTotal();

            if ($job->quoteWasDeclined() && $paid > $total) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the booked inspection fee.']);
            }

            $job->update([
                'payment_method' => $method,
                'amount_paid' => $paid,
                'payment_status' => $paid >= $total ? PaymentStatus::Paid : PaymentStatus::Pending,
            ]);

            if ($paid >= $total && $job->status === RepairStatus::Delivered) {
                $this->transition($job, RepairStatus::Completed, $actor, 'Payment collected');
            }

            return $job->fresh();
        });
    }

    public function transition(RepairJob $job, RepairStatus $next, ?User $actor = null, ?string $note = null): RepairJob
    {
        if ($job->status === $next) {
            return $job;
        }

        if (! $job->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change status from {$job->status->label()} to {$next->label()}.",
            ]);
        }

        $from = $job->status;

        DB::transaction(function () use ($job, $next, $note) {
            $attributes = ['status' => $next];

            $attributes += match ($next) {
                RepairStatus::Approved => ['approved_at' => now()],
                RepairStatus::Rejected => ['rejected_at' => now(), 'total' => $job->inspection_fee],
                RepairStatus::Delivered => ['completed_at' => now(), 'warranty_until' => now()->addDays($job->warranty_days)->toDateString()],
                RepairStatus::Completed => ['completed_at' => now(), 'warranty_until' => now()->addDays($job->warranty_days)->toDateString()],
                RepairStatus::Cancelled => ['cancelled_reason' => $note],
                default => [],
            };

            $job->update($attributes);
        });

        event(new RepairStatusChanged($job->fresh(), $from, $next, $actor, $note));

        if ($next === RepairStatus::Ready && $job->delivery_otp === null) {
            $this->issueDeliveryOtp($job->fresh());
        }

        return $job->fresh();
    }
}
