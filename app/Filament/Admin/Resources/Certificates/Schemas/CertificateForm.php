<?php

namespace App\Filament\Admin\Resources\Certificates\Schemas;

use App\Enums\CertificateType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('certifiable_type')
                    ->required(),
                TextInput::make('certifiable_id')
                    ->required()
                    ->numeric(),
                Select::make('type')
                    ->options(CertificateType::class)
                    ->required(),
                TextInput::make('number')
                    ->required(),
                TextInput::make('file_path')
                    ->default(null),
                Textarea::make('serials')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('weight_kg')
                    ->numeric()
                    ->default(null),
                DateTimePicker::make('issued_at'),
            ]);
    }
}
