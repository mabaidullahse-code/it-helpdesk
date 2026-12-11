<?php

namespace App\Filament\Resources\EmailOtps\Schemas;

use Filament\Schemas\Schema;

class EmailOtpForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }
}
