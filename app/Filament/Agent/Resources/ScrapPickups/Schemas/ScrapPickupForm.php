<?php

namespace App\Filament\Agent\Resources\ScrapPickups\Schemas;

use App\Enums\PayoutMethod;
use App\Enums\ScrapStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ScrapPickupForm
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
                    ->default('household'),
                Select::make('address_id')
                    ->relationship('address', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Textarea::make('address_snapshot')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('pincode')
                    ->default(null),
                DatePicker::make('slot_date'),
                Select::make('time_slot_id')
                    ->relationship('timeSlot', 'start_time')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('agent_id')
                    ->relationship('agent', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('status')
                    ->options(ScrapStatus::class)
                    ->default('requested')
                    ->required(),
                TextInput::make('estimated_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('final_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('weight_total')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                Select::make('payout_method')
                    ->options(PayoutMethod::class)
                    ->default(null),
                TextInput::make('payout_reference')
                    ->default(null),
                DateTimePicker::make('paid_at'),
                TextInput::make('customer_name')
                    ->required(),
                TextInput::make('customer_phone')
                    ->tel()
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('photos')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
