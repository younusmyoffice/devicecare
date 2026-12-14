<?php

namespace App\Filament\Admin\Resources\RepairJobs\Schemas;

use App\Enums\ServiceMode;
use App\Models\RepairJob;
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
                    ->disabled(fn (?RepairJob $record) => $record?->service_mode === ServiceMode::PickupDrop)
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
                Select::make('service_mode')->disabledOn('edit')
                    ->options(fn () => collect(ServiceMode::available())->mapWithKeys(fn (ServiceMode $mode) => [$mode->value => $mode->label()])->all())
                    ->default(fn () => ServiceMode::default()->value)
                    ->required(),
                Select::make('address_id')
                    ->disabled(fn (?RepairJob $record) => $record?->service_mode === ServiceMode::PickupDrop)
                    ->relationship('address', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Textarea::make('address_snapshot')->disabled()->dehydrated(false)
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('pincode')
                    ->disabled(fn (?RepairJob $record) => $record?->service_mode === ServiceMode::PickupDrop)
                    ->default(null),
                DatePicker::make('slot_date'),
                Select::make('time_slot_id')
                    ->relationship('timeSlot', 'start_time')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('technician_id')->disabled()->dehydrated(false)
                    ->relationship('technician', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Textarea::make('diagnosis')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('quote_amount')->disabled()->dehydrated(false)
                    ->numeric()
                    ->default(null),
                DateTimePicker::make('quote_sent_at')->disabled()->dehydrated(false),
                DateTimePicker::make('approved_at')->disabled()->dehydrated(false),
                DateTimePicker::make('rejected_at')->disabled()->dehydrated(false),
                TextInput::make('services_total')->disabled()->dehydrated(false)
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('parts_total')->disabled()->dehydrated(false)
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total')->disabled()->dehydrated(false)
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('payment_method')->disabled()->dehydrated(false)
                    ->default(null),
                TextInput::make('amount_paid')->disabled()->dehydrated(false)
                    ->required()
                    ->numeric()
                    ->default(0),
                // Every paid repair carries 30 days; diagnosis and data work none.
                // Staff cannot change it here.
                TextInput::make('warranty_days')
                    ->disabled()
                    ->dehydrated(false)
                    ->default(30)
                    ->helperText('30 days from handover for a paid repair. No warranty for diagnosis or data work.'),
                DatePicker::make('warranty_until')->disabled()->dehydrated(false),
                TextInput::make('rating')
                    ->numeric()
                    ->default(null),
                Textarea::make('rating_comment')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('photos')->disabled()->dehydrated(false)
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('cancelled_reason')
                    ->default(null),
                DateTimePicker::make('assigned_at')->disabled()->dehydrated(false),
                DateTimePicker::make('completed_at')->disabled()->dehydrated(false),
            ]);
    }
}
