<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RepairStatus;
use App\Enums\ServiceMode;
use App\Support\RepairWarranty;
use Database\Factories\RepairJobFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property-read User|null $user
 * @property-read User|null $technician
 * @property-read DeviceCategory|null $category
 * @property-read Brand|null $brand
 * @property-read DeviceModel|null $deviceModel
 * @property-read Address|null $address
 * @property-read TimeSlot|null $timeSlot
 * @property-read Collection<int, DeviceIntake> $intakes
 * @property-read Collection<int, RepairJobService> $services
 * @property-read Collection<int, RepairJobPart> $parts
 * @property-read Collection<int, RepairStatusLog> $statusLogs
 * @property-read Collection<int, WarrantyClaim> $warrantyClaims
 * @property-read Collection<int, Review> $reviews
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, Payout> $payouts
 * @property-read Collection<int, Invoice> $invoice
 * @property Carbon|null $drop_at
 * @property Carbon|null $out_for_drop_at
 * @property Carbon|null $review_requested_at
 * @property int|null $pickup_agent_id
 * @property RepairStatus $status
 * @property ServiceMode $service_mode
 * @property PaymentStatus $payment_status
 * @property array $device_details
 * @property array $address_snapshot
 * @property array $photos
 * @property Carbon $slot_date
 * @property Carbon $warranty_until
 * @property Carbon $quote_sent_at
 * @property Carbon $approved_at
 * @property Carbon|null $rejected_at
 * @property Carbon $assigned_at
 * @property Carbon $completed_at
 * @property Carbon|null $ready_at
 * @property Carbon|null $last_unclaimed_reminder_at
 * @property Carbon|null $abandonment_notice_at
 * @property Carbon|null $abandoned_at
 * @property Carbon|null $outcome_acknowledged_at
 * @property Carbon|null $waived_at
 * @property int $unclaimed_reminders_sent
 * @property int $waived_amount
 * @property string|null $uncertain_reason
 * @property string|null $outcome_ack_channel
 * @property string|null $delivery_otp
 * @property Carbon|null $delivery_otp_expires_at
 * @property int $quote_amount
 * @property int $inspection_fee
 * @property int $services_total
 * @property int $parts_total
 * @property int $total
 * @property int $amount_paid
 * @property int $rating
 */
class RepairJob extends Model
{
    /** @use HasFactory<RepairJobFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'code', 'user_id', 'device_category_id', 'brand_id', 'device_model_id', 'device_details',
        'service_mode', 'address_id', 'address_snapshot', 'pincode', 'slot_date', 'time_slot_id',
        'technician_id', 'status', 'diagnosis', 'outcome_uncertain', 'uncertain_reason',
        'outcome_acknowledged_at', 'outcome_ack_channel', 'outcome_acknowledged_by', 'outcome_ack_ip',
        'quote_amount', 'quote_sent_at', 'approved_at',
        'rejected_at', 'inspection_fee', 'services_total', 'parts_total', 'total', 'payment_status',
        'payment_method', 'amount_paid', 'warranty_days', 'warranty_until', 'rating', 'rating_comment',
        'approval_token', 'delivery_otp', 'delivery_otp_expires_at', 'notes', 'photos', 'cancelled_reason', 'assigned_at', 'completed_at',
        'waived_amount', 'waived_reason', 'waived_by', 'waived_at',
        'ready_at', 'unclaimed_reminders_sent', 'last_unclaimed_reminder_at', 'abandonment_notice_at',
        'abandonment_notice_by', 'abandoned_at', 'abandoned_reason', 'abandoned_by',
    ];

    protected function casts(): array
    {
        return [
            'drop_at' => 'datetime', 'out_for_drop_at' => 'datetime', 'review_requested_at' => 'datetime',
            'status' => RepairStatus::class,
            'service_mode' => ServiceMode::class,
            'payment_status' => PaymentStatus::class,
            'device_details' => 'array',
            'address_snapshot' => 'array',
            'photos' => 'array',
            'slot_date' => 'date',
            'warranty_until' => 'date',
            'outcome_uncertain' => 'boolean',
            'outcome_acknowledged_at' => 'datetime',
            'quote_sent_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'assigned_at' => 'datetime',
            'completed_at' => 'datetime',
            'waived_amount' => 'integer',
            'waived_at' => 'datetime',
            'ready_at' => 'datetime',
            'unclaimed_reminders_sent' => 'integer',
            'last_unclaimed_reminder_at' => 'datetime',
            'abandonment_notice_at' => 'datetime',
            'abandoned_at' => 'datetime',
            'delivery_otp_expires_at' => 'datetime',
            'quote_amount' => 'integer',
            'inspection_fee' => 'integer',
            'services_total' => 'integer',
            'parts_total' => 'integer',
            'total' => 'integer',
            'amount_paid' => 'integer',
            'rating' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The repair policy decides the period, never a form or an import.
        static::saving(function (RepairJob $job) {
            if ($job->getRawOriginal('outcome_acknowledged_at') && $job->isDirty(['outcome_uncertain', 'uncertain_reason', 'outcome_acknowledged_at', 'outcome_ack_channel', 'outcome_acknowledged_by', 'outcome_ack_ip'])) {
                throw ValidationException::withMessages(['outcome_ack' => 'An acknowledged warning cannot be changed.']);
            }
            if ($job->isDirty('warranty_days')) {
                $job->warranty_days = RepairWarranty::normalise($job->warranty_days);
            }
        });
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
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /** @return BelongsTo<DeviceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'device_category_id');
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id');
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

    /** @return HasMany<RepairJobService, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(RepairJobService::class);
    }

    /** @return HasMany<RepairJobPart, $this> */
    public function parts(): HasMany
    {
        return $this->hasMany(RepairJobPart::class);
    }

    /** @return HasMany<RepairStatusLog, $this> */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RepairStatusLog::class)->latest();
    }

    /** @return HasMany<DeviceIntake, $this> */
    public function intakes(): HasMany
    {
        return $this->hasMany(DeviceIntake::class)->orderBy('recorded_at');
    }

    public function intakeRecord(): ?DeviceIntake
    {
        return $this->intakes->firstWhere('stage', DeviceIntake::STAGE_INTAKE);
    }

    public function handoverRecord(): ?DeviceIntake
    {
        return $this->intakes->firstWhere('stage', DeviceIntake::STAGE_HANDOVER);
    }

    /** @return HasMany<WarrantyClaim, $this> */
    public function warrantyClaims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    /** @return MorphMany<Review, $this> */
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** @return MorphMany<Payout, $this> */
    public function payouts(): MorphMany
    {
        return $this->morphMany(Payout::class, 'payable');
    }

    /** @return MorphMany<Invoice, $this> */
    public function invoice(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable');
    }

    public function canTransitionTo(RepairStatus $next): bool
    {
        return $this->status->canTransitionTo($next);
    }

    public function isAwaitingApproval(): bool
    {
        return $this->status === RepairStatus::QuoteSent;
    }

    public function underWarranty(): bool
    {
        return $this->warranty_until !== null && $this->warranty_until->isFuture();
    }

    /** @return HasMany<RepairReceipt,$this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(RepairReceipt::class);
    }

    public function isUncollected(): bool
    {
        return $this->status === RepairStatus::Ready && $this->abandoned_at === null;
    }

    public function daysSinceReady(): int
    {
        return $this->ready_at ? (int) $this->ready_at->diffInDays(now()) : 0;
    }

    public function isOutcomeUncertain(): bool
    {
        return (bool) $this->outcome_uncertain;
    }

    public function outcomeWasAcknowledged(): bool
    {
        return $this->outcome_acknowledged_at !== null;
    }

    /** The line printed on the invoice and the job card after acceptance. */
    public function uncertainOutcomeLine(): ?string
    {
        if (! $this->isOutcomeUncertain()) {
            return null;
        }

        return $this->outcomeWasAcknowledged()
            ? 'Uncertain outcome (customer acknowledged on '.$this->outcome_acknowledged_at->format('d M Y').')'
            : 'Uncertain outcome (customer not yet acknowledged)';
    }

    public function quoteWasDeclined(): bool
    {
        return $this->rejected_at !== null || $this->status === RepairStatus::Rejected;
    }

    public function canBill(): bool
    {
        return ! in_array($this->status, [RepairStatus::Cancelled, RepairStatus::Booked, RepairStatus::TechnicianAssigned, RepairStatus::PickedUp, RepairStatus::Diagnosed, RepairStatus::QuoteSent], true);
    }

    public function invoiceTotal(): int
    {
        $base = $this->quoteWasDeclined() ? $this->inspection_fee : (int) ($this->quote_amount ?: $this->total);

        return max(0, $base - (int) $this->waived_amount);
    }

    public function recalculateTotals(): void
    {
        $services = $this->services()->sum('price');
        $parts = $this->parts()->sum('price');

        $this->services_total = (int) $services;
        $this->parts_total = (int) $parts;
        $this->total = (int) $services + (int) $parts;

        if ($this->quoteWasDeclined()) {
            $this->total = $this->inspection_fee;
        } elseif ($this->payment_status === PaymentStatus::Pending && $this->status === RepairStatus::Booked) {
            $this->total = max($this->total, (int) $this->inspection_fee);
        }

        $this->save();
    }

    public function deviceLabel(): string
    {
        $details = $this->device_details ?? [];
        if (! empty($details['unknown_model'])) {
            return ($this->brand?->name ?? 'Device').' (model unknown)';
        }

        return $this->deviceModel?->fullName()
            ?? trim(($this->brand?->name ?? '').' '.($this->category?->name ?? 'Device'));
    }

    public function scopeForTechnician($query, int $technicianId)
    {
        return $query->where('technician_id', $technicianId);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [RepairStatus::Completed->value, RepairStatus::Cancelled->value]);
    }
}
