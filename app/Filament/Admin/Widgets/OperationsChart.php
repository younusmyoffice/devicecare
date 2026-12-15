<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class OperationsChart extends ChartWidget
{
    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('reports.view'));
    }

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Last 14 days';

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn (int $offset) => Carbon::today()->subDays($offset));
        $labels = $days->map(fn (Carbon $day) => $day->format('d M'))->all();

        $repairs = $days->map(fn (Carbon $day) => RepairJob::whereDate('created_at', $day)->count())->all();
        $orders = $days->map(fn (Carbon $day) => Order::whereDate('created_at', $day)->count())->all();
        $pickups = $days->map(fn (Carbon $day) => ScrapPickup::whereDate('created_at', $day)->count())->all();

        return [
            'datasets' => [
                ['label' => 'Repair bookings', 'data' => $repairs, 'borderColor' => '#1D4ED8', 'backgroundColor' => 'rgba(15,118,110,0.15)', 'fill' => true],
                ['label' => 'Shop orders', 'data' => $orders, 'borderColor' => '#0EA5E9', 'backgroundColor' => 'rgba(245,158,11,0.12)', 'fill' => true],
                ['label' => 'Scrap pickups', 'data' => $pickups, 'borderColor' => '#6366F1', 'backgroundColor' => 'rgba(99,102,241,0.10)', 'fill' => true],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
