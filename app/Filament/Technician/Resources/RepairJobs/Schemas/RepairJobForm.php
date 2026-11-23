<?php

namespace App\Filament\Technician\Resources\RepairJobs\Schemas;

use App\Enums\PaymentStatus;
use App\Enums\RepairStatus;
use App\Enums\ServiceMode;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RepairJobForm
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
                Select::make('device_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Textarea::make('device_details')
                    ->default(null)
                    ->columnSpanFull(),
                Select::make('service_mode')
                    ->options(ServiceMode::class)
                    ->default('doorstep')
                    ->required(),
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
                Select::make('technician_id')
                    ->relationship('technician', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('status')
                    ->options(RepairStatus::class)
                    ->default('booked')
                    ->required(),
                Textarea::make('diagnosis')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('quote_amount')
                    ->numeric()
                    ->default(null),
                DateTimePicker::make('quote_sent_at'),
                DateTimePicker::make('approved_at'),
                DateTimePicker::make('rejected_at'),
                TextInput::make('inspection_fee')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('services_total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('parts_total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('payment_status')
                    ->options(PaymentStatus::class)
                    ->default('pending')
                    ->required(),
                TextInput::make('payment_method')
                    ->default(null),
                TextInput::make('amount_paid')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('warranty_days')
                    ->required()
                    ->numeric()
                    ->default(30),
                DatePicker::make('warranty_until'),
                TextInput::make('rating')
                    ->numeric()
                    ->default(null),
                Textarea::make('rating_comment')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('photos')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('cancelled_reason')
                    ->default(null),
                DateTimePicker::make('assigned_at'),
                DateTimePicker::make('completed_at'),
            ]);
    }
}
