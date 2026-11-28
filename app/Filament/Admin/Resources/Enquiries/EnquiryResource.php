<?php

namespace App\Filament\Admin\Resources\Enquiries;

use App\Filament\Admin\Resources\Enquiries\Pages\CreateEnquiry;
use App\Filament\Admin\Resources\Enquiries\Pages\EditEnquiry;
use App\Filament\Admin\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Admin\Resources\Enquiries\Schemas\EnquiryForm;
use App\Filament\Admin\Resources\Enquiries\Tables\EnquiriesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Enquiry;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EnquiryResource extends PermissionAwareResource
{
    protected static ?string $model = Enquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Customers & Growth';

    public static function form(Schema $schema): Schema
    {
        return EnquiryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EnquiriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'create' => CreateEnquiry::route('/create'),
            'edit' => EditEnquiry::route('/{record}/edit'),
        ];
    }
}
