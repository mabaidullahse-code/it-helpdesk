<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateReportExportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 240;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public string $exportId,
        public string $reportType,
        public array $filters = [],
        public ?int $userId = null
    ) {}

    public function handle(ReportExportService $reportService): void
    {
        $cacheKey = "report_export_{$this->exportId}";

        Cache::put($cacheKey, [
            'status' => 'processing',
            'progress' => 15,
            'step' => 'Querying database records...',
            'file_name' => null,
            'file_path' => null,
            'file_size' => 0,
            'total_items' => 0,
            'content_type' => null,
            'error' => null,
        ], 3600);

        try {
            $user = $this->userId ? User::findOrFail($this->userId) : null;
            if (! $user) {
                throw new \RuntimeException('Authenticated user not found for report generation.');
            }

            $ext = match ($this->reportType) {
                'tickets_csv' => 'csv',
                'tickets_excel' => 'xlsx',
                default => 'pdf',
            };

            $prefix = match ($this->reportType) {
                'users_pdf' => 'users-report',
                'hod_pdf' => 'hod-report',
                default => 'it-helpdesk-report',
            };

            $suffix = ! empty($this->filters['all_time']) ? 'complete' : now()->format('Y-m-d');
            $fileName = "{$prefix}-{$suffix}-{$this->exportId}.{$ext}";

            $dir = storage_path('app/public/exports');
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $filePath = "{$dir}/{$fileName}";

            Cache::put($cacheKey, [
                'status' => 'processing',
                'progress' => 50,
                'step' => 'Compiling report document...',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'total_items' => 0,
                'content_type' => null,
                'error' => null,
            ], 3600);

            $result = $reportService->generateReportToFile(
                $this->reportType,
                $this->filters,
                $user,
                $filePath
            );

            $fileSize = File::exists($filePath) ? File::size($filePath) : 0;

            Cache::put($cacheKey, [
                'status' => 'completed',
                'progress' => 100,
                'step' => 'Report compiled successfully and ready for download.',
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'total_items' => $result['total_items'] ?? 0,
                'content_type' => $result['content_type'] ?? 'application/octet-stream',
                'error' => null,
            ], 3600);
        } catch (Throwable $e) {
            Log::error('Queued report export failed', [
                'export_id' => $this->exportId,
                'report_type' => $this->reportType,
                'error' => $e->getMessage(),
            ]);

            Cache::put($cacheKey, [
                'status' => 'failed',
                'progress' => 0,
                'step' => 'Report generation failed.',
                'file_name' => null,
                'file_path' => null,
                'file_size' => 0,
                'total_items' => 0,
                'content_type' => null,
                'error' => $e->getMessage(),
            ], 3600);
        }
    }
}
