<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read City|null $city
 * @property bool $is_active
 */
class TimeSlot extends Model
{
    protected $fillable = ['city_id', 'service_type', 'day_of_week', 'start_time', 'end_time', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'capacity' => 'integer'];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function label(): string
    {
        return $this->start_time.' – '.$this->end_time;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('start_time');
    }
}
