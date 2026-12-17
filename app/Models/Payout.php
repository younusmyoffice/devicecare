<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property-read Model|null $payable
 * @property-read User|null $paidBy
 * @property int $amount
 * @property PayoutStatus $status
 * @property PayoutMethod $method
 */
class Payout extends Model
{
    protected $fillable = [
        'payable_type', 'payable_id', 'amount', 'method', 'gateway', 'gateway_payout_id', 'status',
        'idempotency_key', 'beneficiary_name', 'beneficiary_vpa', 'beneficiary_account',
        'beneficiary_ifsc', 'failure_reason', 'attempts', 'reference', 'paid_by', 'paid_at', 'notes', 'raw',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'method' => PayoutMethod::class,
            'status' => PayoutStatus::class,
            'paid_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
