<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Cart|null $cart
 * @property-read Product|null $product
 * @property int $qty
 */
class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'qty', 'price'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'price' => 'integer'];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lineTotal(): int
    {
        return $this->price * $this->qty;
    }
}
