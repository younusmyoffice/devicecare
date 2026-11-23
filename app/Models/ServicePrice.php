<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Service|null $service
 * @property-read DeviceModel|null $deviceModel
 * @property-read City|null $city
 * @property int $min_price
 */
class ServicePrice extends Model
{
    protected $fillable = ['service_id', 'device_model_id', 'city_id', 'min_price', 'max_price'];

    protected function casts(): array
    {
        return ['min_price' => 'integer', 'max_price' => 'integer'];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id');
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
