<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, Area> $areas
 * @property-read Collection<int, Pincode> $pincodes
 * @property-read Collection<int, TimeSlot> $timeSlots
 * @property bool $is_active
 */
class City extends Model
{
    protected $fillable = ['name', 'slug', 'state', 'phone', 'address', 'lat', 'lng', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'lat' => 'decimal:7', 'lng' => 'decimal:7'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<Area, $this> */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /** @return HasMany<Pincode, $this> */
    public function pincodes(): HasMany
    {
        return $this->hasMany(Pincode::class);
    }

    /** @return HasMany<TimeSlot, $this> */
    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeVisible($query)
    {
        return $query->active()->when(repair_only(), fn ($q) => $q->where('slug', 'bengaluru'));
    }
}
