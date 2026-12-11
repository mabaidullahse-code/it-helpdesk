<?php

namespace App\Filament\Resources\EmailNotificationLogs\Pages;

use App\Filament\Resources\EmailNotificationLogs\EmailNotificationLogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmailNotificationLog extends EditRecord
{
    protected static string $resource = EmailNotificationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
