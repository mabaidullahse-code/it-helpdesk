<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Department;
use App\Models\User;
use App\Services\ReportExportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_users_report')
                ->label('Generate Users Report')
                ->icon('heroicon-o-document-arrow-down')
                ->color('info')
                ->visible(fn (): bool => (bool) (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || auth()->user()?->isDepartmentHod()))
                ->form(function (): array {
                    /** @var User|null $user */
                    $user = auth()->user();
                    $isRestrictedHod = $user && $user->isDepartmentHod() && ! $user->isItHod() && ! $user->isSuperAdmin();

                    $roleOptions = [
                        'all' => 'All Roles',
                        'department_hod' => 'HOD (Department / IT HOD)',
                        'it_technician' => 'IT Support Technician',
                        'employee' => 'Department Employee / Complainant',
                    ];

                    if ($user?->isSuperAdmin()) {
                        $roleOptions['super_admin'] = 'Super Administrator';
                    }

                    return [
                        Select::make('role')
                            ->label('Filter by Role')
                            ->options($roleOptions)
                            ->default('all')
                            ->required(),
                        Select::make('department_id')
                            ->label('Department')
                            ->options(Department::where('is_active', true)->pluck('name', 'id'))
                            ->default($isRestrictedHod ? $user->department_id : null)
                            ->disabled($isRestrictedHod)
                            ->searchable()
                            ->nullable(),
                        Select::make('status')
                            ->label('Account Status')
                            ->options([
                                'all' => 'All Accounts',
                                'active' => 'Active Only',
                                'inactive' => 'Inactive Only',
                            ])
                            ->default('all')
                            ->required(),
                    ];
                })
                ->action(function (array $data) {
                    return app(ReportExportService::class)->exportUsersPdf($data, auth()->user());
                }),

            Action::make('export_hod_report')
                ->label('HOD Report')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->visible(fn (): bool => (bool) (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || auth()->user()?->isDepartmentHod()))
                ->form(function (): array {
                    /** @var User|null $user */
                    $user = auth()->user();
                    if (! ($user?->isSuperAdmin() || $user?->isItHod())) {
                        return [];
                    }

                    $hodOptions = User::query()
                        ->with('department')
                        ->whereNotIn('username', User::HIDDEN_USERNAMES)
                        ->where(fn ($q) => $q->whereIn('role', ['department_hod', 'Department HOD'])->orWhereHas('roles', fn ($rq) => $rq->whereIn('name', ['department_hod', 'Department HOD'])))
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (User $h) => [$h->id => "{$h->name} (".($h->department?->name ?? 'No Department').')'])
                        ->toArray();

                    return [
                        Select::make('hod_id')
                            ->label('Select HOD Report Scope')
                            ->options(['' => 'All HODs (Complete Organization-Wide Report)'] + $hodOptions)
                            ->default('')
                            ->searchable(),
                    ];
                })
                ->action(function (array $data) {
                    return app(ReportExportService::class)->exportHodReportPdf(auth()->user(), [
                        'hod_id' => ! empty($data['hod_id']) ? (int) $data['hod_id'] : null,
                        'all_time' => true,
                    ]);
                }),

            CreateAction::make()
                ->visible(fn (): bool => static::getResource()::canCreate()),
        ];
    }
}
