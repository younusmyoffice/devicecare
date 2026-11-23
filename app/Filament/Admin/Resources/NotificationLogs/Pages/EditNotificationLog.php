<?php

namespace App\Filament\Admin\Resources\NotificationLogs\Pages;

use App\Filament\Admin\Resources\NotificationLogs\NotificationLogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNotificationLog extends EditRecord
{
    protected static string $resource = NotificationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
