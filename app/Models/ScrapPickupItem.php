<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read ScrapPickup|null $pickup
 * @property-read ScrapItem|null $scrapItem
 * @property int $rate
 */
class ScrapPickupItem extends Model
{
    protected $fillable = ['scrap_pickup_id', 'scrap_item_id', 'qty_estimated', 'qty_actual', 'rate', 'amount'];

    protected function casts(): array
    {
        return ['qty_estimated' => 'decimal:2', 'qty_actual' => 'decimal:2', 'rate' => 'integer', 'amount' => 'integer'];
    }

    /** @return BelongsTo<ScrapPickup, $this> */
    public function pickup(): BelongsTo
    {
        return $this->belongsTo(ScrapPickup::class, 'scrap_pickup_id');
    }

    /** @return BelongsTo<ScrapItem, $this> */
    public function scrapItem(): BelongsTo
    {
        return $this->belongsTo(ScrapItem::class);
    }
}
