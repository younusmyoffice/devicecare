<?php

namespace App\Filament\Admin\Resources\Orders\Schemas;

use App\Enums\PaymentMethod;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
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
                Select::make('payment_method')
                    ->options(PaymentMethod::class)
                    ->default('razorpay')
                    ->required(),
                TextInput::make('subtotal')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('discount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('shipping')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('tax')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('coupon_code')
                    ->default(null),
                Textarea::make('shipping_address')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('billing_address')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('customer_name')
                    ->required(),
                TextInput::make('customer_phone')
                    ->tel()
                    ->required(),
                TextInput::make('customer_email')
                    ->email()
                    ->default(null),
                TextInput::make('gstin')
                    ->default(null),
                TextInput::make('delivery_type')
                    ->required()
                    ->default('shipping'),
                TextInput::make('courier')
                    ->default(null),
                TextInput::make('tracking_no')
                    ->default(null),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
