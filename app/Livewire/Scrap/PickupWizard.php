<?php

namespace App\Livewire\Scrap;

use App\Models\TimeSlot;
use App\Services\ScrapService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class PickupWizard extends Component
{
    /** @var array<int, string> */
    public array $quantities = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $pincode = '';

    public string $addressLine1 = '';

    public string $slotDate = '';

    public ?int $timeSlotId = null;

    public string $notes = '';

    public string $type = 'household';

    public ?string $pickupCode = null;

    public function mount(): void
    {
        $this->slotDate = now()->addDay()->toDateString();
        $this->customerName = auth()->user()->name ?? '';
        $this->customerPhone = auth()->user()->phone ?? '';
    }

    public function submit(ScrapService $scrap): void
    {
        $this->validate([
            'customerName' => ['required', 'string', 'max:120'],
            'customerPhone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'pincode' => ['required', 'digits:6'],
            'addressLine1' => ['required', 'string', 'max:191'],
            'slotDate' => ['required', 'date', 'after_or_equal:today'],
            'quantities' => ['array'],
        ], [], ['customerPhone' => 'mobile number']);

        $items = collect($this->quantities)
            ->map(fn ($qty) => (float) $qty)
            ->filter(fn ($qty) => $qty > 0)
            ->all();

        if (empty($items)) {
            $this->addError('quantities', 'Add at least one item and an approximate quantity.');

            return;
        }

        $city = current_city();

        $pickup = $scrap->createPickup([
            'type' => $this->type,
            'city_id' => $city?->id,
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'pincode' => $this->pincode,
            'slot_date' => $this->slotDate,
            'time_slot_id' => $this->timeSlotId,
            'notes' => $this->notes,
            'address_snapshot' => [
                'name' => $this->customerName,
                'phone' => $this->customerPhone,
                'line1' => $this->addressLine1,
                'city' => $city?->name,
                'pincode' => $this->pincode,
            ],
        ], $items, auth()->user());

        $this->pickupCode = $pickup->code;
    }

    public function render(ScrapService $scrap)
    {
        $rateCard = $scrap->rateCard(current_city()?->id);

        $estimate = $rateCard->sum(function ($row) {
            $qty = (float) ($this->quantities[$row['id']] ?? 0);

            return (int) round($row['rate'] * max(0, $qty));
        });

        return view('livewire.scrap.pickup-wizard', [
            'rateCard' => $rateCard->groupBy(fn ($row) => $row['category'] ?? 'Other'),
            'estimate' => $estimate,
            'slots' => TimeSlot::active()->get(),
        ]);
    }
}
