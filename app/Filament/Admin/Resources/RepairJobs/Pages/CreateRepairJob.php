<?php

namespace App\Filament\Admin\Resources\RepairJobs\Pages;

use App\Enums\ServiceMode;
use App\Filament\Admin\Resources\RepairJobs\RepairJobResource;
use App\Models\Address;
use App\Services\PickupArea;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateRepairJob extends CreateRecord
{
    protected static string $resource = RepairJobResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ($data['service_mode'] !== ServiceMode::PickupDrop->value) {
            return $data;
        }

        $area = app(PickupArea::class);
        $pin = (string) ($data['pincode'] ?? '');
        if (! $area->covered($pin)) {
            throw ValidationException::withMessages(['data.pincode' => 'This PIN is outside the pickup area. Choose a shop visit.']);
        }

        $address = Address::with('city')->find($data['address_id'] ?? null);
        if (! $address || (string) $address->pincode !== $pin || $address->city?->state !== 'Karnataka'
            || $address->user_id !== (int) ($data['user_id'] ?? 0)) {
            throw ValidationException::withMessages(['data.address_id' => 'Select this customer’s Karnataka address matching the pickup PIN.']);
        }

        $data['address_snapshot'] = $address->toSnapshot() + ['pickup_charge_paise' => $area->charge()];

        return $data;
    }
}
