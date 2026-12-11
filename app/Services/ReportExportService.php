<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    /**
     * Build filtered ticket query based on filters and user authorization.
     */
    public function getFilteredQuery(array $filters, User $user): Builder
    {
        $query = Ticket::query()->with(['department', 'category', 'complainant', 'assignedTechnician', 'activeAssignments.technician']);

        // Enforce user authorization scope
        $query->accessibleBy($user);

        // Apply filters (skip date bounds when all_time is enabled)
        $allTime = ! empty($filters['all_time']);

        if (! $allTime && ! empty($filters['from_date'])) {
            $query->whereDate('submitted_at', '>=', $filters['from_date']);
        }

        if (! $allTime && ! empty($filters['to_date'])) {
            $query->whereDate('submitted_at', '<=', $filters['to_date']);
        }

        if (! empty($filters['department_id'])) {
            // If user is departmental HOD, restrict to their department only
            if ($user->isDepartmentHod() && ! $user->isItHod()) {
                $query->where('department_id', $user->department_id);
            } else {
                $query->where('department_id', $filters['department_id']);
            }
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['assigned_technician_id'])) {
            $techId = $filters['assigned_technician_id'];
            $query->where(function (Builder $q) use ($techId) {
                $q->where('assigned_technician_id', $techId)
                    ->orWhereHas('activeAssignments', fn (Builder $aq) => $aq->where('assigned_to_user_id', $techId));
            });
        }

        return $query->latest('submitted_at');
    }

    /**
     * Format solving duration for a complaint from submission to completion/closure.
     */
    public function getSolvingDuration(Ticket $ticket): string
    {
        if (! $ticket->submitted_at) {
            return 'N/A';
        }

        $endTime = $ticket->completed_at ?? $ticket->confirmed_resolved_at ?? $ticket->closed_at;

        if ($endTime) {
            $totalMinutes = (int) $ticket->submitted_at->diffInMinutes($endTime);
            if ($totalMinutes < 1) {
                return '< 1 min';
            }

            return $ticket->submitted_at->diffForHumans($endTime, [
                'parts' => 2,
                'short' => true,
                'syntax' => CarbonInterface::DIFF_ABSOLUTE,
            ]);
        }

        if (in_array($ticket->status, ['closed', 'cancelled'], true)) {
            return 'Closed';
        }

        return 'In Progress ('.$ticket->submitted_at->diffForHumans(now(), [
            'parts' => 2,
            'short' => true,
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
        ]).' elapsed)';
    }

    /**
     * Format all assigned user names for a complaint.
     */
    public function getAssignedUsersLabel(Ticket $ticket): string
    {
        $names = $ticket->assigned_technicians_names;

        return $names !== '' ? $names : ($ticket->assignedTechnician?->name ?? 'Unassigned');
    }

    /**
     * Export to CSV streamed response.
     */
    public function exportCsv(array $filters, User $user): StreamedResponse
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="it-helpdesk-report-'.now()->format('Y-m-d').'.csv"',
        ];

        return response()->stream(function () use ($tickets) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Tracking ID',
                'Title',
                'Department',
                'Category',
                'Priority',
                'Status',
                'Complainant',
                'Assigned Users',
                'Complaint Time (PKT)',
                'Assigned At (PKT)',
                'Processed At (PKT)',
                'Completed At (PKT)',
                'Duration of Solving',
                'Final Result / Resolution Summary',
                'SLA Resolution Breached',
            ]);

            foreach ($tickets as $ticket) {
                fputcsv($file, [
                    $ticket->tracking_id,
                    $ticket->title,
                    $ticket->department?->name ?? 'N/A',
                    $ticket->category?->name ?? 'N/A',
                    ucfirst($ticket->priority),
                    ucwords(str_replace('_', ' ', $ticket->status)),
                    $ticket->complainant?->name ?? 'N/A',
                    $this->getAssignedUsersLabel($ticket),
                    $ticket->submitted_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? '',
                    $ticket->assigned_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Not Assigned',
                    $ticket->work_started_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Pending Start',
                    $ticket->completed_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? ($ticket->confirmed_resolved_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'In Progress'),
                    $this->getSolvingDuration($ticket),
                    $ticket->resolution_summary ?? ($ticket->status === 'closed' ? 'Confirmed Resolved' : 'Pending Resolution'),
                    $ticket->is_sla_resolution_breached ? 'Yes' : 'No',
                ]);
            }

            fclose($file);
        }, 200, $headers);
    }

    /**
     * Export to Excel (.xlsx) file.
     */
    public function exportExcel(array $filters, User $user): StreamedResponse
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('IT Complaints Report');

        // Header row
        $headers = [
            'A1' => 'Tracking ID',
            'B1' => 'Title',
            'C1' => 'Department',
            'D1' => 'Category',
            'E1' => 'Priority',
            'F1' => 'Status',
            'G1' => 'Complainant',
            'H1' => 'Assigned Users',
            'I1' => 'Complaint Time (PKT)',
            'J1' => 'Assigned At (PKT)',
            'K1' => 'Processed At (PKT)',
            'L1' => 'Completed At (PKT)',
            'M1' => 'Duration of Solving',
            'N1' => 'Final Result / Resolution Summary',
            'O1' => 'SLA Breached',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Style headers
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:O1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($tickets as $ticket) {
            $sheet->setCellValue("A{$row}", $ticket->tracking_id);
            $sheet->setCellValue("B{$row}", $ticket->title);
            $sheet->setCellValue("C{$row}", $ticket->department?->name ?? 'N/A');
            $sheet->setCellValue("D{$row}", $ticket->category?->name ?? 'N/A');
            $sheet->setCellValue("E{$row}", ucfirst($ticket->priority));
            $sheet->setCellValue("F{$row}", ucwords(str_replace('_', ' ', $ticket->status)));
            $sheet->setCellValue("G{$row}", $ticket->complainant?->name ?? 'N/A');
            $sheet->setCellValue("H{$row}", $this->getAssignedUsersLabel($ticket));
            $sheet->setCellValue("I{$row}", $ticket->submitted_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? '');
            $sheet->setCellValue("J{$row}", $ticket->assigned_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Not Assigned');
            $sheet->setCellValue("K{$row}", $ticket->work_started_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Pending Start');
            $sheet->setCellValue("L{$row}", $ticket->completed_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? ($ticket->confirmed_resolved_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'In Progress'));
            $sheet->setCellValue("M{$row}", $this->getSolvingDuration($ticket));
            $sheet->setCellValue("N{$row}", $ticket->resolution_summary ?? ($ticket->status === 'closed' ? 'Confirmed Resolved' : 'Pending Resolution'));
            $sheet->setCellValue("O{$row}", $ticket->is_sla_resolution_breached ? 'Yes' : 'No');
            $row++;
        }

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'it-helpdesk-report-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export to PDF report.
     */
    public function exportPdf(array $filters, User $user): StreamedResponse
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();

        $pdf = Pdf::loadView('reports.tickets-pdf', [
            'tickets' => $tickets,
            'filters' => $filters,
            'user' => $user,
            'generatedAt' => now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT',
        ]);

        $pdf->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'it-helpdesk-report-'.now()->format('Y-m-d').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Export Users Directory Report to PDF (with HOD role filter & activity counts).
     */
    public function exportUsersPdf(array $filters, User $authUser): StreamedResponse
    {
        $query = User::query()
            ->with('department')
            ->withCount(['submittedTickets', 'assignedTickets'])
            ->whereNotIn('username', User::HIDDEN_USERNAMES)
            ->orderBy('name');

        if ($authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin()) {
            $query->where('department_id', $authUser->department_id);
        } elseif (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        $role = $filters['role'] ?? 'all';
        if ($role !== 'all' && $role !== '') {
            $roleAliases = match ($role) {
                'department_hod' => ['department_hod', 'Department HOD'],
                'it_technician' => ['it_technician', 'IT Support Technician'],
                'employee' => ['employee', 'Department Employee / Complainant', 'Department Employee'],
                'super_admin' => ['super_admin', 'Super Administrator'],
                default => [$role],
            };

            $query->where(function (Builder $q) use ($roleAliases) {
                $q->whereIn('role', $roleAliases)
                    ->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('name', $roleAliases));
            });
        }

        $status = $filters['status'] ?? 'all';
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->get();

        $roleLabel = match ($role) {
            'department_hod' => 'HOD (Department / IT HOD)',
            'it_technician' => 'IT Support Technician',
            'employee' => 'Department Employee / Complainant',
            'super_admin' => 'Super Administrator',
            default => 'All Roles',
        };

        $deptId = ($authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin())
            ? $authUser->department_id
            : ($filters['department_id'] ?? null);
        $departmentLabel = $deptId ? (Department::find($deptId)?->name ?? 'Selected Department') : 'Organization-Wide';

        $pdf = Pdf::loadView('reports.users-pdf', [
            'users' => $users,
            'authUser' => $authUser,
            'roleLabel' => $roleLabel,
            'departmentLabel' => $departmentLabel,
            'generatedAt' => now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT',
        ]);

        $pdf->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'users-report-'.now()->format('Y-m-d').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Export dedicated HOD Report (HOD Directory & Departmental Complaint Summary) to PDF.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportHodReportPdf(User $authUser, array $filters = []): StreamedResponse
    {
        $filePath = tempnam(sys_get_temp_dir(), 'hod_pdf_');
        $this->writeHodPdf($authUser, $filePath, $filters);

        return response()->streamDownload(function () use ($filePath) {
            if (file_exists($filePath)) {
                readfile($filePath);
                @unlink($filePath);
            }
        }, 'hod-report-'.now()->format('Y-m-d').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Generate any report type to a target file path (used by queued export jobs).
     *
     * @return array{total_items: int, content_type: string}
     */
    public function generateReportToFile(string $reportType, array $filters, User $user, string $filePath): array
    {
        return match ($reportType) {
            'tickets_csv' => [
                'total_items' => $this->writeTicketsCsv($filters, $user, $filePath),
                'content_type' => 'text/csv',
            ],
            'tickets_excel' => [
                'total_items' => $this->writeTicketsExcel($filters, $user, $filePath),
                'content_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'tickets_pdf' => [
                'total_items' => $this->writeTicketsPdf($filters, $user, $filePath),
                'content_type' => 'application/pdf',
            ],
            'users_pdf' => [
                'total_items' => $this->writeUsersPdf($filters, $user, $filePath),
                'content_type' => 'application/pdf',
            ],
            'hod_pdf' => [
                'total_items' => $this->writeHodPdf($user, $filePath, $filters),
                'content_type' => 'application/pdf',
            ],
            default => throw new \InvalidArgumentException("Unsupported report type: {$reportType}"),
        };
    }

    protected function writeTicketsCsv(array $filters, User $user, string $filePath): int
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();
        $file = fopen($filePath, 'w');
        fputcsv($file, [
            'Tracking ID',
            'Title',
            'Department',
            'Category',
            'Priority',
            'Status',
            'Complainant',
            'Assigned Users',
            'Complaint Time (PKT)',
            'Assigned At (PKT)',
            'Processed At (PKT)',
            'Completed At (PKT)',
            'Duration of Solving',
            'Final Result / Resolution Summary',
            'SLA Resolution Breached',
        ]);

        foreach ($tickets as $ticket) {
            fputcsv($file, [
                $ticket->tracking_id,
                $ticket->title,
                $ticket->department?->name ?? 'N/A',
                $ticket->category?->name ?? 'N/A',
                ucfirst($ticket->priority),
                ucwords(str_replace('_', ' ', $ticket->status)),
                $ticket->complainant?->name ?? 'N/A',
                $this->getAssignedUsersLabel($ticket),
                $ticket->submitted_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? '',
                $ticket->assigned_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Not Assigned',
                $ticket->work_started_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Pending Start',
                $ticket->completed_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? ($ticket->confirmed_resolved_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'In Progress'),
                $this->getSolvingDuration($ticket),
                $ticket->resolution_summary ?? ($ticket->status === 'closed' ? 'Confirmed Resolved' : 'Pending Resolution'),
                $ticket->is_sla_resolution_breached ? 'Yes' : 'No',
            ]);
        }

        fclose($file);

        return $tickets->count();
    }

    protected function writeTicketsExcel(array $filters, User $user, string $filePath): int
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('IT Complaints Report');

        $headers = [
            'A1' => 'Tracking ID',
            'B1' => 'Title',
            'C1' => 'Department',
            'D1' => 'Category',
            'E1' => 'Priority',
            'F1' => 'Status',
            'G1' => 'Complainant',
            'H1' => 'Assigned Users',
            'I1' => 'Complaint Time (PKT)',
            'J1' => 'Assigned At (PKT)',
            'K1' => 'Processed At (PKT)',
            'L1' => 'Completed At (PKT)',
            'M1' => 'Duration of Solving',
            'N1' => 'Final Result / Resolution Summary',
            'O1' => 'SLA Breached',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 2;
        foreach ($tickets as $ticket) {
            $sheet->setCellValue("A{$row}", $ticket->tracking_id);
            $sheet->setCellValue("B{$row}", $ticket->title);
            $sheet->setCellValue("C{$row}", $ticket->department?->name ?? 'N/A');
            $sheet->setCellValue("D{$row}", $ticket->category?->name ?? 'N/A');
            $sheet->setCellValue("E{$row}", ucfirst($ticket->priority));
            $sheet->setCellValue("F{$row}", ucwords(str_replace('_', ' ', $ticket->status)));
            $sheet->setCellValue("G{$row}", $ticket->complainant?->name ?? 'N/A');
            $sheet->setCellValue("H{$row}", $this->getAssignedUsersLabel($ticket));
            $sheet->setCellValue("I{$row}", $ticket->submitted_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? '');
            $sheet->setCellValue("J{$row}", $ticket->assigned_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Not Assigned');
            $sheet->setCellValue("K{$row}", $ticket->work_started_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'Pending Start');
            $sheet->setCellValue("L{$row}", $ticket->completed_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? ($ticket->confirmed_resolved_at?->timezone('Asia/Karachi')->format('d/m/Y h:i A') ?? 'In Progress'));
            $sheet->setCellValue("M{$row}", $this->getSolvingDuration($ticket));
            $sheet->setCellValue("N{$row}", $ticket->resolution_summary ?? ($ticket->status === 'closed' ? 'Confirmed Resolved' : 'Pending Resolution'));
            $sheet->setCellValue("O{$row}", $ticket->is_sla_resolution_breached ? 'Yes' : 'No');
            $row++;
        }

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $tickets->count();
    }

    protected function writeTicketsPdf(array $filters, User $user, string $filePath): int
    {
        $tickets = $this->getFilteredQuery($filters, $user)->get();

        $pdf = Pdf::loadView('reports.tickets-pdf', [
            'tickets' => $tickets,
            'filters' => $filters,
            'user' => $user,
            'generatedAt' => now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT',
        ]);

        $pdf->setPaper('a4', 'landscape');
        file_put_contents($filePath, $pdf->output());

        return $tickets->count();
    }

    protected function writeUsersPdf(array $filters, User $authUser, string $filePath): int
    {
        $query = User::query()
            ->with('department')
            ->withCount(['submittedTickets', 'assignedTickets'])
            ->whereNotIn('username', User::HIDDEN_USERNAMES)
            ->orderBy('name');

        if ($authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin()) {
            $query->where('department_id', $authUser->department_id);
        } elseif (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        $role = $filters['role'] ?? 'all';
        if ($role !== 'all' && $role !== '') {
            $roleAliases = match ($role) {
                'department_hod' => ['department_hod', 'Department HOD'],
                'it_technician' => ['it_technician', 'IT Support Technician'],
                'employee' => ['employee', 'Department Employee / Complainant', 'Department Employee'],
                'super_admin' => ['super_admin', 'Super Administrator'],
                default => [$role],
            };

            $query->where(function (Builder $q) use ($roleAliases) {
                $q->whereIn('role', $roleAliases)
                    ->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('name', $roleAliases));
            });
        }

        $status = $filters['status'] ?? 'all';
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->get();

        $roleLabel = match ($role) {
            'department_hod' => 'HOD (Department / IT HOD)',
            'it_technician' => 'IT Support Technician',
            'employee' => 'Department Employee / Complainant',
            'super_admin' => 'Super Administrator',
            default => 'All Roles',
        };

        $deptId = ($authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin())
            ? $authUser->department_id
            : ($filters['department_id'] ?? null);
        $departmentLabel = $deptId ? (Department::find($deptId)?->name ?? 'Selected Department') : 'Organization-Wide';

        $pdf = Pdf::loadView('reports.users-pdf', [
            'users' => $users,
            'authUser' => $authUser,
            'roleLabel' => $roleLabel,
            'departmentLabel' => $departmentLabel,
            'generatedAt' => now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT',
        ]);

        $pdf->setPaper('a4', 'landscape');
        file_put_contents($filePath, $pdf->output());

        return $users->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function writeHodPdf(User $authUser, string $filePath, array $filters = []): int
    {
        $query = User::query()
            ->with('department')
            ->whereNotIn('username', User::HIDDEN_USERNAMES)
            ->where(function (Builder $q) {
                $q->whereIn('role', ['department_hod', 'Department HOD'])
                    ->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('name', ['department_hod', 'Department HOD']));
            })
            ->orderBy('name');

        if ($authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin()) {
            $query->where('department_id', $authUser->department_id);
        } elseif (! empty($filters['hod_id'])) {
            $query->where('id', (int) $filters['hod_id']);
        }

        $hods = $query->get();
        $deptStats = [];
        $hodTickets = [];
        $totalDeptComplaints = 0;
        $totalDeptOpen = 0;
        $totalDeptClosed = 0;

        $allTime = ! array_key_exists('all_time', $filters) || ! empty($filters['all_time']);

        foreach ($hods as $hod) {
            $deptId = $hod->department_id;

            $ticketsQuery = Ticket::query()
                ->with(['department', 'category', 'complainant', 'assignedTechnician', 'activeAssignments.technician'])
                ->where(function (Builder $q) use ($hod, $deptId) {
                    if ($deptId) {
                        $q->where('department_id', $deptId)
                            ->orWhereHas('complainant', fn (Builder $cq) => $cq->where('department_id', $deptId));
                    }
                    $q->orWhere('complainant_id', $hod->id)
                        ->orWhere('assigned_technician_id', $hod->id)
                        ->orWhereHas('activeAssignments', fn (Builder $aq) => $aq->where('assigned_to_user_id', $hod->id));
                });

            if (! $allTime && ! empty($filters['from_date'])) {
                $ticketsQuery->whereDate('submitted_at', '>=', $filters['from_date']);
            }

            if (! $allTime && ! empty($filters['to_date'])) {
                $ticketsQuery->whereDate('submitted_at', '<=', $filters['to_date']);
            }

            $tickets = $ticketsQuery->latest('submitted_at')->get();

            $hodTickets[$hod->id] = $tickets;

            $total = $tickets->count();
            $open = $tickets->whereNotIn('status', ['closed', 'cancelled'])->count();
            $closed = $tickets->where('status', 'closed')->count();
            $overdue = $tickets->filter(fn (Ticket $t) => $t->isOpen() && $t->sla_resolution_deadline && now()->gt($t->sla_resolution_deadline))->count();

            $deptStats[$hod->id] = [
                'total' => $total,
                'open' => $open,
                'closed' => $closed,
                'overdue' => $overdue,
            ];

            $totalDeptComplaints += $total;
            $totalDeptOpen += $open;
            $totalDeptClosed += $closed;
        }

        $pdf = Pdf::loadView('reports.hod-report-pdf', [
            'hods' => $hods,
            'deptStats' => $deptStats,
            'hodTickets' => $hodTickets,
            'totalDeptComplaints' => $totalDeptComplaints,
            'totalDeptOpen' => $totalDeptOpen,
            'totalDeptClosed' => $totalDeptClosed,
            'authUser' => $authUser,
            'generatedAt' => now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT',
        ]);

        $pdf->setPaper('a4', 'landscape');
        file_put_contents($filePath, $pdf->output());

        return $totalDeptComplaints;
    }

    /**
     * Printable Individual Ticket Report.
     */
    public function generateTicketPdf(Ticket $ticket): StreamedResponse
    {
        $ticket->load(['department', 'category', 'subcategory', 'complainant', 'assignedTechnician', 'statusHistories.changedBy', 'comments.user', 'feedback']);

        $pdf = Pdf::loadView('reports.ticket-individual-pdf', [
            'ticket' => $ticket,
            'generatedAt' => now()->format('d M Y, h:i A'),
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "ticket-{$ticket->tracking_id}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
