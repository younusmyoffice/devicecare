<?php

namespace App\Filament\Admin\Resources\BuybackQuestionOptions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BuybackQuestionOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('buyback_question_id')
                    ->relationship('question', 'question')
                    ->searchable()
                    ->preload(),
                TextInput::make('label')
                    ->required(),
                TextInput::make('deduction_type')
                    ->required()
                    ->default('fixed'),
                TextInput::make('deduction_value')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
