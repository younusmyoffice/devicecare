<?php

namespace App\Filament\Admin\Resources\PrivacyRequests\Pages;

use App\Filament\Admin\Resources\PrivacyRequests\PrivacyRequestResource;
use App\Models\PrivacyRequest;
use App\Services\PrivacyCaseService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class ListPrivacyRequests extends ListRecords
{
    protected static string $resource = PrivacyRequestResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('type')->formatStateUsing(fn ($state) => PrivacyRequest::TYPES[$state] ?? $state),
                TextColumn::make('status')->badge(),
                TextColumn::make('due_at')->date()->color(fn (PrivacyRequest $record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([SelectFilter::make('status')->options(array_combine(PrivacyRequest::STATUSES, PrivacyRequest::STATUSES))])
            ->recordActions([
                ViewAction::make(),
                Action::make('start')->label('Start')->visible(fn (PrivacyRequest $record) => $record->status === 'received')
                    ->action(fn (PrivacyRequest $record) => app(PrivacyCaseService::class)->start($record, auth()->user())),
                Action::make('complete')->label('Complete')->color('success')
                    ->visible(fn (PrivacyRequest $record) => in_array($record->status, ['received', 'in_progress'], true))
                    ->requiresConfirmation()
                    ->action(fn (PrivacyRequest $record) => app(PrivacyCaseService::class)->complete($record, auth()->user())),
                Action::make('decline')->label('Decline')->color('danger')
                    ->visible(fn (PrivacyRequest $record) => in_array($record->status, ['received', 'in_progress'], true))
                    ->schema([Textarea::make('outcome')->label('Reason')->required()])
                    ->action(function (PrivacyRequest $record, array $data) {
                        try {
                            app(PrivacyCaseService::class)->decline($record, (string) $data['outcome'], auth()->user());
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title('Not declined')->body(collect($exception->errors())->flatten()->first())->send();
                        }
                    }),
            ]);
    }
}
