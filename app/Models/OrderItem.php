<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Order|null $order
 * @property-read Product|null $product
 * @property int $price
 * @property int $qty
 * @property int $tax
 */
class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_unit_id', 'title', 'price', 'qty', 'tax', 'total'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'qty' => 'integer', 'tax' => 'integer', 'total' => 'integer'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
