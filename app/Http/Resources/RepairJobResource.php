<?php

namespace App\Http\Resources;

use App\Models\RepairJob;
use App\Models\RepairStatusLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RepairJob */
class RepairJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'device' => $this->deviceLabel(),
            'device_model_id' => $this->device_model_id,
            'service_mode' => $this->service_mode?->value,
            'pincode' => $this->pincode,
            'slot_date' => $this->slot_date?->toDateString(),
            'services' => $this->services->map(fn ($service) => [
                'name' => $service->name,
                'price' => ['paise' => $service->price, 'formatted' => money($service->price)],
            ])->values(),
            'diagnosis' => $this->diagnosis,
            'quote' => $this->quote_amount === null ? null : ['paise' => $this->quote_amount, 'formatted' => money($this->quote_amount)],
            'total' => ['paise' => $this->total, 'formatted' => money($this->total)],
            'amount_paid' => ['paise' => $this->amount_paid, 'formatted' => money($this->amount_paid)],
            'payment_status' => $this->payment_status?->value,
            'warranty_until' => $this->warranty_until?->toDateString(),
            'can_approve_quote' => $this->quote_amount !== null && $this->approved_at === null,
            'timeline' => $this->whenLoaded('statusLogs', fn () => $this->statusLogs->map(fn (RepairStatusLog $log) => [
                'status' => $log->status,
                'note' => $log->note,
                'at' => $log->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
