<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\ScrapStatus;
use Database\Factories\ScrapPickupFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read User|null $user
 * @property-read User|null $agent
 * @property-read Address|null $address
 * @property-read TimeSlot|null $timeSlot
 * @property-read Collection<int, ScrapPickupItem> $items
 * @property-read Collection<int, Payout> $payouts
 * @property-read Collection<int, Certificate> $certificates
 * @property ScrapStatus $status
 * @property array $address_snapshot
 * @property array $photos
 * @property Carbon $slot_date
 * @property int $estimated_amount
 * @property int $final_amount
 * @property Carbon $paid_at
 * @property PayoutMethod $payout_method
 */
class ScrapPickup extends Model
{
    /** @use HasFactory<ScrapPickupFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'type', 'address_id', 'address_snapshot', 'pincode', 'slot_date',
        'time_slot_id', 'agent_id', 'status', 'estimated_amount', 'final_amount', 'weight_total',
        'payout_method', 'payout_reference', 'paid_at', 'customer_name', 'customer_phone', 'notes', 'photos',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScrapStatus::class,
            'address_snapshot' => 'array',
            'photos' => 'array',
            'slot_date' => 'date',
            'estimated_amount' => 'integer',
            'final_amount' => 'integer',
            'weight_total' => 'decimal:2',
            'paid_at' => 'datetime',
            'payout_method' => PayoutMethod::class,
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

    /** @return BelongsTo<User, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /** @return BelongsTo<Address, $this> */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /** @return BelongsTo<TimeSlot, $this> */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /** @return HasMany<ScrapPickupItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ScrapPickupItem::class);
    }

    /** @return MorphMany<Payout, $this> */
    public function payouts(): MorphMany
    {
        return $this->morphMany(Payout::class, 'payable');
    }

    /** @return MorphMany<Certificate, $this> */
    public function certificates(): MorphMany
    {
        return $this->morphMany(Certificate::class, 'certifiable');
    }

    public function canTransitionTo(ScrapStatus $next): bool
    {
        return $this->status->canTransitionTo($next);
    }
}
