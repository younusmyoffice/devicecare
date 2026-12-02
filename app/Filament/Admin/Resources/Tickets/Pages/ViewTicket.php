<?php

namespace App\Filament\Admin\Resources\Tickets\Pages;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Admin\Resources\Tickets\TicketResource;
use App\Models\CannedReply;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected string $view = 'filament.admin.tickets.view';

    protected function getHeaderActions(): array
    {
        $service = app(TicketService::class);

        return [
            Action::make('reply')->schema([Textarea::make('body')->required()->maxLength(5000)])
                ->action(fn (Ticket $record, array $data) => $service->reply($record, auth()->user(), $data['body'])),
            Action::make('internalNote')->schema([Textarea::make('body')->required()->maxLength(5000)])
                ->action(fn (Ticket $record, array $data) => $service->reply($record, auth()->user(), $data['body'], true)),
            Action::make('cannedReply')->schema([Select::make('reply')->options(fn () => CannedReply::pluck('title', 'id'))->required()])
                ->action(fn (Ticket $record, array $data) => $service->reply($record, auth()->user(), CannedReply::findOrFail($data['reply'])->body)),
            Action::make('assign')->schema([Select::make('agent')->options(fn () => User::role(['support_agent', 'super_admin', 'admin'])->where('is_active', true)->pluck('name', 'id'))->required()])
                ->action(fn (Ticket $record, array $data) => $service->assign($record, User::findOrFail($data['agent']))),
            Action::make('status')->schema([Select::make('status')->options(fn (Ticket $record) => collect(TicketStatus::cases())->filter(fn ($next) => TicketStatus::from($record->status)->canTransitionTo($next))->pluck('value', 'value'))->required()])
                ->action(fn (Ticket $record, array $data) => $service->transition($record, TicketStatus::from($data['status']))),
            Action::make('priority')->schema([Select::make('priority')->options(collect(TicketPriority::cases())->pluck('value', 'value'))->required()])
                ->action(fn (Ticket $record, array $data) => $record->update(['priority' => TicketPriority::from($data['priority'])->value])),
            Action::make('link')->schema([Select::make('type')->options(array_combine(array_keys(TicketService::RELATED), array_keys(TicketService::RELATED)))->required(), TextInput::make('id')->integer()->minValue(1)->required()])
                ->action(fn (Ticket $record, array $data) => $service->link($record, $data['type'], (int) $data['id'])),
            Action::make('merge')->schema([TextInput::make('destination')->label('Destination ticket code')->required()])
                ->action(fn (Ticket $record, array $data) => $service->merge($record, $data['destination'])),
        ];
    }
}
