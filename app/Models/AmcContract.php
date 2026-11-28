<?php

namespace App\Models;

use App\Enums\AmcStatus;
use Database\Factories\AmcContractFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read User|null $user
 * @property-read AmcPlan|null $plan
 * @property-read Collection<int, AmcVisit> $visits
 * @property AmcStatus $status
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $devices_count
 * @property int $amount
 * @property Carbon $reminder_sent_at
 */
class AmcContract extends Model
{
    /** @use HasFactory<AmcContractFactory> */
    use HasFactory;

    protected $fillable = ['code', 'user_id', 'amc_plan_id', 'renewal_of_id', 'company_name', 'gstin', 'devices_count', 'start_date', 'end_date', 'amount', 'status', 'notes', 'reminder_sent_at'];

    protected function casts(): array
    {
        return [
            'status' => AmcStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'devices_count' => 'integer',
            'amount' => 'integer',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AmcPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AmcPlan::class, 'amc_plan_id');
    }

    /** @return HasMany<AmcVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(AmcVisit::class);
    }

    /** @return HasMany<AmcContract, $this> */
    public function renewal(): HasMany
    {
        return $this->hasMany(AmcContract::class, 'renewal_of_id');
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function daysToExpiry(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->end_date->startOfDay(), false);
    }
}
