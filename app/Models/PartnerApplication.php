<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read City|null $city
 * @property-read User|null $user
 */
class PartnerApplication extends Model
{
    protected $fillable = ['submission_key', 'name', 'phone', 'email', 'type', 'city_id', 'experience', 'message', 'status', 'user_id', 'admin_notes'];

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
