<?php

namespace App\Filament\Admin\Resources\Invoices\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->required(),
                TextInput::make('invoiceable_type')
                    ->required(),
                TextInput::make('invoiceable_id')
                    ->required()
                    ->numeric(),
                TextInput::make('customer_name')
                    ->required(),
                TextInput::make('customer_gstin')
                    ->default(null),
                TextInput::make('state')
                    ->default(null),
                TextInput::make('taxable_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('cgst')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sgst')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('igst')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('pdf_path')->disabled()->dehydrated(false)
                    ->default(null),
                DateTimePicker::make('issued_at'),
            ]);
    }
}
