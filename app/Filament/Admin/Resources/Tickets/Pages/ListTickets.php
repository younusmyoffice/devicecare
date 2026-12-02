<?php

namespace App\Filament\Admin\Resources\Tickets\Pages;

use App\Filament\Admin\Resources\Tickets\TicketResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    public function getTabs(): array
    {
        return [
            'All' => Tab::make(),
            'Mine' => Tab::make()->modifyQueryUsing(fn (Builder $q) => $q->where('assigned_to', auth()->id())),
            'Unassigned' => Tab::make()->modifyQueryUsing(fn (Builder $q) => $q->whereNull('assigned_to')),
            'Overdue' => Tab::make()->modifyQueryUsing(fn (Builder $q) => $q->whereNotNull('breached_at')->whereNotIn('status', ['resolved', 'closed'])),
        ];
    }
}
