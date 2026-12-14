<?php

namespace App\Filament\Admin\Widgets;

use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('reports.view'));
    }

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();

        $revenue = Order::where('payment_status', 'paid')->where('paid_at', '>=', $monthStart)->sum('total');
        $orders = Order::where('created_at', '>=', $monthStart)->count();
        $openRepairs = RepairJob::whereNotIn('status', ['completed', 'cancelled', 'delivered'])->count();
        $repairsToday = RepairJob::whereDate('slot_date', today())->count();
        $buybackMargin = BuybackRequest::whereNotNull('final_price')->where('paid_at', '>=', $monthStart)->sum('final_price');
        $scrapWeight = (float) ScrapPickup::where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('weight_total');
        $scrapPaid = ScrapPickup::where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('final_amount');
        $uncertainReturned = RepairJob::where('outcome_uncertain', true)->whereHas('warrantyClaims')->count();

        return [
            Stat::make('Revenue this month', money((int) $revenue))
                ->description($orders.' paid/placed orders')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Open repairs', (string) $openRepairs)
                ->description($repairsToday.' scheduled today')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($openRepairs > 0 ? 'warning' : 'gray'),
            Stat::make('Buyback payouts', money((int) $buybackMargin))
                ->description('Devices acquired this month')
                ->descriptionIcon('heroicon-m-arrow-path-rounded-square')
                ->color('info'),
            Stat::make('Uncertain repairs returned', (string) $uncertainReturned)
                ->description('Flagged jobs with a warranty claim')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($uncertainReturned > 0 ? 'warning' : 'gray'),
            Stat::make('E-waste collected', number_format($scrapWeight, 1).' kg')
                ->description(money((int) $scrapPaid).' paid out')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('success'),
        ];
    }
}
