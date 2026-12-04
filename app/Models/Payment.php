<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property-read Model|null $payable
 * @property array $raw
 * @property int $amount
 */
class Payment extends Model
{
    protected $fillable = ['payable_type', 'payable_id', 'gateway', 'gateway_id', 'gateway_order_id', 'refund_key', 'refund_reason', 'amount', 'method', 'status', 'raw'];

    protected function casts(): array
    {
        return ['raw' => 'array', 'amount' => 'integer', 'status' => PaymentStatus::class];
    }

    /** @return MorphTo<Model, $this> */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }
}
