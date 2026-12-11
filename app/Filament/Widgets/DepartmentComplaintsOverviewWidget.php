<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class DepartmentComplaintsOverviewWidget extends TableWidget
{
    protected static ?string $heading = 'Department-wise Complaints Overview';

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = Department::query()
            ->where('is_active', true)
            ->withCount([
                'tickets as submitted_count' => fn ($q) => $q->whereIn('status', ['submitted', 'under_review']),
                'tickets as in_process_count' => fn ($q) => $q->whereIn('status', ['in_progress', 'assigned', 'reopened', 'awaiting_information', 'on_hold']),
                'tickets as resolved_count' => fn ($q) => $q->whereIn('status', ['closed', 'awaiting_confirmation']),
                'tickets as total_count',
            ])
            ->orderByDesc('total_count')
            ->orderBy('name');

        if ($user && $user->isDepartmentHod() && ! $user->isSuperAdmin() && ! $user->isItHod()) {
            $query->where('id', $user->department_id);
        }

        return $table
            ->heading('Department-wise Complaints Overview')
            ->description('Live breakdown of submitted, in-process, resolved, and overall total complaints by university department.')
            ->query($query)
            ->columns([
                TextColumn::make('name')
                    ->label('Department')
                    ->tooltip(fn (Department $record): ?string => $record->code ? "Code: {$record->code}".($record->location ? " • {$record->location}" : '') : null)
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('submitted_count')
                    ->label('Submitted')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->alignCenter()
                    ->summarize(
                        Sum::make()
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                                view('filament::components.badge', [
                                    'color' => 'info',
                                    'size' => 'md',
                                    'slot' => number_format((int) $state),
                                ])->render()
                            ))
                    ),

                TextColumn::make('in_process_count')
                    ->label('In Process')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->alignCenter()
                    ->summarize(
                        Sum::make()
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                                view('filament::components.badge', [
                                    'color' => 'warning',
                                    'size' => 'md',
                                    'slot' => number_format((int) $state),
                                ])->render()
                            ))
                    ),

                TextColumn::make('resolved_count')
                    ->label('Resolved')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->alignCenter()
                    ->summarize(
                        Sum::make()
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                                view('filament::components.badge', [
                                    'color' => 'success',
                                    'size' => 'md',
                                    'slot' => number_format((int) $state),
                                ])->render()
                            ))
                    ),

                TextColumn::make('total_count')
                    ->label('Total Overall')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->alignCenter()
                    ->summarize(
                        Sum::make()
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                                view('filament::components.badge', [
                                    'color' => 'primary',
                                    'size' => 'md',
                                    'slot' => number_format((int) $state),
                                ])->render()
                            ))
                    ),
            ])
            ->summaries(pageCondition: false, allTableCondition: true)
            ->filters([
                Filter::make('with_complaints')
                    ->label('Only Departments with Complaints')
                    ->default()
                    ->query(fn (Builder $query) => $query->whereHas('tickets')),
            ])
            ->actions([
                Action::make('view_tickets')
                    ->label('View')
                    ->tooltip('View Complaints')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Department $record): string => route('filament.admin.resources.tickets.index', ['tableFilters[department][value]' => $record->id])),
            ])
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50, 'all']);
    }
}
