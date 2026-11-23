<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, CartItem> $items
 */
class Cart extends Model
{
    protected $fillable = ['user_id', 'session_id', 'coupon_code'];

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function subtotal(): int
    {
        return (int) $this->items->sum(fn (CartItem $item) => $item->price * $item->qty);
    }

    public function count(): int
    {
        return (int) $this->items->sum('qty');
    }
}
