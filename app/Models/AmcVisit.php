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
    protected $fillable = [
        'amc_contract_id', 'scheduled_for', 'completed_at', 'technician_id', 'status', 'type',
        'check_in_at', 'check_out_at', 'checklist', 'photos', 'customer_otp', 'otp_verified_at',
        'signed_by', 'report_path', 'recommendations', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'completed_at' => 'datetime',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'checklist' => 'array',
            'photos' => 'array',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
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
