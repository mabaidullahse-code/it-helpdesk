<?php

namespace App\Filament\Resources\ComplaintSubcategories\Schemas;

use App\Models\ComplaintCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ComplaintSubcategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Complaint Subcategory Configuration')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('category_id')
                                ->label('Parent Complaint Category')
                                ->relationship('category', 'name')
                                ->options(ComplaintCategory::pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('name')
                                ->label('Subcategory Name')
                                ->required()
                                ->maxLength(255),
                        ]),
                        Textarea::make('description')
                            ->label('Description & Guidelines')
                            ->rows(3),
                        Toggle::make('is_active')
                            ->label('Subcategory Active')
                            ->default(true),
                    ]),
            ]);
    }
}
