<?php

namespace App\Models;

use App\Services\RepairShowcase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read DeviceCategory|null $category
 * @property-read Collection<int, ServicePrice> $prices
 * @property bool $is_active
 * @property int $warranty_days
 */
class Service extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'warranty_days', 'turnaround', 'base_price', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'warranty_days' => 'integer', 'base_price' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<DeviceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'category_id');
    }

    /** @return HasMany<ServicePrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeAvailableForRepair($query)
    {
        return $query->active()->where(fn ($q) => $q->whereNull('category_id')->orWhereHas('category', fn ($cat) => $cat->repairable()));
    }

    public function scopeForRepairCategory($query, int $categoryId)
    {
        // A dedicated desktop menu replaces generic repairs such as laptop batteries.
        $dedicated = DeviceCategory::whereKey($categoryId)->where('slug', 'desktop')
            ->whereHas('services', fn ($services) => $services->active())->exists();

        return $query->where(function ($services) use ($categoryId, $dedicated) {
            $services->where('category_id', $categoryId);
            if (! $dedicated) {
                $services->orWhereNull('category_id');
            }
        });
    }

    public function imageUrl(): string
    {
        return RepairShowcase::imageFor((string) $this->name);
    }
}
