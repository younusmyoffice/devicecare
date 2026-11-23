<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property-read AmcContract|null $contract
 * @property-read User|null $technician
 * @property Carbon $scheduled_for
 */
class AmcVisit extends Model
{
    protected $fillable = ['amc_contract_id', 'scheduled_for', 'completed_at', 'technician_id', 'status', 'notes'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<AmcContract, $this> */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    /** @return BelongsTo<User, $this> */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
