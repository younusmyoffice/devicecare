<?php

namespace App\Services;

use App\Models\BuybackRequest;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\TimeSlot;
use Illuminate\Validation\ValidationException;

class BookingCapacityService
{
    /**
     * Slot capacity is shared by every doorstep service so agents are never
     * overbooked. Cancelled records release their place.
     */
    public function ensureAvailable(?int $timeSlotId, ?string $date): void
    {
        if (! $timeSlotId || ! $date) {
            return;
        }

        $slot = TimeSlot::find($timeSlotId);

        if (! $slot) {
            return;
        }

        $booked = RepairJob::where('time_slot_id', $slot->id)->whereDate('slot_date', $date)->whereNotIn('status', ['cancelled'])
            ->count()
            + ScrapPickup::where('time_slot_id', $slot->id)->whereDate('slot_date', $date)->whereNotIn('status', ['cancelled'])
                ->count()
            + BuybackRequest::where('time_slot_id', $slot->id)->whereDate('slot_date', $date)->whereNotIn('status', ['cancelled', 'rejected'])
                ->count();

        if ($booked >= $slot->capacity) {
            throw ValidationException::withMessages([
                'time_slot_id' => 'That time slot is fully booked. Please choose another slot or date.',
            ]);
        }
    }
}
