<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetReportService
{
    /**
     * Generate and stream a comprehensive, beautifully styled Asset Inventory PDF Report.
     */
    public function exportPdf(?int $departmentId = null, ?User $user = null): StreamedResponse
    {
        $user = $user ?: auth()->user();

        // 1. Base Query with relations
        $query = Asset::with(['department'])
            ->orderBy('department_id')
            ->orderBy('item')
            ->orderBy('asset_tag');

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        } elseif ($user && $user->isDepartmentHod() && ! $user->isSuperAdmin() && ! $user->isItStaff() && ! $user->isItHod()) {
            $query->where('department_id', $user->department_id);
            $departmentId = $user->department_id;
        }

        $assets = $query->get();

        // 2. Executive Summary Metrics
        $totalItems = $assets->count();

        $selectedDepartment = $departmentId ? Department::find($departmentId) : null;

        // Group by Department
        $departmentsData = [];
        $unassignedAssets = [];

        foreach ($assets as $asset) {
            $deptName = $asset->department ? $asset->department->name : 'Unassigned / Central Pool';
            $deptId = $asset->department_id ?: 0;

            if (! isset($departmentsData[$deptId])) {
                $departmentsData[$deptId] = [
                    'id' => $deptId,
                    'name' => $deptName,
                    'code' => $asset->department->code ?? 'N/A',
                    'location' => $asset->department->location ?? null,
                    'total_count' => 0,
                    'items_summary' => [],
                    'assets' => [],
                ];
            }

            $departmentsData[$deptId]['total_count']++;
            $itemType = trim($asset->item ?: 'Other Device');
            $departmentsData[$deptId]['items_summary'][$itemType] = ($departmentsData[$deptId]['items_summary'][$itemType] ?? 0) + 1;
            $departmentsData[$deptId]['assets'][] = $asset;
        }

        // Sort departments by total items descending
        uasort($departmentsData, fn ($a, $b) => $b['total_count'] <=> $a['total_count']);

        // 3. Global Item Category Breakdown (Desktop, Laptop, Printer, etc.)
        $itemCategoryCounts = [];
        foreach ($assets as $asset) {
            $cat = trim($asset->item ?: 'Unspecified Item');
            $itemCategoryCounts[$cat] = ($itemCategoryCounts[$cat] ?? 0) + 1;
        }
        arsort($itemCategoryCounts);

        // 4. Makes / Brands Breakdown
        $makeCounts = [];
        foreach ($assets as $asset) {
            $make = trim($asset->make ?: 'Unspecified');
            if ($make !== '' && $make !== 'Unspecified') {
                $makeCounts[$make] = ($makeCounts[$make] ?? 0) + 1;
            }
        }
        arsort($makeCounts);

        // 5. Hardware Maintenance / Status breakdown
        $withRepairsCount = $assets->filter(fn ($a) => ! empty($a->repair_history) || ! empty($a->repair_date))->count();

        // Logo Base64
        $logoPath = public_path('images/uhs-brand-logo.png');
        if (! file_exists($logoPath)) {
            $logoPath = public_path('images/uhs-logo.png');
        }
        $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;

        $generatedAt = now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT';
        $reportId = 'UHS-AIR-'.now()->format('Ymd-His');

        $pdf = Pdf::loadView('reports.assets-inventory-pdf', [
            'assets' => $assets,
            'departmentsData' => $departmentsData,
            'itemCategoryCounts' => $itemCategoryCounts,
            'makeCounts' => $makeCounts,
            'totalItems' => $totalItems,
            'departmentsCount' => count($departmentsData),
            'withRepairsCount' => $withRepairsCount,
            'selectedDepartment' => $selectedDepartment,
            'generatedAt' => $generatedAt,
            'generatedBy' => $user ? ($user->name.($user->designation ? " ({$user->designation})" : '')) : 'System Administrator',
            'reportId' => $reportId,
            'logoBase64' => $logoBase64,
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = 'uhs-assets-inventory-'.($selectedDepartment ? str($selectedDepartment->name)->slug().'-' : 'all-depts-').now()->format('Y-m-d').'.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $fileName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
