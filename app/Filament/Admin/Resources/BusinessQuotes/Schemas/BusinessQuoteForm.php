<?php

namespace App\Filament\Admin\Resources\BusinessQuotes\Schemas;

use App\Enums\BusinessQuoteStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BusinessQuoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('type')
                    ->required()
                    ->default('bulk_ewaste'),
                TextInput::make('company_name')
                    ->required(),
                TextInput::make('gstin')
                    ->default(null),
                TextInput::make('contact_name')
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->default(null),
                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Textarea::make('details')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('attachment_path')
                    ->default(null),
                TextInput::make('quoted_amount')
                    ->numeric()
                    ->default(null),
                Select::make('status')
                    ->options(BusinessQuoteStatus::class)
                    ->default('new')
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('accepted_at'),
            ]);
    }
}
