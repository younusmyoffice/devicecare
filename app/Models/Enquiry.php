<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read City|null $city
 */
class Enquiry extends Model
{
    protected $fillable = ['type', 'name', 'company', 'gstin', 'phone', 'email', 'city_id', 'message', 'meta', 'status'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
