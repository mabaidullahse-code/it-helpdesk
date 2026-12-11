<?php

namespace App\Filament\Resources\Assets;

use App\Filament\Resources\Assets\Pages\CreateAsset;
use App\Filament\Resources\Assets\Pages\EditAsset;
use App\Filament\Resources\Assets\Pages\ListAssets;
use App\Filament\Resources\Assets\Widgets\AssetStatsOverview;
use App\Filament\Resources\Assets\Widgets\DepartmentAssetOverviewWidget;
use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static UnitEnum|string|null $navigationGroup = 'Complaints & Support Tickets';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isItStaff() || $user->isDepartmentHod());
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isItHod());
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isItHod());
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user && ($user->isSuperAdmin() || $user->isItStaff())) {
            return parent::getEloquentQuery();
        }

        if ($user && $user->isDepartmentHod()) {
            return parent::getEloquentQuery()->where('department_id', $user->department_id);
        }

        return parent::getEloquentQuery()->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // Left Column (Span 2): Hardware Identification & Technical Specifications
                Group::make([
                    Section::make('Asset Identification & Hardware')
                        ->description('Core inventory tag, item classification, make, model and release year.')
                        ->icon(Heroicon::OutlinedComputerDesktop)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2, 'md' => 3])->schema([
                                Select::make('department_id')
                                    ->label('Department')
                                    ->options(Department::where('is_active', true)->pluck('name', 'id'))
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select Department'),
                                TextInput::make('item')
                                    ->label('Item')
                                    ->placeholder('e.g. Desktop Computer, Laptop, Printer')
                                    ->maxLength(255),
                                TextInput::make('asset_tag')
                                    ->label('TAG')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('e.g. AST-2026-001'),
                                TextInput::make('make')
                                    ->label('Make')
                                    ->placeholder('e.g. Dell, HP, Lenovo')
                                    ->maxLength(255),
                                TextInput::make('model')
                                    ->label('Model')
                                    ->placeholder('e.g. OptiPlex 7090, EliteBook 840')
                                    ->maxLength(255),
                                TextInput::make('release_year')
                                    ->label('Release Year')
                                    ->placeholder('e.g. 2021')
                                    ->maxLength(50),
                            ]),
                        ]),

                    Section::make('Hardware Specifications')
                        ->description('Processor, generation, RAM, and ROM storage specifications.')
                        ->icon(Heroicon::OutlinedCpuChip)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 3])->schema([
                                TextInput::make('processor')
                                    ->label('Processor and Generation')
                                    ->placeholder('e.g. Intel Core i7 11th Gen / AMD Ryzen 5')
                                    ->maxLength(255),
                                TextInput::make('ram')
                                    ->label('RAM')
                                    ->placeholder('e.g. 16 GB DDR4')
                                    ->maxLength(255),
                                TextInput::make('rom')
                                    ->label('ROM')
                                    ->placeholder('e.g. 512 GB NVMe SSD')
                                    ->maxLength(255),
                            ]),
                        ]),

                    Section::make('Remarks & Description')
                        ->description('Detailed specifications, descriptions, and remarks.')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            Textarea::make('remarks')
                                ->label('Remarks')
                                ->placeholder('e.g. In good working condition, monitor stand repaired.')
                                ->rows(2),
                            Textarea::make('description')
                                ->label('Description')
                                ->placeholder('e.g. Core workstation for exam processing lab.')
                                ->rows(3),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Right Column (Span 1): Custodian & Maintenance History
                Group::make([
                    Section::make('Custody & User Assignment')
                        ->description('User custodian details with official designation.')
                        ->icon(Heroicon::OutlinedUser)
                        ->schema([
                            TextInput::make('user_with_designation')
                                ->label('User with Designation')
                                ->placeholder('e.g. Dr. Muhammad Tariq - Assistant Professor')
                                ->maxLength(255),
                        ]),

                    Section::make('Repair & Maintenance')
                        ->description('Repair history and last maintenance date.')
                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->schema([
                            DatePicker::make('repair_date')
                                ->label('Repair Date'),
                            Textarea::make('repair_history')
                                ->label('Repair History')
                                ->placeholder('e.g. Motherboard replaced on Oct 2024; SMPS replaced on Dec 2025.')
                                ->rows(4),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('department.name')
                    ->label('Department')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Unassigned'),
                TextColumn::make('item')
                    ->label('Item')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('asset_tag')
                    ->label('TAG')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('make')
                    ->label('Make')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('model')
                    ->label('Model')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('processor')
                    ->label('Processor and Generation')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('ram')
                    ->label('RAM')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('rom')
                    ->label('ROM')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('release_year')
                    ->label('Release Year')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('user_with_designation')
                    ->label('User with Designation')
                    ->searchable()
                    ->placeholder('Unassigned'),
                TextColumn::make('repair_history')
                    ->label('Repair History')
                    ->limit(25)
                    ->tooltip(fn ($state): ?string => $state ? (string) $state : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('repair_date')
                    ->label('Repair Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(25)
                    ->tooltip(fn ($state): ?string => $state ? (string) $state : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(25)
                    ->tooltip(fn ($state): ?string => $state ? (string) $state : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->relationship('department', 'name'),
                SelectFilter::make('make')
                    ->options(fn () => Asset::query()->whereNotNull('make')->distinct()->pluck('make', 'make')->toArray()),
                SelectFilter::make('item')
                    ->options(fn () => Asset::query()->whereNotNull('item')->distinct()->pluck('item', 'item')->toArray()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Model $record): bool => static::canEdit($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => static::canDeleteAny()),
                ]),
            ]);
    }

    public static function getWidgets(): array
    {
        return [
            AssetStatsOverview::class,
            DepartmentAssetOverviewWidget::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssets::route('/'),
            'create' => CreateAsset::route('/create'),
            'edit' => EditAsset::route('/{record}/edit'),
        ];
    }
}
