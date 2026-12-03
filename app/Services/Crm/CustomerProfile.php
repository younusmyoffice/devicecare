<?php

namespace App\Services\Crm;

use App\Models\AmcContract;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CustomerProfile
{
    public const TABS = [
        'Timeline' => ['customer_activities', 'event', 'detail', 'occurred_at'],
        'Repairs' => ['repair_jobs', 'code', 'status', 'total'],
        'Orders' => ['orders', 'code', 'status', 'total'],
        'Buybacks' => ['buyback_requests', 'code', 'status'],
        'Pickups' => ['scrap_pickups', 'code', 'status'],
        'AMC' => ['amc_contracts', 'code', 'status', 'amount'],
        'Payments' => ['payments', 'gateway', 'status', 'amount'],
        'Rewards' => ['reward_transactions', 'type', 'points', 'reason'],
        'Tickets' => ['tickets', 'code', 'subject', 'status'],
        'Chats' => ['ai_conversations', 'uuid', 'channel', 'status'],
        'Notifications' => ['notification_logs', 'channel', 'template_key', 'status'],
        'Addresses' => ['addresses', 'label', 'line1', 'pincode'],
        'Notes and tasks' => ['crm_follow_ups', 'body', 'due_on', 'completed_at'],
    ];

    public function records(User $customer, string $tab): Builder
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        [$table] = self::TABS[$tab];
        $query = DB::table($table);
        if ($tab === 'Payments') {
            $query->where(function ($query) use ($customer) {
                foreach ([Order::class, RepairJob::class, AmcContract::class] as $model) {
                    $query->orWhere(fn ($q) => $q->where('payable_type', $model)->whereIn('payable_id', $model::where('user_id', $customer->id)->select('id')));
                }
            });
        } else {
            $query->where('user_id', $customer->id);
        }
        if ($tab === 'Timeline') {
            $query->orderByDesc('occurred_at');
        }

        return $query->orderByDesc('id')->select(array_slice(self::TABS[$tab], 1));
    }

    public function lifetimeValue(User $customer): int
    {
        return (int) $customer->orders()->where('payment_status', 'paid')->sum('total')
            + (int) $customer->repairJobs()->where('payment_status', 'paid')->sum('total')
            + (int) Payment::where('payable_type', AmcContract::class)->whereIn('payable_id', AmcContract::where('user_id', $customer->id)->select('id'))->where('status', 'paid')->sum('amount');
    }
}
