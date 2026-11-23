<?php

namespace App\Filament\Admin\Resources\NotificationLogs\Pages;

use App\Filament\Admin\Resources\NotificationLogs\NotificationLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNotificationLog extends CreateRecord
{
    protected static string $resource = NotificationLogResource::class;
}
