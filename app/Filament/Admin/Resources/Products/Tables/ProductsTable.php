<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Filament\Admin\Actions\ProductActions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('deviceModel.name')
                    ->searchable(),
                TextColumn::make('condition_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('grade')
                    ->badge()
                    ->searchable(),
                TextColumn::make('cpu')
                    ->searchable(),
                TextColumn::make('generation')
                    ->searchable(),
                TextColumn::make('ram')
                    ->searchable(),
                TextColumn::make('storage')
                    ->searchable(),
                TextColumn::make('storage_type')
                    ->searchable(),
                TextColumn::make('screen_size')
                    ->searchable(),
                TextColumn::make('resolution')
                    ->searchable(),
                TextColumn::make('gpu')
                    ->searchable(),
                TextColumn::make('os')
                    ->searchable(),
                TextColumn::make('battery_health')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('warranty_months')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('accessories')
                    ->searchable(),
                TextColumn::make('price')
                    ->money()
                    ->sortable(),
                TextColumn::make('mrp')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('stock_qty')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('units_count')
                    ->counts('units')
                    ->label('Serial units'),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->boolean(),
                IconColumn::make('is_featured')
                    ->boolean(),
                TextColumn::make('seo_title')
                    ->searchable(),
                TextColumn::make('seo_description')
                    ->searchable(),
                TextColumn::make('admin_note')
                    ->label('Internal note')
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->persistFiltersInSession()
            ->headerActions([
                Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(url('/admin/bulk/products/export.csv'))
                    ->openUrlInNewTab(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ...ProductActions::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
