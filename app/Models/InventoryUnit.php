<?php

namespace App\Models;

use App\Enums\InventoryStage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property-read Model|null $source
 * @property-read DeviceModel|null $deviceModel
 * @property-read Brand|null $brand
 * @property-read Supplier|null $supplier
 * @property-read ProductUnit|null $productUnit
 * @property-read Collection<int, InventoryStageLog> $stageLogs
 * @property InventoryStage $stage
 * @property int $purchase_cost
 * @property int $refurb_cost
 * @property int $sold_price
 * @property Carbon $acquired_at
 * @property Carbon $listed_at
 * @property Carbon $sold_at
 */
class InventoryUnit extends Model
{
    protected $fillable = [
        'code', 'source_type', 'source_id', 'device_model_id', 'brand_id', 'supplier_id', 'name', 'serial_no', 'imei',
        'grade', 'purchase_cost', 'refurb_cost', 'stage', 'product_unit_id', 'sold_price', 'notes',
        'acquired_at', 'listed_at', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => InventoryStage::class,
            'purchase_cost' => 'integer',
            'refurb_cost' => 'integer',
            'sold_price' => 'integer',
            'acquired_at' => 'datetime',
            'listed_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<ProductUnit, $this> */
    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /** @return HasMany<InventoryStageLog, $this> */
    public function stageLogs(): HasMany
    {
        return $this->hasMany(InventoryStageLog::class)->latest();
    }

    public function totalCost(): int
    {
        return $this->purchase_cost + $this->refurb_cost;
    }

    public function profit(): ?int
    {
        return $this->sold_price === null ? null : $this->sold_price - $this->totalCost();
    }

    public function canTransitionTo(InventoryStage $next): bool
    {
        return $this->stage->canTransitionTo($next);
    }
}
