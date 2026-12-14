<?php

namespace App\Models;

use App\Enums\UserType;
use App\Services\SupportPrivacy;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property-read City|null $city
 * @property-read Collection<int, Address> $addresses
 * @property-read Collection<int, RepairJob> $repairJobs
 * @property-read Collection<int, RepairJob> $assignedRepairs
 * @property-read Collection<int, Order> $orders
 * @property-read Collection<int, BuybackRequest> $buybackRequests
 * @property-read Collection<int, BuybackRequest> $assignedBuybacks
 * @property-read Collection<int, ScrapPickup> $scrapPickups
 * @property-read Collection<int, ScrapPickup> $assignedScrapPickups
 * @property-read Collection<int, RewardTransaction> $rewardTransactions
 * @property Carbon $email_verified_at
 * @property Carbon $phone_verified_at
 * @property Carbon|null $staff_mfa_due_at
 * @property int|null $last_totp_step
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $is_active
 * @property int $reward_points
 * @property UserType $type
 */
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'type', 'company_name', 'gstin',
        'city_id', 'avatar_path', 'is_active', 'reward_points', 'referral_code',
        'referred_by_id', 'phone_verified_at', 'email_verified_at',
        'deletion_requested_at', 'deletion_reason',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'staff_mfa_due_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'reward_points' => 'integer',
            'type' => UserType::class,
        ];
    }

    protected static function booted(): void
    {
        // The platform must always keep at least one person who can administer it.
        static::deleting(function (User $user): void {
            if ($user->hasRole('super_admin') && static::role('super_admin')->count() <= 1) {
                throw ValidationException::withMessages(['user' => 'The last super admin cannot be deleted.']);
            }
        });
        static::deleting(fn (User $user) => app(SupportPrivacy::class)->anonymise($user));
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(['super_admin', 'admin', 'store_manager', 'support_agent']),
            'technician' => $this->hasAnyRole(['technician', 'admin', 'super_admin']),
            'agent' => $this->hasAnyRole(['pickup_agent', 'admin', 'super_admin']),
            default => false,
        };
    }

    public function isStaff(): bool
    {
        return $this->type === UserType::Staff;
    }

    public function isBusiness(): bool
    {
        return $this->type === UserType::Business;
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->orderByDesc('is_default')->first();
    }

    /** @return HasMany<RepairJob, $this> */
    public function repairJobs(): HasMany
    {
        return $this->hasMany(RepairJob::class);
    }

    /** @return HasMany<RepairJob, $this> */
    public function assignedRepairs(): HasMany
    {
        return $this->hasMany(RepairJob::class, 'technician_id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    /** @return HasMany<BuybackRequest, $this> */
    public function buybackRequests(): HasMany
    {
        return $this->hasMany(BuybackRequest::class);
    }

    /** @return HasMany<BuybackRequest, $this> */
    public function assignedBuybacks(): HasMany
    {
        return $this->hasMany(BuybackRequest::class, 'agent_id');
    }

    /** @return HasMany<ScrapPickup, $this> */
    public function scrapPickups(): HasMany
    {
        return $this->hasMany(ScrapPickup::class);
    }

    /** @return HasMany<ScrapPickup, $this> */
    public function assignedScrapPickups(): HasMany
    {
        return $this->hasMany(ScrapPickup::class, 'agent_id');
    }

    /** @return HasMany<PushSubscription, $this> */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** @return HasMany<RewardTransaction, $this> */
    public function rewardTransactions(): HasMany
    {
        return $this->hasMany(RewardTransaction::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'invoiceable_id')
            ->where('invoiceable_type', self::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCustomers($query)
    {
        return $query->whereIn('type', [UserType::Customer->value, UserType::Business->value]);
    }

    public function addRewardPoints(int $points, string $reason, ?object $reference = null): void
    {
        $this->increment('reward_points', $points);

        $this->rewardTransactions()->create([
            'points' => $points,
            'type' => $points >= 0 ? 'earn' : 'redeem',
            'reason' => $reason,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->id,
        ]);
    }
}
