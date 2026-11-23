<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property-read Model|null $payable
 * @property-read User|null $paidBy
 * @property int $amount
 * @property PayoutMethod $method
 */
class Payout extends Model
{
    protected $fillable = ['payable_type', 'payable_id', 'amount', 'method', 'reference', 'paid_by', 'paid_at', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'method' => PayoutMethod::class, 'paid_at' => 'datetime'];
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
