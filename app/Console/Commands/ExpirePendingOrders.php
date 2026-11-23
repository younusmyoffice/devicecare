<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending {--minutes=45}';

    protected $description = 'Cancel unpaid online orders after the payment window and release their stock';

    public function handle(OrderService $orders): int
    {
        $cutoff = now()->subMinutes((int) $this->option('minutes'));

        $expired = Order::query()
            ->where('status', OrderStatus::Placed)
            ->where('payment_method', 'razorpay')
            ->where('payment_status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->get();

        foreach ($expired as $order) {
            $orders->transition($order, OrderStatus::Cancelled, null, 'Payment window expired');
            $this->line("Cancelled {$order->code}");
        }

        $this->info("Released {$expired->count()} expired order(s).");

        return self::SUCCESS;
    }
}
