<?php

namespace App\Filament\Admin\Resources\WarrantyClaims\Schemas;

use App\Enums\WarrantyClaimStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WarrantyClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('repair_job_id')
                    ->relationship('repairJob', 'code')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Textarea::make('issue')
                    ->required()
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(WarrantyClaimStatus::class)
                    ->default('open')
                    ->required(),
                Textarea::make('resolution')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
