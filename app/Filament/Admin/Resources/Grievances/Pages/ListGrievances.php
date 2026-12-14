<?php

namespace App\Filament\Admin\Resources\Grievances\Pages;

use App\Filament\Admin\Resources\Grievances\GrievanceResource;
use App\Models\Grievance;
use App\Services\GrievanceService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class ListGrievances extends ListRecords
{
    protected static string $resource = GrievanceResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('subject')->limit(50),
                TextColumn::make('status')->badge(),
                TextColumn::make('due_acknowledge_at')->date()
                    ->color(fn (Grievance $record) => $record->isAcknowledgeOverdue() ? 'danger' : null),
                TextColumn::make('due_resolve_at')->date()
                    ->color(fn (Grievance $record) => $record->isResolveOverdue() ? 'danger' : null),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([SelectFilter::make('status')->options(array_combine(Grievance::STATUSES, Grievance::STATUSES))])
            ->recordActions([
                ViewAction::make(),
                Action::make('acknowledge')->label('Acknowledge')
                    ->visible(fn (Grievance $record) => $record->acknowledged_at === null)
                    ->action(fn (Grievance $record) => app(GrievanceService::class)->acknowledge($record, auth()->user())),
                Action::make('resolve')->label('Resolve')->color('success')
                    ->visible(fn (Grievance $record) => $record->resolved_at === null)
                    ->schema([Textarea::make('resolution')->label('How it was resolved')->required()])
                    ->action(function (Grievance $record, array $data) {
                        try {
                            app(GrievanceService::class)->resolve($record, (string) $data['resolution'], auth()->user());
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title('Not resolved')->body(collect($exception->errors())->flatten()->first())->send();
                        }
                    }),
            ]);
    }
}
