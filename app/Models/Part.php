<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Supplier|null $supplier
 * @property array $compatible_models
 * @property bool $is_active
 */
class Part extends Model
{
    protected $fillable = ['name', 'sku', 'category', 'compatible_models', 'stock', 'min_stock', 'cost', 'price', 'supplier_id', 'is_active'];

    protected function casts(): array
    {
        return ['compatible_models' => 'array', 'is_active' => 'boolean', 'stock' => 'integer'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }
}
