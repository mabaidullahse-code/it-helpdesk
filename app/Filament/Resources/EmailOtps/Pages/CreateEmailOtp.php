<?php

namespace App\Filament\Resources\EmailOtps\Pages;

use App\Filament\Resources\EmailOtps\EmailOtpResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmailOtp extends CreateRecord
{
    protected static string $resource = EmailOtpResource::class;
}
