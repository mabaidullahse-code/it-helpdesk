<?php

namespace App\Filament\Resources\ComplaintSubcategories;

use App\Filament\Resources\ComplaintSubcategories\Pages\CreateComplaintSubcategory;
use App\Filament\Resources\ComplaintSubcategories\Pages\EditComplaintSubcategory;
use App\Filament\Resources\ComplaintSubcategories\Pages\ListComplaintSubcategories;
use App\Filament\Resources\ComplaintSubcategories\Schemas\ComplaintSubcategoryForm;
use App\Filament\Resources\ComplaintSubcategories\Tables\ComplaintSubcategoriesTable;
use App\Models\ComplaintSubcategory;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ComplaintSubcategoryResource extends Resource
{
    protected static ?string $model = ComplaintSubcategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static UnitEnum|string|null $navigationGroup = 'Service Desk Configuration';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isItHod());
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return ComplaintSubcategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComplaintSubcategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComplaintSubcategories::route('/'),
            'create' => CreateComplaintSubcategory::route('/create'),
            'edit' => EditComplaintSubcategory::route('/{record}/edit'),
        ];
    }
}
