<?php

namespace App\Filament\Admin\Pages;

use App\Services\SupportAnalytics;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class ServiceDashboards extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected string $view = 'filament.admin.pages.service-dashboards';

    public string $from;

    public string $through;

    public ?int $city = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->through = now()->toDateString();
    }

    public function metrics(): array
    {
        abort_unless(self::canAccess(), 403);
        $this->validate(['from' => 'required|date_format:Y-m-d', 'through' => 'required|date_format:Y-m-d|after_or_equal:from', 'city' => 'nullable|integer|exists:cities,id']);

        return app(SupportAnalytics::class)->report(Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->through)->endOfDay(), $this->city);
    }

    public function export()
    {
        $report = $this->metrics();

        return response()->streamDownload(function () use ($report) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Dashboard', 'Metric', 'Group', 'Value'], ',', '"', '');
            foreach ($report as $section => $metrics) {
                foreach ($metrics as $metric => $values) {
                    foreach (is_array($values) ? $values : ['' => $values] as $group => $value) {
                        $safeGroup = preg_match('/^[\s=+@-]/', (string) $group) ? "'".$group : $group;
                        fputcsv($file, [$section, $metric, $safeGroup, $value], ',', '"', '');
                    }
                }
            }
            fclose($file);
        }, 'service-dashboards.csv', ['Content-Type' => 'text/csv']);
    }
}
