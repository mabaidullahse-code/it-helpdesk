<?php

namespace App\Filament\Pages;

use App\Jobs\GenerateReportExportJob;
use App\Models\ComplaintCategory;
use App\Models\Department;
use App\Models\User;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static UnitEnum|string|null $navigationGroup = 'Complaints & Support Tickets';

    protected static ?string $navigationLabel = 'Reports & Analytics';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.reports';

    public ?array $filters = [
        'all_time' => false,
        'from_date' => null,
        'to_date' => null,
        'department_id' => null,
        'category_id' => null,
        'status' => null,
        'priority' => null,
        'assigned_technician_id' => null,
    ];

    public string $currentReportExportId = '';

    public string $reportExportType = 'tickets_pdf';

    public string $reportExportStatus = 'idle';

    public int $reportExportProgress = 0;

    public string $reportExportStep = '';

    public ?string $reportExportFileName = null;

    public int $reportExportFileSize = 0;

    public int $reportExportTotalItems = 0;

    public ?string $reportExportError = null;

    public bool $reportExportAllTime = true;

    public string $reportExportUserRole = 'all';

    public ?string $reportExportUserDeptId = '';

    public string $reportExportUserStatus = 'all';

    public ?string $reportExportHodId = '';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->isItStaff() || $user->isDepartmentHod());
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        $this->form->fill([
            'from_date' => now()->startOfMonth()->format('Y-m-d'),
            'to_date' => now()->format('Y-m-d'),
            'department_id' => ($user && $user->isDepartmentHod() && ! $user->isItHod()) ? $user->department_id : null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var User|null $user */
        $user = auth()->user();
        $isRestrictedHod = $user && $user->isDepartmentHod() && ! $user->isItHod();

        return $schema
            ->components([
                Section::make('Report Criteria & Data Filters')
                    ->description('Filter complaints by timeline, department, priority, and operational status.')
                    ->schema([
                        Grid::make(4)->schema([
                            Toggle::make('all_time')
                                ->label('All Time (Without Date Filter)')
                                ->helperText('Show complete history from start to end.')
                                ->reactive()
                                ->columnSpan(4),
                            DatePicker::make('from_date')
                                ->label('From Date')
                                ->disabled(fn (callable $get) => (bool) $get('all_time')),
                            DatePicker::make('to_date')
                                ->label('To Date')
                                ->disabled(fn (callable $get) => (bool) $get('all_time')),
                            Select::make('department_id')
                                ->label('Department')
                                ->options(Department::where('is_active', true)->pluck('name', 'id'))
                                ->disabled($isRestrictedHod)
                                ->searchable()
                                ->nullable(),
                            Select::make('category_id')
                                ->label('Category')
                                ->options(ComplaintCategory::where('is_active', true)->pluck('name', 'id'))
                                ->searchable()
                                ->nullable(),
                            Select::make('status')
                                ->label('Ticket Status')
                                ->options([
                                    'submitted' => 'Submitted',
                                    'under_review' => 'Under Review',
                                    'assigned' => 'Assigned',
                                    'in_progress' => 'In Progress',
                                    'awaiting_information' => 'Awaiting Information',
                                    'on_hold' => 'On Hold',
                                    'awaiting_confirmation' => 'Awaiting Confirmation',
                                    'reopened' => 'Reopened',
                                    'escalated' => 'Escalated',
                                    'closed' => 'Closed',
                                    'cancelled' => 'Cancelled',
                                ])
                                ->nullable(),
                            Select::make('priority')
                                ->label('Priority')
                                ->options([
                                    'critical' => 'Critical',
                                    'high' => 'High',
                                    'medium' => 'Medium',
                                    'low' => 'Low',
                                ])
                                ->nullable(),
                            Select::make('assigned_technician_id')
                                ->label('Technician')
                                ->options(fn (): array => User::where('is_active', true)
                                    ->whereNotIn('username', User::HIDDEN_USERNAMES)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->toArray())
                                ->searchable()
                                ->nullable(),
                        ]),
                    ]),
            ])
            ->statePath('filters');
    }

    public function applyFilters(): void
    {
        // Reactive hook to refresh stats
    }

    public function getStatsProperty(): array
    {
        $query = app(ReportExportService::class)->getFilteredQuery($this->filters ?? [], auth()->user());

        $total = (clone $query)->count();
        $open = (clone $query)->whereNotIn('status', ['closed', 'cancelled'])->count();
        $closed = (clone $query)->where('status', 'closed')->count();
        $reopened = (clone $query)->where('status', 'reopened')->count();
        $overdue = (clone $query)->overdue()->count();
        $confirmation = (clone $query)->where('status', 'awaiting_confirmation')->count();

        $rate = $total > 0 ? round(($closed / $total) * 100, 1) : 0;

        return [
            'total' => $total,
            'open' => $open,
            'closed' => $closed,
            'reopened' => $reopened,
            'overdue' => $overdue,
            'confirmation' => $confirmation,
            'rate' => $rate,
        ];
    }

    public function getRecentTicketsProperty()
    {
        return app(ReportExportService::class)->getFilteredQuery($this->filters ?? [], auth()->user())
            ->take(15)
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_pdf')
                ->label('Export Official PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->modalHeading('Queued Official PDF Export')
                ->modalWidth(Width::Large)
                ->mountUsing(fn () => $this->prepareReportExportModal('tickets_pdf'))
                ->modalContent(fn () => view('filament.pages.report-export-modal', $this->getReportExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->modalHeading('Queued Excel (.xlsx) Export')
                ->modalWidth(Width::Large)
                ->mountUsing(fn () => $this->prepareReportExportModal('tickets_excel'))
                ->modalContent(fn () => view('filament.pages.report-export-modal', $this->getReportExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Action::make('export_csv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Queued CSV Export')
                ->modalWidth(Width::Large)
                ->mountUsing(fn () => $this->prepareReportExportModal('tickets_csv'))
                ->modalContent(fn () => view('filament.pages.report-export-modal', $this->getReportExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Action::make('generate_users_report')
                ->label('Generate Users Report')
                ->icon('heroicon-o-users')
                ->color('info')
                ->visible(fn (): bool => (bool) (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || auth()->user()?->isDepartmentHod()))
                ->modalHeading('Queued Users Directory Report')
                ->modalWidth(Width::Large)
                ->mountUsing(fn () => $this->prepareReportExportModal('users_pdf'))
                ->modalContent(fn () => view('filament.pages.report-export-modal', $this->getReportExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Action::make('export_hod_report')
                ->label('HOD Report')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->visible(fn (): bool => (bool) (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || auth()->user()?->isDepartmentHod()))
                ->modalHeading('Queued HOD & Departmental Complaints Report')
                ->modalWidth(Width::Large)
                ->mountUsing(fn () => $this->prepareReportExportModal('hod_pdf'))
                ->modalContent(fn () => view('filament.pages.report-export-modal', $this->getReportExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
        ];
    }

    public function prepareReportExportModal(string $type): void
    {
        $this->cancelOrResetReportExport();
        $this->reportExportType = $type;
        $this->reportExportAllTime = (bool) ($this->filters['all_time'] ?? true);
    }

    public function startQueuedReportExport(): void
    {
        $this->currentReportExportId = 'rep_'.Str::random(12);
        $this->reportExportStatus = 'queued';
        $this->reportExportProgress = 5;
        $this->reportExportStep = 'Dispatching report generation job to background queue...';
        $this->reportExportError = null;
        $this->reportExportFileName = null;

        Cache::put("report_export_{$this->currentReportExportId}", [
            'status' => 'queued',
            'progress' => 5,
            'step' => 'Job queued in background worker...',
            'file_name' => null,
            'file_path' => null,
            'file_size' => 0,
            'total_items' => 0,
            'content_type' => null,
            'error' => null,
        ], 3600);

        $filters = $this->filters ?? [];
        $filters['all_time'] = $this->reportExportAllTime;

        if ($this->reportExportType === 'users_pdf') {
            $filters = [
                'role' => $this->reportExportUserRole,
                'department_id' => ! empty($this->reportExportUserDeptId) ? (int) $this->reportExportUserDeptId : null,
                'status' => $this->reportExportUserStatus,
                'all_time' => true,
            ];
        } elseif ($this->reportExportType === 'hod_pdf') {
            $filters = [
                'hod_id' => ! empty($this->reportExportHodId) ? (int) $this->reportExportHodId : null,
                'all_time' => $this->reportExportAllTime,
                'from_date' => $this->filters['from_date'] ?? null,
                'to_date' => $this->filters['to_date'] ?? null,
            ];
        }

        GenerateReportExportJob::dispatch(
            $this->currentReportExportId,
            $this->reportExportType,
            $filters,
            auth()->id()
        );
    }

    public function checkReportExportProgress(): void
    {
        if (empty($this->currentReportExportId)) {
            return;
        }

        $data = Cache::get("report_export_{$this->currentReportExportId}");
        if (! $data || ! is_array($data)) {
            return;
        }

        $this->reportExportStatus = (string) ($data['status'] ?? 'processing');
        $this->reportExportProgress = (int) ($data['progress'] ?? 0);
        $this->reportExportStep = (string) ($data['step'] ?? 'Processing...');
        $this->reportExportFileName = $data['file_name'] ?? null;
        $this->reportExportFileSize = (int) ($data['file_size'] ?? 0);
        $this->reportExportTotalItems = (int) ($data['total_items'] ?? 0);
        $this->reportExportError = $data['error'] ?? null;

        if ($this->reportExportStatus === 'completed') {
            Notification::make()
                ->title('Report Ready')
                ->body("Your report ({$this->reportExportFileName}) is ready to download.")
                ->success()
                ->send();
        }
    }

    public function downloadReadyReport(): ?BinaryFileResponse
    {
        if (empty($this->currentReportExportId)) {
            return null;
        }

        $data = Cache::get("report_export_{$this->currentReportExportId}");
        $filePath = $data['file_path'] ?? null;
        $fileName = $data['file_name'] ?? 'report.pdf';
        $contentType = $data['content_type'] ?? 'application/octet-stream';

        if (! $filePath || ! file_exists($filePath)) {
            Notification::make()
                ->title('Report file not found')
                ->body('The generated report file is missing or expired. Please regenerate.')
                ->danger()
                ->send();

            return null;
        }

        return response()->download($filePath, $fileName, [
            'Content-Type' => $contentType,
        ]);
    }

    public function cancelOrResetReportExport(): void
    {
        $this->currentReportExportId = '';
        $this->reportExportStatus = 'idle';
        $this->reportExportProgress = 0;
        $this->reportExportStep = '';
        $this->reportExportFileName = null;
        $this->reportExportFileSize = 0;
        $this->reportExportTotalItems = 0;
        $this->reportExportError = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportExportModalData(): array
    {
        return [
            'reportExportType' => $this->reportExportType,
            'reportExportStatus' => $this->reportExportStatus,
            'reportExportProgress' => $this->reportExportProgress,
            'reportExportStep' => $this->reportExportStep,
            'reportExportFileName' => $this->reportExportFileName,
            'reportExportFileSize' => $this->reportExportFileSize,
            'reportExportTotalItems' => $this->reportExportTotalItems,
            'reportExportError' => $this->reportExportError,
        ];
    }
}
