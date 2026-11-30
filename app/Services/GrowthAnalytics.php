<?php

namespace App\Services;

use App\Models\InventoryUnit;
use App\Models\Order;
use Illuminate\Support\Carbon;

class GrowthAnalytics
{
    /** @return array<string, mixed> */
    public function report(Carbon $month): array
    {
        $end = $month->copy()->endOfMonth()->min(now());
        $start = $month->copy()->startOfMonth();
        $sold = InventoryUnit::where('stage', 'sold')->whereBetween('sold_at', [$start, $end]);
        $priced = (clone $sold)->whereNotNull('sold_price');
        $revenue = (int) (clone $priced)->sum('sold_price');
        $cost = (int) (clone $priced)->sum('purchase_cost') + (int) (clone $priced)->sum('refurb_cost');
        $ages = array_fill_keys(['0–30 days', '31–60 days', '61–90 days', '91+ days', 'Unknown'], ['units' => 0, 'cost' => 0]);
        foreach (InventoryUnit::whereIn('stage', ['acquired', 'testing', 'refurbishing', 'qc', 'listed'])->cursor() as $unit) {
            $days = $unit->acquired_at ? (int) $unit->acquired_at->startOfDay()->diffInDays(now()->startOfDay(), false) : null;
            $bucket = $days === null || $days < 0 ? 'Unknown' : ($days <= 30 ? '0–30 days' : ($days <= 60 ? '31–60 days' : ($days <= 90 ? '61–90 days' : '91+ days')));
            $ages[$bucket]['units']++;
            $ages[$bucket]['cost'] += $unit->totalCost();
        }

        // Cohorts use first currently-paid shop order, excluding cancelled/refunded orders.
        $customers = [];
        foreach (Order::where('payment_status', 'paid')->whereNotIn('status', ['cancelled', 'refunded'])->whereNotNull('paid_at')->where('paid_at', '<=', $end)->orderBy('paid_at')->cursor() as $order) {
            $key = $order->paid_at->format('Y-m');
            $customers[$order->user_id][] = $key;
        }
        $cohorts = [];
        foreach ($customers as $months) {
            $first = $months[0];
            if ($first < $start->copy()->subMonths(11)->format('Y-m')) {
                continue;
            }
            $cohorts[$first] ??= ['customers' => 0, 'retained' => array_fill(0, 12, 0)];
            $cohorts[$first]['customers']++;
            foreach (array_unique($months) as $active) {
                $offset = (int) Carbon::parse($first.'-01')->diffInMonths(Carbon::parse($active.'-01'));
                if ($offset < 12) {
                    $cohorts[$first]['retained'][$offset]++;
                }
            }
        }
        ksort($cohorts);

        return ['revenue' => $revenue, 'cost' => $cost, 'profit' => $revenue - $cost,
            'margin' => $revenue ? round(($revenue - $cost) / $revenue * 100, 1) : null,
            'missing_prices' => (clone $sold)->whereNull('sold_price')->count(),
            'ages' => $ages, 'cohorts' => $cohorts, 'end' => $end];
    }
}
