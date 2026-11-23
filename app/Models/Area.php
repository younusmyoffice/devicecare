<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read City|null $city
 */
class Area extends Model
{
    protected $fillable = ['city_id', 'name', 'slug', 'pincode', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
