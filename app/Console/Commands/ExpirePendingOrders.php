<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending {--minutes=45}';

    protected $description = 'Reconcile overdue online orders before releasing unpaid stock';

    public function handle(OrderService $orders, PaymentManager $payments): int
    {
        $methods = array_filter(PaymentMethod::cases(), fn (PaymentMethod $method) => $method->isOnline());
        $candidates = Order::where('status', OrderStatus::Placed)
            ->whereIn('payment_method', array_column($methods, 'value'))
            ->where('payment_status', PaymentStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes((int) $this->option('minutes')))
            ->lazyById();

        $failed = false;
        foreach ($candidates as $candidate) {
            try {
                DB::transaction(function () use ($candidate, $orders, $payments) {
                    $order = Order::lockForUpdate()->findOrFail($candidate->id);
                    if ($order->status !== OrderStatus::Placed || $order->payment_status !== PaymentStatus::Pending) {
                        return;
                    }
                    $reference = $order->gateway_order_id ?: $order->razorpay_order_id;
                    if ($reference) {
                        $driver = $payments->gateway($order->payment_gateway ?: $order->payment_method->value);
                        $payment = $driver->latestPayment($reference);
                        if ($payment['status'] === 'captured') {
                            if ($payment['amount'] !== $order->total || ($payment['order_id'] ?? '') !== $reference || $payment['id'] === '') {
                                throw new RuntimeException('Gateway capture does not match the order.');
                            }
                            $orders->markPaid($order, $payment['id'], $payment);

                            return;
                        }
                    }
                    $orders->transition($order, OrderStatus::Cancelled, null, 'Payment window expired');
                });
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Could not reconcile {$candidate->code}. Retaining order for retry.");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
