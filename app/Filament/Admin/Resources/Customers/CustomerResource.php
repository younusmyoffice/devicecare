<?php

namespace App\Filament\Admin\Resources\Customers;

use App\Filament\Admin\Resources\Customers\Pages\ListCustomers;
use App\Filament\Admin\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Customer;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends PermissionAwareResource
{
    protected static ?string $model = Customer::class;

    protected static ?string $slug = 'customers';

    protected static ?string $modelLabel = 'Customer';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    public static function permission(): string
    {
        return 'support.manage';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('city');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('phone')->searchable(), TextColumn::make('email')->searchable(), TextColumn::make('city.name')])->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomers::route('/'), 'view' => ViewCustomer::route('/{record}')];
    }
}
