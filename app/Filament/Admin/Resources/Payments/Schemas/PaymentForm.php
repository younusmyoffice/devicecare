<?php

namespace App\Filament\Admin\Resources\Payments\Schemas;

use App\Enums\PaymentStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('payable_type')
                    ->required(),
                TextInput::make('payable_id')
                    ->required()
                    ->numeric(),
                TextInput::make('gateway')
                    ->required()
                    ->default('razorpay'),
                TextInput::make('gateway_id')
                    ->default(null),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('method')
                    ->default(null),
                Select::make('status')
                    ->options(PaymentStatus::class)
                    ->default('pending')
                    ->required(),
                Textarea::make('raw')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
