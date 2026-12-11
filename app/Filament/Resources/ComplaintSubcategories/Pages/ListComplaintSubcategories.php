<?php

namespace App\Filament\Resources\ComplaintSubcategories\Pages;

use App\Filament\Resources\ComplaintSubcategories\ComplaintSubcategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComplaintSubcategories extends ListRecords
{
    protected static string $resource = ComplaintSubcategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
