<?php

namespace App\Filament\Resources\EmailNotificationLogs\Pages;

use App\Filament\Resources\EmailNotificationLogs\EmailNotificationLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmailNotificationLog extends CreateRecord
{
    protected static string $resource = EmailNotificationLogResource::class;
}
