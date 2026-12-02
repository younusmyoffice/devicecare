<?php

namespace App\Filament\Admin\Resources\Tickets;

use App\Filament\Admin\Resources\Tickets\Pages\ListTickets;
use App\Filament\Admin\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Ticket;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TicketResource extends PermissionAwareResource
{
    protected static ?string $model = Ticket::class;

    protected static string|UnitEnum|null $navigationGroup = 'Support';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(),
            TextColumn::make('subject')->searchable(),
            TextColumn::make('channel'),
            TextColumn::make('status')->badge(),
            TextColumn::make('priority')->badge(),
            TextColumn::make('first_response_due_at')->dateTime()->sortable(),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTickets::route('/'), 'view' => ViewTicket::route('/{record}')];
    }
}
