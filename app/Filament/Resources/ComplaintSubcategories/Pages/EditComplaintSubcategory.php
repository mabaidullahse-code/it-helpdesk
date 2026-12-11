<?php

namespace App\Filament\Resources\ComplaintSubcategories\Pages;

use App\Filament\Resources\ComplaintSubcategories\ComplaintSubcategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditComplaintSubcategory extends EditRecord
{
    protected static string $resource = ComplaintSubcategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
