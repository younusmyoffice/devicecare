<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $valid_from
 * @property Carbon $valid_to
 * @property bool $is_active
 * @property int $value
 * @property int $min_order
 * @property int $max_discount
 * @property int $usage_limit
 * @property int $used_count
 */
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $fillable = ['code', 'type', 'value', 'min_order', 'max_discount', 'usage_limit', 'used_count', 'valid_from', 'valid_to', 'is_active'];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime', 'valid_to' => 'datetime', 'is_active' => 'boolean',
            'value' => 'integer', 'min_order' => 'integer', 'max_discount' => 'integer',
            'usage_limit' => 'integer', 'used_count' => 'integer',
        ];
    }

    public function isUsable(int $subtotalPaise): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        if ($this->valid_from && now()->lt($this->valid_from)) {
            return false;
        }
        if ($this->valid_to && now()->gt($this->valid_to)) {
            return false;
        }

        return $subtotalPaise >= $this->min_order;
    }

    public function discountFor(int $subtotalPaise): int
    {
        $discount = $this->type === 'percent'
            ? (int) round($subtotalPaise * $this->value / 100)
            : $this->value;

        if ($this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $subtotalPaise));
    }
}
