<?php

namespace App\Filament\Resources\Assets\Widgets;

use App\Models\Department;
use App\Models\User;
use App\Services\AssetReportService;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class DepartmentAssetOverviewWidget extends TableWidget
{
    protected static ?string $heading = 'Department-wise Assets & Hardware Allocation';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = Department::query()
            ->where('is_active', true)
            ->withCount([
                'assets as total_items_count',
                'assets as desktops_count' => fn ($q) => $q->where(function ($sub) {
                    $sub->where('item', 'like', '%desktop%')
                        ->orWhere('item', 'like', '%computer%')
                        ->orWhere('asset_type', 'like', '%desktop%')
                        ->orWhere('asset_type', 'like', '%computer%');
                }),
                'assets as laptops_count' => fn ($q) => $q->where(function ($sub) {
                    $sub->where('item', 'like', '%laptop%')
                        ->orWhere('asset_type', 'like', '%laptop%');
                }),
                'assets as printers_count' => fn ($q) => $q->where(function ($sub) {
                    $sub->where('item', 'like', '%print%')
                        ->orWhere('item', 'like', '%scanner%')
                        ->orWhere('item', 'like', '%photocopier%')
                        ->orWhere('asset_type', 'like', '%print%');
                }),
            ])
            ->having('total_items_count', '>', 0)
            ->orderByDesc('total_items_count')
            ->orderBy('name');

        if ($user && $user->isDepartmentHod() && ! $user->isSuperAdmin() && ! $user->isItStaff() && ! $user->isItHod()) {
            $query->where('id', $user->department_id);
        }

        return $table
            ->query($query)
            ->heading('Department-wise Assets & Hardware Allocation')
            ->description('Summary of total hardware equipment, desktops, laptops, and printers allocated per university department.')
            ->columns([
                TextColumn::make('name')
                    ->label('Department')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Department $record): ?string => $record->code ? "Code: {$record->code}".($record->location ? " • {$record->location}" : '') : null),

                TextColumn::make('total_items_count')
                    ->label('Total Items')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('desktops_count')
                    ->label('Desktops')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('laptops_count')
                    ->label('Laptops')
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('printers_count')
                    ->label('Printers / Copiers')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('download_dept_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn (Department $record) => app(AssetReportService::class)->exportPdf($record->id)),
            ])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
