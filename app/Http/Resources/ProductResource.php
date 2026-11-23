<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'brand' => $this->brand?->name,
            'model' => $this->deviceModel?->fullName(),
            'condition' => $this->condition_type?->value,
            'condition_label' => $this->condition_type?->label(),
            'grade' => $this->grade?->value,
            'specs' => [
                'cpu' => $this->cpu,
                'generation' => $this->generation,
                'ram' => $this->ram,
                'storage' => $this->storage,
                'storage_type' => $this->storage_type,
                'screen_size' => $this->screen_size,
                'resolution' => $this->resolution,
                'gpu' => $this->gpu,
                'os' => $this->os,
            ],
            'battery_health' => $this->battery_health,
            'warranty_months' => $this->warranty_months,
            'price' => ['paise' => $this->price, 'formatted' => money($this->price)],
            'mrp' => ['paise' => $this->mrp, 'formatted' => money($this->mrp)],
            'in_stock' => $this->stock_qty > 0,
            'stock_qty' => $this->stock_qty,
            'photos' => $this->photos ?? [],
            'condition_report' => $this->condition_report ?? [],
            'description' => $this->description,
        ];
    }
}
