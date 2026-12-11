<?php

namespace App\Filament\Resources\EmailNotificationLogs;

use App\Filament\Resources\EmailNotificationLogs\Pages\ListEmailNotificationLogs;
use App\Models\EmailNotificationLog;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EmailNotificationLogResource extends Resource
{
    protected static ?string $model = EmailNotificationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static UnitEnum|string|null $navigationGroup = 'Security & Audit';

    protected static ?string $navigationLabel = 'Email Notification Logs';

    protected static ?int $navigationSort = 4;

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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('recipient_email')
                    ->label('Recipient Email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('recipient_name')
                    ->label('Recipient')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('subject')
                    ->label('Subject')
                    ->searchable()
                    ->limit(45),
                TextColumn::make('event_type')
                    ->label('Event')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', (string) $state)))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst((string) $state))
                    ->sortable(),
                TextColumn::make('ticket.tracking_id')
                    ->label('Ticket')
                    ->placeholder('N/A')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->label('Logged At')
                    ->dateTime('d M Y, h:i:s A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                        'queued' => 'Queued',
                    ]),
                SelectFilter::make('event_type')
                    ->options([
                        'submitted' => 'Submitted',
                        'assigned' => 'Assigned',
                        'work_started' => 'Work Started',
                        'completed' => 'Completed',
                        'closed' => 'Closed',
                        'comment_added' => 'Comment Added',
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailNotificationLogs::route('/'),
        ];
    }
}
