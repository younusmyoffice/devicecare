<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\ServiceDashboards;
use App\Models\AiConversation;
use App\Models\Lead;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ServiceDeskToday extends StatsOverviewWidget
{
    protected ?string $heading = 'Service desk today';

    public static function canView(): bool
    {
        return ServiceDashboards::canAccess();
    }

    protected function getStats(): array
    {
        $from = today();
        $url = ServiceDashboards::getUrl();

        return [
            Stat::make('Tickets opened today', Ticket::where('created_at', '>=', $from)->count())->url($url),
            Stat::make('Chats started today', AiConversation::where('created_at', '>=', $from)->count())->url($url),
            Stat::make('Leads received today', Lead::where('created_at', '>=', $from)->count())->url($url),
        ];
    }
}
