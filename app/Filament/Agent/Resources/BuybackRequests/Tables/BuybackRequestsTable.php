<?php

namespace App\Filament\Agent\Resources\BuybackRequests\Tables;

use App\Filament\Admin\Actions\BuybackActions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BuybackRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('deviceModel.name')
                    ->searchable(),
                TextColumn::make('variant')
                    ->searchable(),
                TextColumn::make('estimated_price')
                    ->money()
                    ->sortable(),
                TextColumn::make('final_price')
                    ->money()
                    ->sortable(),
                TextColumn::make('agent.name')
                    ->searchable(),
                TextColumn::make('address.name')
                    ->searchable(),
                TextColumn::make('pincode')
                    ->searchable(),
                TextColumn::make('slot_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('timeSlot.id')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('seller_name')
                    ->searchable(),
                TextColumn::make('seller_phone')
                    ->searchable(),
                TextColumn::make('seller_email')
                    ->searchable(),
                TextColumn::make('id_proof_path')
                    ->searchable(),
                TextColumn::make('id_proof_type')
                    ->searchable(),
                TextColumn::make('imei')
                    ->searchable(),
                TextColumn::make('payout_method')
                    ->badge()
                    ->searchable(),
                TextColumn::make('payout_reference')
                    ->searchable(),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('accepted_at')
                    ->dateTime()
                    ->sortable(),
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
                ...BuybackActions::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
