<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read City|null $city
 * @property-read Area|null $area
 * @property bool $repair_doorstep
 * @property bool $pickup_drop
 * @property bool $scrap_pickup
 * @property bool $buyback
 * @property bool $delivery
 * @property bool $is_active
 */
class Pincode extends Model
{
    protected $fillable = ['city_id', 'area_id', 'pincode', 'repair_doorstep', 'pickup_drop', 'scrap_pickup', 'buyback', 'delivery', 'is_active'];

    protected function casts(): array
    {
        return [
            'repair_doorstep' => 'boolean', 'pickup_drop' => 'boolean', 'scrap_pickup' => 'boolean',
            'buyback' => 'boolean', 'delivery' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
