<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property-read ScrapItem|null $scrapItem
 * @property-read City|null $city
 * @property Carbon $effective_from
 */
class ScrapRate extends Model
{
    protected $fillable = ['scrap_item_id', 'city_id', 'rate', 'effective_from'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'rate' => 'integer'];
    }

    /** @return BelongsTo<ScrapItem, $this> */
    public function scrapItem(): BelongsTo
    {
        return $this->belongsTo(ScrapItem::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
