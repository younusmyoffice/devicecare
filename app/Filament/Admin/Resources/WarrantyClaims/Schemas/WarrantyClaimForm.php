<?php

namespace App\Filament\Admin\Resources\WarrantyClaims\Schemas;

use App\Enums\WarrantyClaimStatus;
use App\Models\WarrantyClaim;
use Filament\Forms\Components\Placeholder;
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
                Placeholder::make('uncertain_notice')
                    ->label('Uncertain outcome')
                    ->content('Uncertain-outcome repair: advise the customer before charging for new work. Record what you offered below.')
                    ->visible(fn (?WarrantyClaim $record) => $record?->repairJob?->isOutcomeUncertain() ?? false)
                    ->columnSpanFull(),
                Textarea::make('uncertain_offer')
                    ->label('What was offered to the customer')->required()
                    ->helperText('Used when the original repair was marked as an uncertain outcome.')
                    ->visible(fn (?WarrantyClaim $record) => $record?->repairJob?->isOutcomeUncertain() ?? false)
                    ->columnSpanFull(),
            ]);
    }
}
