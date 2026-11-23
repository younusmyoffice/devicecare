<?php

namespace App\Models;

use App\Enums\InventoryStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read InventoryUnit|null $unit
 */
class InventoryStageLog extends Model
{
    protected $fillable = ['inventory_unit_id', 'stage', 'note', 'changed_by'];

    protected function casts(): array
    {
        return ['stage' => InventoryStage::class];
    }

    /** @return BelongsTo<InventoryUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(InventoryUnit::class, 'inventory_unit_id');
    }
}
