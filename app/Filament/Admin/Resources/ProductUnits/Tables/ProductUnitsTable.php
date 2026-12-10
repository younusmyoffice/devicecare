<?php

namespace App\Filament\Admin\Resources\ProductUnits\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductUnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.title')
                    ->searchable(),
                TextColumn::make('inventoryUnit.name')
                    ->searchable(),
                TextColumn::make('inventoryUnit.code')
                    ->label('Inventory unit')
                    ->searchable(),
                TextColumn::make('inventoryUnit.purchase_cost')
                    ->label('Purchase cost')
                    ->money()
                    ->sortable(),
                TextColumn::make('inventoryUnit.supplier.name')
                    ->label('Supplier')
                    ->searchable(),
                TextColumn::make('serial_no')
                    ->searchable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('order.code')->label('Order')
                    ->numeric()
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
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
