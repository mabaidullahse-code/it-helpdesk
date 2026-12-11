<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Services\PermissionRegistry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static UnitEnum|string|null $navigationGroup = 'Administration & Organization';

    protected static ?string $navigationLabel = 'Roles & Permissions';

    protected static ?string $modelLabel = 'Role';

    protected static ?string $pluralModelLabel = 'Roles & Permissions';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->can('view_any_role'));
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->can('create_role'));
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->can('edit_role'));
    }

    public static function canDelete(Model $record): bool
    {
        if (in_array($record->name, RolePolicy::PROTECTED_ROLES, true)) {
            return false;
        }

        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->can('delete_role'));
    }

    public static function getEloquentQuery(): Builder
    {
        // Hide internal slug aliases from list view for clarity
        return parent::getEloquentQuery()
            ->whereNotIn('name', ['super_admin', 'department_hod', 'it_technician', 'employee'])
            ->withCount(['permissions', 'users']);
    }

    public static function form(Schema $schema): Schema
    {
        // Make sure all permissions are registered in database
        PermissionRegistry::syncDatabasePermissions();

        $modules = PermissionRegistry::getModules();
        $moduleSections = [];

        foreach ($modules as $moduleName => $moduleData) {
            $fieldKey = 'permissions_'.md5($moduleName);

            $moduleSections[] = Section::make($moduleName)
                ->description($moduleData['description'])
                ->icon(Heroicon::OutlinedShieldCheck)
                ->collapsible()
                ->collapsed(fn (?Role $record) => $record !== null)
                ->schema([
                    CheckboxList::make($fieldKey)
                        ->label('Granted Module Permissions')
                        ->options($moduleData['permissions'])
                        ->columns(2)
                        ->bulkToggleable()
                        ->afterStateHydrated(function (CheckboxList $component, ?Role $record) use ($moduleData) {
                            if (! $record) {
                                return;
                            }
                            $modulePermKeys = array_keys($moduleData['permissions']);
                            $rolePerms = $record->relationLoaded('permissions')
                                ? $record->permissions->pluck('name')->toArray()
                                : $record->permissions()->pluck('name')->toArray();
                            $component->state(array_values(array_intersect($modulePermKeys, $rolePerms)));
                        })
                        ->dehydrated(true),
                ]);
        }

        return $schema
            ->components([
                Section::make('Role Identity & Configuration')
                    ->description('Define the role display name and guard for access authorization.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Role Title / Name')
                                ->placeholder('e.g. Senior Network Engineer, Asset Auditor, Store Manager')
                                ->required()
                                ->maxLength(255)
                                ->unique(Role::class, 'name', ignoreRecord: true)
                                ->disabled(fn (?Role $record) => $record && in_array($record->name, RolePolicy::PROTECTED_ROLES, true)),

                            TextInput::make('guard_name')
                                ->label('Authentication Guard')
                                ->default('web')
                                ->readOnly(),
                        ]),
                    ]),

                Section::make('Granular Access Control & Permissions')
                    ->description('Select the permissions allowed for users assigned to this role. You can toggle all permissions per module with one click.')
                    ->schema($moduleSections),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Role Name')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Super Administrator' => 'danger',
                        'Department HOD' => 'warning',
                        'IT Support Technician' => 'info',
                        'Department Employee / Complainant' => 'success',
                        default => 'primary',
                    }),

                TextColumn::make('users_count')
                    ->label('Assigned Users')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('permissions_count')
                    ->label('Assigned Permissions')
                    ->counts('permissions')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('guard_name')
                    ->label('Guard')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Role $record): bool => ! in_array($record->name, RolePolicy::PROTECTED_ROLES, true)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
