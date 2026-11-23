<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read DeviceModel|null $deviceModel
 * @property int $base_price
 * @property int $floor_price
 */
class BuybackBasePrice extends Model
{
    protected $fillable = ['device_model_id', 'variant', 'base_price', 'floor_price', 'is_active'];

    protected function casts(): array
    {
        return ['base_price' => 'integer', 'floor_price' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }
}
