<?php

namespace App\Filament\Resources\EmailOtps\Pages;

use App\Filament\Resources\EmailOtps\EmailOtpResource;
use Filament\Resources\Pages\ListRecords;

class ListEmailOtps extends ListRecords
{
    protected static string $resource = EmailOtpResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
