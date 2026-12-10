<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class ProductActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('addSerialUnit')
                ->label('Add serial unit')
                ->icon('heroicon-o-plus-circle')
                ->visible(fn (Product $record) => ProductResource::canEdit($record))
                ->schema([
                    TextInput::make('serial_no')
                        ->label('Serial number')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('purchase_cost')
                        ->label('Purchase cost (paise)')
                        ->helperText('Example: ₹25,000 is 2500000 paise.')
                        ->required()
                        ->integer()
                        ->minValue(0),
                    Select::make('supplier_id')
                        ->label('Supplier')
                        ->helperText('Add missing suppliers under Repairs & Service → Suppliers first.')
                        ->options(fn () => Supplier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    DatePicker::make('acquired_at')
                        ->label('Acquired on')
                        ->default(now()),
                    Textarea::make('notes')
                        ->maxLength(1000),
                ])
                ->action(function (Product $record, array $data) {
                    abort_unless(ProductResource::canEdit($record), 403);

                    try {
                        $unit = app(InventoryService::class)->addSellableUnit($record, $data);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Serial unit not added')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Serial unit added')
                        ->body($unit->serial_no.' · stock is now '.$record->fresh()->stock_qty)
                        ->send();
                }),
            Action::make('syncStock')
                ->label('Sync stock')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalDescription('Set the product stock to the number of serial units currently marked available.')
                ->visible(fn (Product $record) => ProductResource::canEdit($record))
                ->action(function (Product $record) {
                    abort_unless(ProductResource::canEdit($record), 403);

                    $stock = app(InventoryService::class)->syncStock($record);

                    Notification::make()
                        ->success()
                        ->title('Stock synced')
                        ->body('Stock is now '.$stock.' unit(s).')
                        ->send();
                }),
            Action::make('publish')
                ->label('Publish')
                ->icon('heroicon-o-eye')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Product $record) => ProductResource::canEdit($record) && ! $record->is_active)
                ->action(function (Product $record) {
                    abort_unless(ProductResource::canEdit($record), 403);
                    $record->update(['is_active' => true]);
                    Notification::make()->success()->title('Product published')->send();
                }),
            Action::make('unpublish')
                ->label('Unpublish')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Product $record) => ProductResource::canEdit($record) && $record->is_active)
                ->action(function (Product $record) {
                    abort_unless(ProductResource::canEdit($record), 403);
                    $record->update(['is_active' => false]);
                    Notification::make()->success()->title('Product unpublished')->send();
                }),
        ];
    }
}
