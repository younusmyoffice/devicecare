<?php

namespace App\Filament\Admin\Resources\BuybackRequests\Schemas;

use App\Enums\BuybackStatus;
use App\Enums\PayoutMethod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BuybackRequestForm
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
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('variant')
                    ->required()
                    ->default('default'),
                Textarea::make('answers')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('estimated_price')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('₹'),
                TextInput::make('final_price')
                    ->numeric()
                    ->default(null)
                    ->prefix('₹'),
                Select::make('agent_id')
                    ->relationship('agent', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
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
                Select::make('status')
                    ->options(BuybackStatus::class)
                    ->default('requested')
                    ->required(),
                TextInput::make('seller_name')
                    ->required(),
                TextInput::make('seller_phone')
                    ->tel()
                    ->required(),
                TextInput::make('seller_email')
                    ->email()
                    ->default(null),
                TextInput::make('id_proof_path')
                    ->default(null),
                TextInput::make('id_proof_type')
                    ->default(null),
                TextInput::make('imei')
                    ->default(null),
                Textarea::make('inspection_notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('inspection_checklist')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('photos')
                    ->default(null)
                    ->columnSpanFull(),
                Select::make('payout_method')
                    ->options(PayoutMethod::class)
                    ->default(null),
                TextInput::make('payout_reference')
                    ->default(null),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('accepted_at'),
            ]);
    }
}
