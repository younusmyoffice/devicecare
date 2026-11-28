<?php

namespace App\Models;

use App\Enums\BuybackStatus;
use App\Enums\PayoutMethod;
use Database\Factories\BuybackRequestFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read User|null $user
 * @property-read DeviceModel|null $deviceModel
 * @property-read User|null $agent
 * @property-read Address|null $address
 * @property-read TimeSlot|null $timeSlot
 * @property-read Collection<int, Payout> $payouts
 * @property-read Collection<int, InventoryUnit> $inventoryUnit
 * @property BuybackStatus $status
 * @property array $answers
 * @property array $inspection_checklist
 * @property array $photos
 * @property array $address_snapshot
 * @property Carbon $slot_date
 * @property int $estimated_price
 * @property int $final_price
 * @property Carbon $paid_at
 * @property Carbon $accepted_at
 * @property PayoutMethod $payout_method
 */
class BuybackRequest extends Model
{
    /** @use HasFactory<BuybackRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'device_model_id', 'variant', 'answers', 'estimated_price', 'final_price',
        'agent_id', 'address_id', 'address_snapshot', 'pincode', 'slot_date', 'time_slot_id', 'status',
        'seller_name', 'seller_phone', 'seller_email', 'id_proof_path', 'id_proof_type', 'imei',
        'inspection_notes', 'inspection_checklist', 'photos', 'payout_method', 'payout_reference',
        'paid_at', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BuybackStatus::class,
            'answers' => 'array',
            'inspection_checklist' => 'array',
            'photos' => 'array',
            'address_snapshot' => 'array',
            'slot_date' => 'date',
            'estimated_price' => 'integer',
            'final_price' => 'integer',
            'paid_at' => 'datetime',
            'accepted_at' => 'datetime',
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

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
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

    /** @return MorphMany<Payout, $this> */
    public function payouts(): MorphMany
    {
        return $this->morphMany(Payout::class, 'payable');
    }

    /** @return MorphMany<InventoryUnit, $this> */
    public function inventoryUnit(): MorphMany
    {
        return $this->morphMany(InventoryUnit::class, 'source');
    }

    public function canTransitionTo(BuybackStatus $next): bool
    {
        return $this->status->canTransitionTo($next);
    }

    public function agreedPrice(): int
    {
        return (int) ($this->final_price ?? $this->estimated_price);
    }
}
