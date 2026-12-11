<?php

namespace App\Filament\Resources\EmailOtps;

use App\Filament\Resources\EmailOtps\Pages\ListEmailOtps;
use App\Models\EmailOtp;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EmailOtpResource extends Resource
{
    protected static ?string $model = EmailOtp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static UnitEnum|string|null $navigationGroup = 'Security & Audit';

    protected static ?string $navigationLabel = 'Verification Codes (OTP)';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('is_used', false)
            ->where('expires_at', '>=', now());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->label('Target Email')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),
                TextColumn::make('otp')
                    ->label('Active Verification Code')
                    ->badge()
                    ->color('success')
                    ->copyable()
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'registration' => 'primary',
                        'password_reset' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', (string) $state)))
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Expires At')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Generated At')
                    ->dateTime('d M Y, h:i:s A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('purpose')
                    ->options([
                        'registration' => 'Registration',
                        'password_reset' => 'Password Reset',
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailOtps::route('/'),
        ];
    }
}
