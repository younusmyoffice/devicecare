<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, AmcContract> $contracts
 * @property array $features
 */
class AmcPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_per_device', 'min_devices', 'duration_months', 'features', 'is_active'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_active' => 'boolean'];
    }

    /** @return HasMany<AmcContract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(AmcContract::class);
    }
}
