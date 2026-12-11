<?php

namespace App\Filament\Resources\Assets\Widgets;

use App\Models\Asset;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssetStatsOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = Asset::query();
        if ($user && $user->isDepartmentHod() && ! $user->isSuperAdmin() && ! $user->isItStaff() && ! $user->isItHod()) {
            $query->where('department_id', $user->department_id);
        }

        $totalAssets = (clone $query)->count();

        $deptCount = (clone $query)
            ->whereNotNull('department_id')
            ->distinct('department_id')
            ->count('department_id');

        $desktopCount = (clone $query)
            ->where(function ($q) {
                $q->where('item', 'like', '%desktop%')
                    ->orWhere('item', 'like', '%computer%')
                    ->orWhere('asset_type', 'like', '%computer%')
                    ->orWhere('asset_type', 'like', '%desktop%');
            })
            ->count();

        $laptopCount = (clone $query)
            ->where(function ($q) {
                $q->where('item', 'like', '%laptop%')
                    ->orWhere('asset_type', 'like', '%laptop%');
            })
            ->count();

        $printerCount = (clone $query)
            ->where(function ($q) {
                $q->where('item', 'like', '%print%')
                    ->orWhere('item', 'like', '%scanner%')
                    ->orWhere('item', 'like', '%photocopier%')
                    ->orWhere('asset_type', 'like', '%print%');
            })
            ->count();

        $percentage = $totalAssets > 0 ? round(($desktopCount / $totalAssets) * 100, 1) : 0;

        return [
            Stat::make('Total Hardware Items', number_format($totalAssets))
                ->description('Total university inventory registered')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary'),

            Stat::make('Departments Allocated', number_format($deptCount))
                ->description('Departments with equipment allocated')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('success'),

            Stat::make('Desktops & Workstations', number_format($desktopCount))
                ->description("{$percentage}% of total campus computing fleet")
                ->descriptionIcon('heroicon-m-tv')
                ->color('info'),

            Stat::make('Laptops & Printers', number_format($laptopCount + $printerCount))
                ->description("{$laptopCount} Laptops • {$printerCount} Printers / Copiers")
                ->descriptionIcon('heroicon-m-printer')
                ->color('warning'),
        ];
    }
}
