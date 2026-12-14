<?php

namespace App\Filament\Technician\Resources\RepairJobs\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class RepairJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('diagnosis')->maxLength(2000)->columnSpanFull(),
                Textarea::make('notes')->maxLength(1000)->columnSpanFull(),
            ]);
    }
}
