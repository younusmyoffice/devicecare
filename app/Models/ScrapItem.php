<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, ScrapRate> $rates
 */
class ScrapItem extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'unit', 'icon', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<ScrapRate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(ScrapRate::class);
    }

    public function currentRate(?int $cityId): ?ScrapRate
    {
        return $this->rates()
            ->where('city_id', $cityId)
            ->where('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }
}
