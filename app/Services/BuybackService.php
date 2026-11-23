<?php

namespace App\Services;

use App\Enums\BuybackStatus;
use App\Enums\PayoutMethod;
use App\Models\BuybackRequest;
use App\Models\DeviceModel;
use App\Models\User;
use App\Services\Payouts\PayoutService;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuybackService
{
    public function __construct(
        protected BuybackPricingService $pricing,
        protected InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRequest(array $data, ?User $user = null): BuybackRequest
    {
        $model = DeviceModel::findOrFail($data['device_model_id']);
        $answers = $data['answers'] ?? [];
        $estimate = $this->pricing->estimate($model, $answers);

        return DB::transaction(function () use ($data, $user, $model, $answers, $estimate) {
            app(BookingCapacityService::class)->ensureAvailable($data['time_slot_id'] ?? null, $data['slot_date'] ?? null);

            $request = BuybackRequest::create([
                'code' => CodeGenerator::next('SEL'),
                'user_id' => $user?->id,
                'device_model_id' => $model->id,
                'variant' => (string) ($answers['variant'] ?? 'default'),
                'answers' => $answers,
                'estimated_price' => $estimate['estimate'],
                'status' => BuybackStatus::Requested,
                'seller_name' => $data['seller_name'] ?? $user?->name ?? 'Guest',
                'seller_phone' => $data['seller_phone'] ?? $user?->phone ?? '',
                'seller_email' => $data['seller_email'] ?? $user?->email,
                'address_id' => $data['address_id'] ?? null,
                'address_snapshot' => $data['address_snapshot'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'slot_date' => $data['slot_date'] ?? null,
                'time_slot_id' => $data['time_slot_id'] ?? null,
                'imei' => $data['imei'] ?? null,
                'id_proof_path' => $data['id_proof_path'] ?? null,
                'id_proof_type' => $data['id_proof_type'] ?? null,
            ]);

            app(NotificationService::class)->send('buyback_requested', $request->user, [
                'name' => $request->seller_name,
                'code' => $request->code,
                'device' => $model->fullName(),
                'amount' => money($request->estimated_price),
                'track_url' => route('track.show', ['code' => $request->code]),
            ], $request->seller_phone, $request->seller_email);

            return $request;
        });
    }

    public function transition(BuybackRequest $request, BuybackStatus $next, ?User $actor = null, ?string $note = null): BuybackRequest
    {
        if ($request->status === $next) {
            return $request;
        }

        if (! $request->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change buyback status from {$request->status->label()} to {$next->label()}.",
            ]);
        }

        $request->update(array_filter([
            'status' => $next,
            'accepted_at' => $next === BuybackStatus::Accepted ? now() : null,
        ], fn ($value) => $value !== null));

        return $request->fresh();
    }

    public function assignAgent(BuybackRequest $request, User $agent): BuybackRequest
    {
        $request->update(['agent_id' => $agent->id]);

        return $this->transition($request, BuybackStatus::AgentAssigned, null, 'Agent assigned');
    }

    public function submitInspection(BuybackRequest $request, int $finalPricePaise, array $checklist = [], ?string $notes = null): BuybackRequest
    {
        $request->update([
            'final_price' => $finalPricePaise,
            'inspection_checklist' => $checklist,
            'inspection_notes' => $notes,
        ]);

        $this->transition($request, BuybackStatus::Inspected, null, 'Device inspected');
        $this->transition($request, BuybackStatus::OfferFinal, null, 'Final offer sent');

        app(NotificationService::class)->send('buyback_offer', $request->user, [
            'name' => $request->seller_name,
            'code' => $request->code,
            'amount' => money($finalPricePaise),
            'track_url' => route('track.show', ['code' => $request->code]),
        ], $request->seller_phone, $request->seller_email);

        return $request->fresh();
    }

    public function acceptOffer(BuybackRequest $request): BuybackRequest
    {
        return $this->transition($request, BuybackStatus::Accepted, $request->user, 'Offer accepted by seller');
    }

    public function rejectOffer(BuybackRequest $request, ?string $reason = null): BuybackRequest
    {
        return $this->transition($request, BuybackStatus::Rejected, $request->user, $reason ?? 'Offer declined by seller');
    }

    /**
     * @param  array{name?: string, vpa?: string, account?: string, ifsc?: string, phone?: string, email?: string}  $beneficiary
     */
    public function pay(BuybackRequest $request, PayoutMethod $method, ?string $reference, ?User $agent = null, array $beneficiary = []): BuybackRequest
    {
        return DB::transaction(function () use ($request, $method, $reference, $agent, $beneficiary) {
            if ($request->status !== BuybackStatus::Accepted) {
                throw ValidationException::withMessages(['status' => 'Only accepted offers can be paid.']);
            }

            $amount = $request->agreedPrice();

            app(PayoutService::class)->send($request, $amount, $method, $beneficiary ?: [
                'name' => $request->seller_name,
                'phone' => $request->seller_phone,
                'email' => $request->seller_email,
            ], $agent, 'Buyback '.$request->code, $reference, false);

            $request->update([
                'payout_method' => $method,
                'payout_reference' => $reference,
                'paid_at' => now(),
            ]);

            $this->transition($request, BuybackStatus::Paid, $agent, 'Payout completed');

            $this->inventory->acquireFromBuyback($request);

            $request->user?->addRewardPoints(50, 'Buyback payout completed', $request);

            app(NotificationService::class)->send('buyback_paid', $request->user, [
                'name' => $request->seller_name,
                'code' => $request->code,
                'amount' => money($amount),
                'method' => $method->label(),
            ], $request->seller_phone, $request->seller_email);

            return $request->fresh();
        });
    }
}
