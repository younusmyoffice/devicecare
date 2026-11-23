<?php

namespace App\Filament\Admin\Resources\AmcContracts\Schemas;

use App\Enums\AmcStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AmcContractForm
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
                    ->required(),
                Select::make('amc_plan_id')
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('company_name')
                    ->required(),
                TextInput::make('gstin')
                    ->default(null),
                TextInput::make('devices_count')
                    ->required()
                    ->numeric()
                    ->default(1),
                DatePicker::make('start_date')
                    ->required(),
                DatePicker::make('end_date')
                    ->required(),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('status')
                    ->options(AmcStatus::class)
                    ->default('draft')
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('reminder_sent_at'),
            ]);
    }
}
