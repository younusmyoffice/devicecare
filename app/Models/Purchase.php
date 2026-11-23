<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property-read Supplier|null $supplier
 * @property Carbon $purchased_at
 */
class Purchase extends Model
{
    protected $fillable = ['supplier_id', 'reference', 'purchased_at', 'total', 'notes'];

    protected function casts(): array
    {
        return ['purchased_at' => 'date', 'total' => 'integer'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
