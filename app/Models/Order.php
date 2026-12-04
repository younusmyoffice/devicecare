<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read User|null $user
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, Invoice> $invoices
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property PaymentMethod $payment_method
 * @property array $shipping_address
 * @property array $billing_address
 * @property int $subtotal
 * @property int $discount
 * @property int $shipping
 * @property int $tax
 * @property int $total
 * @property Carbon $paid_at
 * @property Carbon $shipped_at
 * @property Carbon $delivered_at
 * @property Carbon $cancelled_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'status', 'payment_status', 'payment_method', 'payment_gateway', 'gateway_order_id', 'subtotal', 'discount',
        'shipping', 'tax', 'total', 'coupon_code', 'shipping_address', 'billing_address',
        'customer_name', 'customer_phone', 'customer_email', 'gstin', 'delivery_type', 'courier',
        'tracking_no', 'razorpay_order_id', 'razorpay_payment_id', 'paid_at', 'shipped_at',
        'delivered_at', 'cancelled_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** @return MorphMany<Invoice, $this> */
    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable');
    }

    public function canTransitionTo(OrderStatus $next): bool
    {
        return $this->status->canTransitionTo($next);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function withinReturnWindow(): bool
    {
        return $this->status === OrderStatus::Delivered && $this->delivered_at
            && now()->betweenIncluded($this->delivered_at, $this->delivered_at->copy()->addDays(max(0, (int) config('brand.return_window_days'))));
    }

    public function isCod(): bool
    {
        return $this->payment_method === PaymentMethod::Cod;
    }
}
