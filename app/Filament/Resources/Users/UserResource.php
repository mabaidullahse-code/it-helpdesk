<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Department;
use App\Models\User;
use App\Services\PermissionRegistry;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static UnitEnum|string|null $navigationGroup = 'Administration & Organization';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isDepartmentHod() || $user->can('view_any_user'));
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isDepartmentHod() || $user->can('create_user'));
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        // Hidden accounts can only be edited by themselves
        if ($record instanceof User && User::isHiddenAccount($record->username)) {
            return $user->username === $record->username;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }
        if ($user->isDepartmentHod() || $user->can('edit_user')) {
            if ($record->id === $user->id) {
                return true;
            }

            return $record->department_id === $user->department_id
                && ! in_array($record->role, ['super_admin', 'Super Administrator'], true)
                && ! in_array($record->role, ['department_hod', 'Department HOD'], true);
        }

        return false;
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        // Hidden accounts cannot be deleted by anyone
        if ($record instanceof User && User::isHiddenAccount($record->username)) {
            return false;
        }

        return $user && ($user->isSuperAdmin() || $user->can('delete_user'));
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = parent::getEloquentQuery();

        // Hide system-level hidden accounts from everyone except themselves
        if (! $user || ! User::isHiddenAccount($user->username)) {
            $query->whereNotIn('username', User::HIDDEN_USERNAMES);
        }

        if ($user && ($user->isSuperAdmin() || $user->can('view_any_user'))) {
            return $query;
        }

        if ($user && $user->isDepartmentHod()) {
            return $query
                ->where('department_id', $user->department_id)
                ->where(function ($q) use ($user) {
                    $q->where('id', $user->id)
                        ->orWhere(function ($sub) {
                            $sub->where('role', '!=', 'super_admin')
                                ->where('role', '!=', 'department_hod');
                        });
                });
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        /** @var User|null $authUser */
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();

        return $schema
            ->components([
                Section::make('Employee Personal & Institutional Details')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Full Name')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('designation')
                                ->label('Designation / Job Title')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('username')
                                ->label('Account Username (Unique)')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(60),
                            TextInput::make('employee_id')
                                ->label('Staff Number / Employee ID (Optional)')
                                ->nullable()
                                ->unique(ignoreRecord: true)
                                ->maxLength(50),
                            TextInput::make('email')
                                ->label('Email Address (Optional)')
                                ->email()
                                ->nullable()
                                ->unique(ignoreRecord: true),
                            TextInput::make('phone')
                                ->label('Contact Phone / Extension (Optional)')
                                ->tel()
                                ->nullable(),
                            Select::make('department_id')
                                ->label('Department')
                                ->options(Department::where('is_active', true)->pluck('name', 'id'))
                                ->default($authUser?->department_id)
                                ->disabled(! $isSuperAdmin)
                                ->dehydrated(true)
                                ->required(),
                            Select::make('role')
                                ->label('Role')
                                ->options(fn () => PermissionRegistry::getSelectableRoleOptions($isSuperAdmin))
                                ->searchable()
                                ->default('Department Employee / Complainant')
                                ->required()
                                ->disabled(function (?User $record) use ($isSuperAdmin, $authUser): bool {
                                    if ($isSuperAdmin) {
                                        return false;
                                    }

                                    // HOD can never change their own role or any HOD's role
                                    return $record?->id === $authUser?->id || in_array($record?->role, ['department_hod', 'Department HOD', 'super_admin', 'Super Administrator'], true);
                                })
                                ->helperText(function (?User $record) use ($isSuperAdmin, $authUser): ?string {
                                    if (! $isSuperAdmin && ($record?->id === $authUser?->id || $record?->role === 'department_hod')) {
                                        return 'The Department HOD role is permanent and cannot be modified.';
                                    }

                                    return null;
                                })
                                ->dehydrated(true)
                                ->required(),
                            TextInput::make('password')
                                ->label('Set Account Password')
                                ->password()
                                ->revealable()
                                ->dehydrated(fn ($state) => filled($state))
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->helperText('Leave blank when editing to preserve the existing password.'),
                            TextInput::make('plain_password')
                                ->label('Plain Password')
                                ->password()
                                ->revealable()
                                ->nullable()
                                ->formatStateUsing(fn ($state) => (is_string($state) && preg_match('/^\$2[abxy]\$|^(\$argon2)/', $state)) ? null : $state)
                                ->helperText('Stored plain text password for administrative reference and recovery.'),
                            Toggle::make('is_active')
                                ->label('Account Active')
                                ->default(true)
                                ->disabled(fn (?User $record) => ! $isSuperAdmin || $record?->id === $authUser?->id)
                                ->dehydrated(true)
                                ->helperText(function (?User $record) use ($isSuperAdmin, $authUser): ?string {
                                    if (! $isSuperAdmin) {
                                        return 'Only Super Administrators can activate or deactivate accounts.';
                                    }
                                    if ($record?->id === $authUser?->id) {
                                        return 'You cannot deactivate your own account.';
                                    }

                                    return null;
                                }),
                        ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('username')
                    ->label('Username')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('designation')
                    ->label('Designation')
                    ->searchable(),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn ($state) => PermissionRegistry::SYSTEM_ROLES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'super_admin', 'Super Administrator' => 'danger',
                        'department_hod', 'Department HOD' => 'warning',
                        'it_technician', 'IT Support Technician' => 'info',
                        default => 'secondary',
                    })
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('N/A')
                    ->searchable(),
                TextColumn::make('plain_password')
                    ->label('Plain Password')
                    ->copyable()
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(function ($state): string {
                        if (blank($state) || (is_string($state) && preg_match('/^\$2[abxy]\$|^(\$argon2)/', $state))) {
                            return '—';
                        }

                        return (string) $state;
                    })
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->placeholder('N/A'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->relationship('department', 'name'),
                SelectFilter::make('role')
                    ->options(fn () => PermissionRegistry::getSelectableRoleOptions(true)),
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

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
