<?php

namespace App\Http\Resources;

use App\Models\ScrapPickup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ScrapPickup */
class ScrapPickupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'type' => $this->type,
            'estimated_amount' => ['paise' => $this->estimated_amount, 'formatted' => money($this->estimated_amount)],
            'final_amount' => $this->final_amount === null ? null : ['paise' => $this->final_amount, 'formatted' => money($this->final_amount)],
            'weight_total' => (float) $this->weight_total,
            'payout_method' => $this->payout_method?->value,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'slot_date' => $this->slot_date?->toDateString(),
            'pincode' => $this->pincode,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'name' => $item->scrapItem?->name,
                'unit' => $item->scrapItem?->unit,
                'qty_estimated' => (float) $item->qty_estimated,
                'qty_actual' => $item->qty_actual === null ? null : (float) $item->qty_actual,
                'rate' => ['paise' => $item->rate, 'formatted' => money($item->rate)],
                'amount' => ['paise' => $item->amount, 'formatted' => money($item->amount)],
            ])->values()),
            'certificate_url' => $this->status->value === 'paid' ? route('certificates.verify', $this->code) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
