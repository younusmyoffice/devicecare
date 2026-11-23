<?php

namespace App\Http\Resources;

use App\Models\BuybackRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BuybackRequest */
class BuybackRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'device_model_id' => $this->device_model_id,
            'device' => $this->deviceModel?->fullName(),
            'estimated_price' => ['paise' => $this->estimated_price, 'formatted' => money($this->estimated_price)],
            'final_price' => $this->final_price === null ? null : ['paise' => $this->final_price, 'formatted' => money($this->final_price)],
            'payout_method' => $this->payout_method?->value,
            'slot_date' => $this->slot_date?->toDateString(),
            'pincode' => $this->pincode,
            'can_accept_offer' => $this->final_price !== null && $this->accepted_at === null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
