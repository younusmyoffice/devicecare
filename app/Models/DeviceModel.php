<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read DeviceCategory|null $category
 * @property-read Brand|null $brand
 * @property-read Collection<int, ServicePrice> $servicePrices
 * @property-read Collection<int, BuybackBasePrice> $buybackPrices
 * @property array $specs
 * @property bool $is_active
 */
class DeviceModel extends Model
{
    protected $fillable = ['category_id', 'brand_id', 'name', 'slug', 'image_path', 'year', 'specs', 'is_active'];

    protected function casts(): array
    {
        return ['specs' => 'array', 'is_active' => 'boolean', 'year' => 'integer'];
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

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasMany<ServicePrice, $this> */
    public function servicePrices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    /** @return HasMany<BuybackBasePrice, $this> */
    public function buybackPrices(): HasMany
    {
        return $this->hasMany(BuybackBasePrice::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isCatchAll(): bool
    {
        return preg_match('/^other(?:-|$)/i', $this->slug) === 1;
    }

    public function fullName(): string
    {
        return trim(($this->brand?->name ?? '').' '.$this->name);
    }
}
