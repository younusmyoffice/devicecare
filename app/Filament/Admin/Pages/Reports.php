<?php

namespace App\Filament\Admin\Pages;

use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Services\GrowthAnalytics;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class Reports extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('reports.view'));
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Business reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.pages.reports';

    public int $month;

    public int $year;

    public function mount(): void
    {
        $this->month = (int) now()->format('n');
        $this->year = (int) now()->format('Y');
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummaryProperty(): array
    {
        $from = now()->setDate($this->year, $this->month, 1)->startOfDay();
        $to = (clone $from)->endOfMonth();

        $orders = Order::whereBetween('created_at', [$from, $to]);
        $paidOrders = (clone $orders)->where('payment_status', 'paid');

        $repairRevenue = RepairJob::whereBetween('created_at', [$from, $to])->where('payment_status', 'paid')->sum('amount_paid');
        $buybackSpend = BuybackRequest::whereBetween('paid_at', [$from, $to])->sum('final_price');
        $scrapSpend = ScrapPickup::whereBetween('paid_at', [$from, $to])->sum('final_amount');

        $repairsByStatus = RepairJob::whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $technicians = RepairJob::whereBetween('created_at', [$from, $to])
            ->whereNotNull('technician_id')
            ->selectRaw('technician_id, COUNT(*) as jobs, SUM(total) as revenue')
            ->groupBy('technician_id')
            ->with('technician:id,name')
            ->get();

        $scrapByCategory = ScrapPickup::whereBetween('paid_at', [$from, $to])
            ->join('scrap_pickup_items', 'scrap_pickups.id', '=', 'scrap_pickup_items.scrap_pickup_id')
            ->join('scrap_items', 'scrap_items.id', '=', 'scrap_pickup_items.scrap_item_id')
            ->selectRaw('scrap_items.category, SUM(scrap_pickup_items.amount) as revenue, SUM(scrap_pickup_items.qty_actual) as qty')
            ->groupBy('scrap_items.category')
            ->get();

        return [
            'growth' => app(GrowthAnalytics::class)->report($from),
            'from' => $from,
            'to' => $to,
            'order_count' => (clone $orders)->count(),
            'order_revenue' => (int) (clone $paidOrders)->sum('total'),
            'tax_collected' => (int) (clone $paidOrders)->sum('tax'),
            'repair_count' => RepairJob::whereBetween('created_at', [$from, $to])->count(),
            'repair_revenue' => (int) $repairRevenue,
            'buyback_count' => BuybackRequest::whereBetween('created_at', [$from, $to])->count(),
            'buyback_spend' => (int) $buybackSpend,
            'scrap_count' => ScrapPickup::whereBetween('created_at', [$from, $to])->count(),
            'scrap_spend' => (int) $scrapSpend,
            'scrap_weight' => (float) ScrapPickup::whereBetween('paid_at', [$from, $to])->sum('weight_total'),
            'repairs_by_status' => $repairsByStatus,
            'technicians' => $technicians,
            'scrap_by_category' => $scrapByCategory,
        ];
    }
}
