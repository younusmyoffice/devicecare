<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Part|null $part
 */
class StockMovement extends Model
{
    protected $fillable = ['part_id', 'type', 'qty', 'unit_cost', 'reference_type', 'reference_id', 'note'];

    /** @return BelongsTo<Part, $this> */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
