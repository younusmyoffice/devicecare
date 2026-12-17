<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderRefunds
{
    public function __construct(private PaymentManager $gateways) {}

    public function captured(Order $order): ?Payment
    {
        return $order->payments()->where('status', PaymentStatus::Paid)->whereNotNull('gateway_id')->first();
    }

    public function available(Order $order): int
    {
        $reserved = (int) $order->payments()->where('method', 'refund')->whereIn('status', ['pending', 'refunded'])->sum('amount');

        return max(0, ($this->captured($order)?->amount ?? 0) - $reserved);
    }

    public function request(Order $order, ?int $amount, ?string $key, ?string $reason): Order
    {
        abort_if($this->gateways->isFakeMode() && ! PaymentManager::simulationAllowed(), 403);
        $key ??= (string) Str::uuid();
        [$paid, $refund] = DB::transaction(function () use ($order, $amount, $key, $reason) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $paid = $this->captured($order);
            if (! $paid) {
                throw ValidationException::withMessages(['refund' => 'A captured online payment is required.']);
            }
            $existing = $order->payments()->where('refund_key', $key)->first();
            if ($existing) {
                if (($amount !== null && $amount !== $existing->amount) || $reason !== $existing->refund_reason) {
                    throw ValidationException::withMessages(['refund' => 'This request was already used for a different refund.']);
                }

                return [$paid, $existing];
            }
            $remaining = $this->available($order);
            $amount ??= $remaining;
            if ($amount <= 0 || $amount > $remaining) {
                throw ValidationException::withMessages(['refund' => 'The refund exceeds the available captured balance or is zero.']);
            }
            $refund = $order->payments()->create([
                'method' => 'refund', 'refund_key' => $key, 'refund_reason' => $reason,
                'amount' => $amount, 'gateway' => $paid->gateway, 'gateway_order_id' => $paid->gateway_order_id ?: $order->gateway_order_id,
                'status' => PaymentStatus::Pending,
            ]);
            activity('admin')->performedOn($order)->withProperties(['refund_key' => $key, 'amount_paise' => $amount, 'reason' => $reason])->log('Refund requested');

            return [$paid, $refund];
        });

        if ($refund->status === PaymentStatus::Pending && ! $refund->gateway_id) {
            $result = $this->gateways->gateway($paid->gateway)->refund($paid->gateway_id, $refund->amount, [
                'order' => $order->code, 'refund_key' => $key, 'note' => $refund->refund_reason ?? 'Refund',
            ], $refund->gateway_order_id ?: $order->razorpay_order_id);
            $this->reconcile($order, $paid->gateway, $result['id'], $result['amount'], $result['status'], $key);
        }

        return $order->fresh();
    }

    public function reconcile(Order $order, string $gateway, string $id, int $amount, string $state, ?string $key = null): void
    {
        if ($id === '' || $amount <= 0) {
            throw ValidationException::withMessages(['refund' => 'Invalid refund reference or amount.']);
        }
        DB::transaction(function () use ($order, $gateway, $id, $amount, $state, $key) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $refunds = $order->payments()->where('method', 'refund')->where('gateway', $gateway);
            $refund = (clone $refunds)->where(function ($query) use ($id, $key) {
                $query->where('gateway_id', $id);
                if ($key) {
                    $query->orWhere('refund_key', $key);
                }
            })->first();
            $status = match (strtolower($state)) {
                'success', 'processed' => PaymentStatus::Refunded,
                'failed', 'cancelled', 'canceled' => PaymentStatus::Failed,
                default => PaymentStatus::Pending,
            };
            if ($refund && ($refund->amount !== $amount || ($refund->gateway_id && $refund->gateway_id !== $id))) {
                throw ValidationException::withMessages(['refund' => 'Gateway refund conflicts with the existing record.']);
            }
            if ($refund?->status === PaymentStatus::Refunded || ($refund?->status === PaymentStatus::Failed && $status === PaymentStatus::Pending)) {
                return;
            }
            $captured = $this->captured($order)?->amount;
            // Older paid orders can have a pending payment row and only an order-level capture marker.
            $captured ??= in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], true) ? $order->total : 0;
            $others = $order->payments()->where('method', 'refund')->whereIn('status', ['refunded', 'pending']);
            if ($refund) {
                $others->where('id', '!=', $refund->id);
            }
            if ($status !== PaymentStatus::Failed && (int) $others->sum('amount') + $amount > $captured) {
                throw ValidationException::withMessages(['refund' => 'Gateway refund exceeds the captured balance.']);
            }
            $refund ??= $order->payments()->make(['method' => 'refund', 'amount' => $amount, 'gateway' => $gateway]);
            $refund->fill(['gateway_id' => $id, 'status' => $status])->save();
            if ($status === PaymentStatus::Refunded) {
                $invoice = $order->invoices()->first();
                if ($invoice) {
                    DB::table('credit_notes')->insert([
                        'number' => 'CN-'.$invoice->number.'-'.$refund->id, 'invoice_id' => $invoice->id,
                        'payment_id' => $refund->id, 'amount' => $amount, 'issued_at' => now(),
                    ]);
                }
                $total = (int) $order->payments()->where('method', 'refund')->where('status', 'refunded')->sum('amount');
                $order->update(['payment_status' => $total === $captured ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded]);
                if ($total === $captured && $order->status === OrderStatus::Returned) {
                    app(OrderService::class)->transition($order, OrderStatus::Refunded, null, 'Refund settled');
                }
            }
        });
    }
}
