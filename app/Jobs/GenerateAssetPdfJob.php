<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateAssetPdfJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 240;

    public function __construct(
        public string $exportId,
        public ?int $departmentId = null,
        public ?int $userId = null
    ) {}

    public function handle(): void
    {
        // 1. Initialized
        Cache::put("asset_pdf_{$this->exportId}", [
            'status' => 'processing',
            'progress' => 10,
            'step' => 'Querying university hardware inventory database...',
            'file_name' => null,
            'file_path' => null,
            'file_size' => 0,
            'error' => null,
        ], 3600);

        try {
            $user = $this->userId ? User::find($this->userId) : null;

            // 2. Fetch Assets
            $query = Asset::with(['department'])
                ->orderBy('department_id')
                ->orderBy('item')
                ->orderBy('asset_tag');

            if ($this->departmentId) {
                $query->where('department_id', $this->departmentId);
            }

            $assets = $query->get();
            $totalItems = $assets->count();

            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'processing',
                'progress' => 30,
                'step' => "Loaded {$totalItems} equipment items. Aggregating department metrics...",
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'error' => null,
            ], 3600);

            // 3. Department & Category Aggregations
            $selectedDepartment = $this->departmentId ? Department::find($this->departmentId) : null;
            $departmentsData = [];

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

            uasort($departmentsData, fn ($a, $b) => $b['total_count'] <=> $a['total_count']);

            $itemCategoryCounts = [];
            foreach ($assets as $asset) {
                $cat = trim($asset->item ?: 'Unspecified Item');
                $itemCategoryCounts[$cat] = ($itemCategoryCounts[$cat] ?? 0) + 1;
            }
            arsort($itemCategoryCounts);

            $makeCounts = [];
            foreach ($assets as $asset) {
                $make = trim($asset->make ?: 'Unspecified');
                if ($make !== '' && $make !== 'Unspecified') {
                    $makeCounts[$make] = ($makeCounts[$make] ?? 0) + 1;
                }
            }
            arsort($makeCounts);

            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'processing',
                'progress' => 55,
                'step' => 'Building landscape A4 templates and audit tables...',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'error' => null,
            ], 3600);

            // 4. Logo Base64
            $logoPath = public_path('images/uhs-brand-logo.png');
            if (! file_exists($logoPath)) {
                $logoPath = public_path('images/uhs-logo.png');
            }
            $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;

            $generatedAt = now()->timezone('Asia/Karachi')->format('d M Y, h:i A').' PKT';
            $reportId = 'UHS-AIR-'.now()->format('Ymd-His');

            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'processing',
                'progress' => 70,
                'step' => 'Rendering DomPDF engine with dynamic page counters...',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'error' => null,
            ], 3600);

            $pdf = Pdf::loadView('reports.assets-inventory-pdf', [
                'assets' => $assets,
                'departmentsData' => $departmentsData,
                'itemCategoryCounts' => $itemCategoryCounts,
                'makeCounts' => $makeCounts,
                'totalItems' => $totalItems,
                'departmentsCount' => count($departmentsData),
                'withRepairsCount' => $assets->filter(fn ($a) => ! empty($a->repair_history) || ! empty($a->repair_date))->count(),
                'selectedDepartment' => $selectedDepartment,
                'generatedAt' => $generatedAt,
                'generatedBy' => $user ? ($user->name.($user->designation ? " ({$user->designation})" : '')) : 'System Administrator',
                'reportId' => $reportId,
                'logoBase64' => $logoBase64,
            ]);

            $pdf->setPaper('a4', 'landscape');
            $pdf->setOption('isHtml5ParserEnabled', true);
            $pdf->setOption('isRemoteEnabled', true);

            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'processing',
                'progress' => 88,
                'step' => 'Writing generated PDF binary to storage...',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'error' => null,
            ], 3600);

            $reportsDir = storage_path('app/reports');
            if (! File::exists($reportsDir)) {
                File::makeDirectory($reportsDir, 0755, true);
            }

            $fileName = 'uhs-assets-inventory-'.($selectedDepartment ? str($selectedDepartment->name)->slug().'-' : 'all-depts-').now()->format('Y-m-d').'.pdf';
            $filePath = $reportsDir.'/'.$this->exportId.'_'.$fileName;

            $pdf->save($filePath);
            $fileSize = file_exists($filePath) ? filesize($filePath) : 0;

            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'completed',
                'progress' => 100,
                'step' => 'PDF Report Generated Successfully!',
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'total_items' => $totalItems,
                'departments_count' => count($departmentsData),
                'completed_at' => now()->format('h:i:s A'),
                'error' => null,
            ], 3600);
        } catch (Throwable $e) {
            Log::error('Queued Asset PDF Export failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            Cache::put("asset_pdf_{$this->exportId}", [
                'status' => 'failed',
                'progress' => 0,
                'step' => 'Error generating PDF report.',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'error' => $e->getMessage(),
            ], 3600);
        }
    }
}
