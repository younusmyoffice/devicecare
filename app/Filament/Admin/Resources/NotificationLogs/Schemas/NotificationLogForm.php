<?php

namespace App\Filament\Admin\Resources\NotificationLogs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NotificationLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('channel')
                    ->required(),
                TextInput::make('template_key')
                    ->default(null),
                TextInput::make('recipient')
                    ->required(),
                TextInput::make('subject')
                    ->default(null),
                Textarea::make('body')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('queued'),
                Textarea::make('error')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('sent_at'),
            ]);
    }
}
