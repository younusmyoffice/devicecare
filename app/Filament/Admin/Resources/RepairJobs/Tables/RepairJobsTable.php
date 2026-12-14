<?php

namespace App\Filament\Admin\Resources\RepairJobs\Tables;

use App\Filament\Admin\Actions\RepairActions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class RepairJobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('category.name')->label('Category')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('deviceModel.name')
                    ->searchable(),
                TextColumn::make('service_mode')
                    ->badge()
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
                TextColumn::make('technician.name')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('outcome_uncertain')
                    ->label('Uncertain outcome')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Uncertain' : 'Standard')
                    ->color(fn ($state) => $state ? 'warning' : 'gray'),
                TextColumn::make('quote_amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('quote_sent_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('rejected_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('services_total')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('parts_total')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('payment_method')
                    ->searchable(),
                TextColumn::make('amount_paid')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('warranty_days')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('warranty_until')
                    ->date()
                    ->sortable(),
                TextColumn::make('rating')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('cancelled_reason')
                    ->searchable(),
                TextColumn::make('assigned_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('completed_at')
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
                    ->url(url('/admin/bulk/repairs/export.csv'))
                    ->openUrlInNewTab(),
            ])
            ->filters([
                Filter::make('outcome_uncertain')
                    ->label('Uncertain outcome')
                    ->query(fn ($query) => $query->where('outcome_uncertain', true)),
                Filter::make('uncertain_returned')
                    ->label('Uncertain repairs returned under warranty')
                    ->query(fn ($query) => $query->where('outcome_uncertain', true)->whereHas('warrantyClaims')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ...(auth()->user()?->hasRole('support_agent') && ! auth()->user()->hasAnyRole(['admin', 'super_admin', 'store_manager']) ? [] : RepairActions::make()),
                ViewAction::make(),
                EditAction::make(),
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
