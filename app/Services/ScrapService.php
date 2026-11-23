<?php

namespace App\Services;

use App\Enums\PayoutMethod;
use App\Enums\ScrapStatus;
use App\Models\BusinessQuote;
use App\Models\Payout;
use App\Models\ScrapItem;
use App\Models\ScrapPickup;
use App\Models\ScrapPickupItem;
use App\Models\ScrapRate;
use App\Models\User;
use App\Services\Payouts\PayoutService;
use App\Support\CodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScrapService
{
    public function currentRate(int $scrapItemId, ?int $cityId): int
    {
        $query = ScrapRate::query()
            ->where('scrap_item_id', $scrapItemId)
            ->where('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from');

        $rate = (clone $query)
            ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
            ->value('rate');

        // Fall back to the national rate when a city has no published rate yet.
        $rate ??= (clone $query)->whereNull('city_id')->value('rate');

        return (int) $rate;
    }

    /**
     * @return Collection<int, array{id: int, name: string, unit: string, category: string|null, rate: int}>
     */
    public function rateCard(?int $cityId): Collection
    {
        return ScrapItem::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (ScrapItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit,
                'category' => $item->category,
                'rate' => $this->currentRate($item->id, $cityId),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, float>  $items  scrap_item_id => estimated qty
     */
    public function createPickup(array $data, array $items, ?User $user = null): ScrapPickup
    {
        $cityId = $data['city_id'] ?? null;

        return DB::transaction(function () use ($data, $items, $user, $cityId) {
            app(BookingCapacityService::class)->ensureAvailable($data['time_slot_id'] ?? null, $data['slot_date'] ?? null);

            $pickup = ScrapPickup::create([
                'code' => CodeGenerator::next('SCR'),
                'user_id' => $user?->id,
                'type' => $data['type'] ?? 'household',
                'address_id' => $data['address_id'] ?? null,
                'address_snapshot' => $data['address_snapshot'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'slot_date' => $data['slot_date'] ?? null,
                'time_slot_id' => $data['time_slot_id'] ?? null,
                'status' => ScrapStatus::Requested,
                'customer_name' => $data['customer_name'] ?? $user?->name ?? 'Guest',
                'customer_phone' => $data['customer_phone'] ?? $user?->phone ?? '',
                'notes' => $data['notes'] ?? null,
            ]);

            $estimated = 0;

            foreach ($items as $itemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }

                $rate = $this->currentRate((int) $itemId, $cityId);

                $pickup->items()->create([
                    'scrap_item_id' => $itemId,
                    'qty_estimated' => $qty,
                    'rate' => $rate,
                    'amount' => (int) round($rate * $qty),
                ]);

                $estimated += (int) round($rate * $qty);
            }

            $pickup->update(['estimated_amount' => $estimated]);

            app(NotificationService::class)->send('scrap_scheduled', $pickup->user, [
                'name' => $pickup->customer_name,
                'code' => $pickup->code,
                'amount' => money($estimated),
                'track_url' => route('track.show', ['code' => $pickup->code]),
            ], $pickup->customer_phone);

            return $pickup->fresh('items');
        });
    }

    public function assignAgent(ScrapPickup $pickup, User $agent): ScrapPickup
    {
        $pickup->update(['agent_id' => $agent->id]);

        return $this->transition($pickup, ScrapStatus::AgentAssigned, null, 'Agent assigned');
    }

    public function transition(ScrapPickup $pickup, ScrapStatus $next, ?User $actor = null, ?string $note = null): ScrapPickup
    {
        if ($pickup->status === $next) {
            return $pickup;
        }

        if (! $pickup->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change pickup status from {$pickup->status->label()} to {$next->label()}.",
            ]);
        }

        $pickup->update(['status' => $next]);

        return $pickup->fresh();
    }

    /**
     * Record actual weights/pieces and compute the payout amount.
     *
     * @param  array<int, array{qty: float, rate?: int}>  $weighed  pickup_item_id => data
     */
    public function recordWeighing(ScrapPickup $pickup, array $weighed, ?User $agent = null): ScrapPickup
    {
        return DB::transaction(function () use ($pickup, $weighed, $agent) {
            $total = 0;
            $weight = 0;

            foreach ($weighed as $itemId => $data) {
                $item = ScrapPickupItem::where('scrap_pickup_id', $pickup->id)->findOrFail($itemId);
                $qty = (float) $data['qty'];
                $rate = (int) ($data['rate'] ?? $item->rate);
                $amount = (int) round($rate * $qty);

                $item->update([
                    'qty_actual' => $qty,
                    'rate' => $rate,
                    'amount' => $amount,
                ]);

                $total += $amount;

                if ($item->scrapItem?->unit === 'kg') {
                    $weight += $qty;
                }
            }

            $pickup->update([
                'final_amount' => $total,
                'weight_total' => $weight,
            ]);

            if ($pickup->status === ScrapStatus::AgentAssigned) {
                $this->transition($pickup, ScrapStatus::Collected, $agent, 'Items weighed on site');
            } elseif ($pickup->status === ScrapStatus::Requested || $pickup->status === ScrapStatus::Scheduled) {
                $pickup->update(['status' => ScrapStatus::Collected]);
            }

            return $pickup->fresh('items');
        });
    }

    /**
     * @param  array{name?: string, vpa?: string, account?: string, ifsc?: string, phone?: string, email?: string}  $beneficiary
     */
    public function pay(ScrapPickup $pickup, PayoutMethod $method, ?string $reference, ?User $agent = null, array $beneficiary = []): ScrapPickup
    {
        return DB::transaction(function () use ($pickup, $method, $reference, $agent, $beneficiary) {
            if (! in_array($pickup->status, [ScrapStatus::Collected, ScrapStatus::AgentAssigned], true)) {
                throw ValidationException::withMessages(['status' => 'Pickup must be collected before payout.']);
            }

            app(PayoutService::class)->send($pickup, $pickup->final_amount, $method, $beneficiary ?: [
                'name' => $pickup->customer_name,
                'phone' => $pickup->customer_phone,
            ], $agent, 'Scrap '.$pickup->code, $reference, false);

            $pickup->update([
                'payout_method' => $method,
                'payout_reference' => $reference,
                'paid_at' => now(),
            ]);

            if ($pickup->status !== ScrapStatus::Collected) {
                $pickup->update(['status' => ScrapStatus::Collected]);
            }

            $this->transition($pickup, ScrapStatus::Paid, $agent, 'Paid '.money($pickup->final_amount));

            $pickup->user?->addRewardPoints(25, 'Scrap pickup completed', $pickup);

            app(NotificationService::class)->send('scrap_paid', $pickup->user, [
                'name' => $pickup->customer_name,
                'code' => $pickup->code,
                'amount' => money($pickup->final_amount),
                'method' => $method->label(),
            ], $pickup->customer_phone);

            return $pickup->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBusinessQuote(array $data, ?User $user = null): BusinessQuote
    {
        $quote = BusinessQuote::create([
            'code' => CodeGenerator::next('QTE'),
            'user_id' => $user?->id,
            'type' => $data['type'] ?? 'bulk_ewaste',
            'company_name' => $data['company_name'],
            'gstin' => $data['gstin'] ?? null,
            'contact_name' => $data['contact_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'details' => $data['details'] ?? [],
            'attachment_path' => $data['attachment_path'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        app(NotificationService::class)->send('business_quote_received', $user, [
            'name' => $quote->contact_name,
            'company' => $quote->company_name,
            'code' => $quote->code,
        ], $quote->phone, $quote->email);

        return $quote;
    }
}
