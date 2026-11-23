<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_method' => $this->payment_method->value,
            'amounts' => [
                'subtotal' => ['paise' => $this->subtotal, 'formatted' => money($this->subtotal)],
                'discount' => ['paise' => $this->discount, 'formatted' => money($this->discount)],
                'tax' => ['paise' => $this->tax, 'formatted' => money($this->tax)],
                'shipping' => ['paise' => $this->shipping, 'formatted' => money($this->shipping)],
                'total' => ['paise' => $this->total, 'formatted' => money($this->total)],
            ],
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'title' => $item->title,
                'qty' => $item->qty,
                'price' => ['paise' => $item->price, 'formatted' => money($item->price)],
                'total' => ['paise' => $item->total, 'formatted' => money($item->total)],
            ])->values()),
            'shipping_address' => $this->shipping_address,
            'courier' => $this->courier,
            'tracking_no' => $this->tracking_no,
            'invoice_url' => $this->payment_status->value === 'paid' ? route('account.invoices.invoice', $this->code) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
