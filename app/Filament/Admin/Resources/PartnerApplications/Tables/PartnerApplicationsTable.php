<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Tables;

use App\Services\PartnerApproval;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartnerApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('type')
                    ->searchable(),
                TextColumn::make('city.name')
                    ->searchable(),
                TextColumn::make('experience')
                    ->searchable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('approve')->requiresConfirmation()
                    ->visible(fn ($record) => auth()->user()?->can('users.manage') && $record->status === 'pending')
                    ->action(fn ($record) => app(PartnerApproval::class)->approve($record)),
                Action::make('reject')->requiresConfirmation()
                    ->visible(fn ($record) => auth()->user()?->can('users.manage') && in_array($record->status, ['pending', 'invited'], true))
                    ->action(fn ($record) => app(PartnerApproval::class)->reject($record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
