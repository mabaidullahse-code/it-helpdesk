<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Resources\Assets\Widgets\AssetStatsOverview;
use App\Filament\Resources\Assets\Widgets\DepartmentAssetOverviewWidget;
use App\Jobs\GenerateAssetPdfJob;
use App\Models\User;
use App\Services\AssetImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListAssets extends ListRecords
{
    use WithFileUploads;

    protected static string $resource = AssetResource::class;

    // File upload state
    public $importFile = null;

    public string $importFileName = '';

    public int $importFileSize = 0;

    public bool $isFileParsed = false;

    public ?string $parseError = null;

    // Raw file headers and data rows
    public array $parsedHeaders = [];

    public array $rawRows = [];

    // Interactive column mapping: target_key => header_index (as string)
    public array $columnMapping = [];

    public array $previewRows = [];

    public int $totalRowsCount = 0;

    public array $pendingRows = [];

    // Configuration options
    public bool $optUpdateExisting = true;

    public bool $optAutoCreateDepartment = true;

    // Live import progress tracking
    public bool $isImporting = false;

    public int $importProgress = 0;

    public int $importProcessed = 0;

    public int $importSuccess = 0;

    public int $importUpdated = 0;

    public int $importErrors = 0;

    public array $importLogs = [];

    public bool $importFinished = false;

    // Queued PDF Export state with Live Progress
    public bool $isPdfExporting = false;

    public string $currentExportId = '';

    public int $pdfExportProgress = 0;

    public string $pdfExportStep = '';

    public string $pdfExportStatus = 'idle'; // idle, queued, processing, completed, failed

    public ?string $pdfExportFileName = null;

    public int $pdfExportFileSize = 0;

    public int $pdfExportTotalItems = 0;

    public ?string $pdfExportError = null;

    public ?string $pdfExportDeptId = '';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => static::getResource()::canCreate()),

            Action::make('export_pdf_report')
                ->label('Download PDF Report')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->modalHeading('Queued Asset Inventory PDF Export')
                ->modalDescription('Generate an official institutional audit report with background queue processing & live progress.')
                ->modalIcon('heroicon-o-document-text')
                ->modalWidth(Width::Large)
                ->modalContent(fn () => view('filament.resources.assets.pdf-export-modal', $this->getPdfExportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Action::make('import_assets')
                ->label('Import Assets')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->visible(fn (): bool => static::getResource()::canCreate())
                ->modalHeading('Batch Import Assets')
                ->modalDescription('Upload an Excel (.xlsx, .xls) or CSV spreadsheet and map columns to import university hardware.')
                ->modalWidth(Width::FiveExtraLarge)
                ->modalContent(fn () => view('filament.resources.assets.import-modal', $this->getImportModalData()))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
        ];
    }

    public function startQueuedPdfExport(): void
    {
        $this->currentExportId = 'pdf_'.Str::random(12);
        $this->pdfExportStatus = 'queued';
        $this->pdfExportProgress = 5;
        $this->pdfExportStep = 'Dispatching PDF generation task to Redis queue...';
        $this->pdfExportError = null;
        $this->pdfExportFileName = null;
        $this->isPdfExporting = true;

        $deptId = ! empty($this->pdfExportDeptId) ? (int) $this->pdfExportDeptId : null;

        Cache::put("asset_pdf_{$this->currentExportId}", [
            'status' => 'queued',
            'progress' => 5,
            'step' => 'Job queued in background worker...',
            'file_name' => null,
            'file_path' => null,
            'file_size' => 0,
            'error' => null,
        ], 3600);

        /** @var User|null $user */
        $user = auth()->user();
        GenerateAssetPdfJob::dispatch($this->currentExportId, $deptId, $user?->id);
    }

    public function checkExportProgress(): void
    {
        if (empty($this->currentExportId)) {
            return;
        }

        $data = Cache::get("asset_pdf_{$this->currentExportId}");
        if (! $data || ! is_array($data)) {
            return;
        }

        $this->pdfExportStatus = $data['status'] ?? 'processing';
        $this->pdfExportProgress = (int) ($data['progress'] ?? 0);
        $this->pdfExportStep = (string) ($data['step'] ?? 'Processing...');
        $this->pdfExportFileName = $data['file_name'] ?? null;
        $this->pdfExportFileSize = (int) ($data['file_size'] ?? 0);
        $this->pdfExportTotalItems = (int) ($data['total_items'] ?? 0);
        $this->pdfExportError = $data['error'] ?? null;

        if ($this->pdfExportStatus === 'completed' && $this->isPdfExporting) {
            $this->isPdfExporting = false;

            Notification::make()
                ->title('Asset Inventory PDF Ready')
                ->body("Your report ({$this->pdfExportFileName}) has been compiled and is ready to download.")
                ->success()
                ->send();
        } elseif ($this->pdfExportStatus === 'failed') {
            $this->isPdfExporting = false;
        }
    }

    public function downloadReadyPdf(): ?BinaryFileResponse
    {
        if (empty($this->currentExportId)) {
            return null;
        }

        $data = Cache::get("asset_pdf_{$this->currentExportId}");
        $filePath = $data['file_path'] ?? null;
        $fileName = $data['file_name'] ?? 'uhs-asset-inventory-report.pdf';

        if (! $filePath || ! file_exists($filePath)) {
            Notification::make()
                ->title('Report file not found')
                ->body('The generated PDF report file is missing or has expired. Please regenerate.')
                ->danger()
                ->send();

            return null;
        }

        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function cancelOrResetPdfExport(): void
    {
        $this->isPdfExporting = false;
        $this->currentExportId = '';
        $this->pdfExportProgress = 0;
        $this->pdfExportStep = '';
        $this->pdfExportStatus = 'idle';
        $this->pdfExportFileName = null;
        $this->pdfExportFileSize = 0;
        $this->pdfExportTotalItems = 0;
        $this->pdfExportError = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPdfExportModalData(): array
    {
        return [
            'pdfExportStatus' => $this->pdfExportStatus,
            'pdfExportProgress' => $this->pdfExportProgress,
            'pdfExportStep' => $this->pdfExportStep,
            'pdfExportFileName' => $this->pdfExportFileName,
            'pdfExportFileSize' => $this->pdfExportFileSize,
            'pdfExportTotalItems' => $this->pdfExportTotalItems,
            'pdfExportError' => $this->pdfExportError,
            'pdfExportDeptId' => $this->pdfExportDeptId,
            'currentExportId' => $this->currentExportId,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AssetStatsOverview::class,
            DepartmentAssetOverviewWidget::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getImportModalData(): array
    {
        return [
            'importFile' => $this->importFile,
            'importFileName' => $this->importFileName,
            'importFileSize' => $this->importFileSize,
            'isFileParsed' => $this->isFileParsed,
            'parseError' => $this->parseError,
            'parsedHeaders' => $this->parsedHeaders,
            'rawRows' => $this->rawRows,
            'columnMapping' => $this->columnMapping,
            'previewRows' => $this->previewRows,
            'totalRowsCount' => $this->totalRowsCount,
            'pendingRows' => $this->pendingRows,
            'optUpdateExisting' => $this->optUpdateExisting,
            'optAutoCreateDepartment' => $this->optAutoCreateDepartment,
            'isImporting' => $this->isImporting,
            'importProgress' => $this->importProgress,
            'importProcessed' => $this->importProcessed,
            'importSuccess' => $this->importSuccess,
            'importUpdated' => $this->importUpdated,
            'importErrors' => $this->importErrors,
            'importLogs' => $this->importLogs,
            'importFinished' => $this->importFinished,
        ];
    }

    public function updatedImportFile(): void
    {
        $this->parseError = null;
        $this->isFileParsed = false;

        $file = is_array($this->importFile) ? ($this->importFile[0] ?? null) : $this->importFile;

        if (! $file instanceof TemporaryUploadedFile) {
            $this->parseError = 'No valid file was received by the server. Please try selecting the file again.';

            Notification::make()
                ->title('File upload failed')
                ->body($this->parseError)
                ->danger()
                ->send();

            return;
        }

        try {
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
                $this->parseError = 'Invalid file extension (.'.$ext.'). Please upload an Excel (.xlsx, .xls) or CSV (.csv) file.';

                Notification::make()
                    ->title('Unsupported file format')
                    ->body($this->parseError)
                    ->danger()
                    ->send();

                return;
            }

            $realPath = $file->getRealPath();
            $result = AssetImportService::parseFile($realPath);

            if (! ($result['success'] ?? false)) {
                $this->parseError = $result['error'] ?? 'Failed to parse spreadsheet file.';

                Notification::make()
                    ->title('Spreadsheet Parse Error')
                    ->body($this->parseError)
                    ->danger()
                    ->send();

                return;
            }

            $this->importFileName = $file->getClientOriginalName();
            $this->importFileSize = (int) $file->getSize();
            $this->parsedHeaders = $result['headers'] ?? [];
            $this->rawRows = $result['raw_rows'] ?? [];
            $this->columnMapping = $result['suggested_mapping'] ?? [];

            $this->refreshPreview();
            $this->isFileParsed = true;

            Notification::make()
                ->title('Spreadsheet Loaded Successfully')
                ->body("Found {$this->totalRowsCount} rows and ".count($this->parsedHeaders).' columns. Ready to verify mapping.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            $this->parseError = 'Error reading uploaded file: '.$e->getMessage();

            Notification::make()
                ->title('Error Processing File')
                ->body($this->parseError)
                ->danger()
                ->send();
        }
    }

    public function updatedColumnMapping(): void
    {
        $this->refreshPreview();
    }

    public function autoMapColumns(): void
    {
        $this->columnMapping = AssetImportService::detectColumnMapping($this->parsedHeaders);
        $this->refreshPreview();

        Notification::make()
            ->title('Columns auto-mapped successfully')
            ->body('Best-matching columns have been re-assigned based on your header names.')
            ->success()
            ->send();
    }

    protected function refreshPreview(): void
    {
        if (empty($this->rawRows)) {
            $this->previewRows = [];
            $this->pendingRows = [];
            $this->totalRowsCount = 0;

            return;
        }

        $standardized = AssetImportService::buildRowsFromMapping($this->rawRows, $this->columnMapping);
        $this->previewRows = array_slice($standardized, 0, 5);
        $this->pendingRows = $standardized;
        $this->totalRowsCount = count($this->rawRows);
    }

    public function startImport(): void
    {
        // Validation: Asset Tag must be mapped
        if (! isset($this->columnMapping['asset_tag']) || $this->columnMapping['asset_tag'] === '' || $this->columnMapping['asset_tag'] === null) {
            Notification::make()
                ->title('Asset Tag column must be mapped')
                ->body('Please map the required "Asset Tag / Inventory ID" field to one of your spreadsheet columns before starting the import.')
                ->danger()
                ->send();

            return;
        }

        $standardized = AssetImportService::buildRowsFromMapping($this->rawRows, $this->columnMapping);

        // Filter rows that have a valid asset tag
        $validRows = array_values(array_filter($standardized, function ($row) {
            return ! empty($row['asset_tag']) && trim((string) $row['asset_tag']) !== '';
        }));

        if (empty($validRows)) {
            Notification::make()
                ->title('No valid asset records found')
                ->body('None of the rows contain a valid Asset Tag value under the mapped column.')
                ->danger()
                ->send();

            return;
        }

        $this->pendingRows = $validRows;
        $this->totalRowsCount = count($this->pendingRows);

        $this->isImporting = true;
        $this->importFinished = false;
        $this->importProgress = 0;
        $this->importProcessed = 0;
        $this->importSuccess = 0;
        $this->importUpdated = 0;
        $this->importErrors = 0;
        $this->importLogs = [];

        $this->addLog('created', "Initialized import of {$this->totalRowsCount} asset records...");

        $this->dispatch('start-import-processing');
    }

    public function processNextChunk(): void
    {
        if (! $this->isImporting || $this->importFinished) {
            return;
        }

        $chunkSize = 8;
        $chunk = array_slice($this->pendingRows, $this->importProcessed, $chunkSize);

        if (empty($chunk)) {
            $this->finalizeImport();

            return;
        }

        foreach ($chunk as $row) {
            $res = AssetImportService::processRow($row, [
                'update_existing' => $this->optUpdateExisting,
                'auto_create_department' => $this->optAutoCreateDepartment,
            ]);

            $status = $res['status'] ?? 'created';
            if ($status === 'created') {
                $this->importSuccess++;
                $this->addLog('created', $res['message']);
            } elseif ($status === 'updated') {
                $this->importUpdated++;
                $this->addLog('updated', $res['message']);
            } elseif ($status === 'skipped') {
                $this->importErrors++;
                $this->addLog('skipped', $res['message']);
            } else {
                $this->importErrors++;
                $this->addLog('error', $res['message']);
            }

            $this->importProcessed++;
        }

        $this->importProgress = (int) round(($this->importProcessed / max($this->totalRowsCount, 1)) * 100);

        if ($this->importProcessed >= $this->totalRowsCount) {
            $this->finalizeImport();
        } else {
            $this->dispatch('chunk-processed');
        }
    }

    protected function finalizeImport(): void
    {
        $this->isImporting = false;
        $this->importFinished = true;
        $this->importProgress = 100;

        $msg = "Completed import: {$this->importSuccess} created, {$this->importUpdated} updated, {$this->importErrors} skipped/errors.";
        $this->addLog('created', $msg);

        Notification::make()
            ->title('Asset Import Complete')
            ->body($msg)
            ->success()
            ->send();
    }

    protected function addLog(string $status, string $message): void
    {
        $this->importLogs[] = [
            'time' => now()->format('H:i:s'),
            'status' => $status,
            'message' => $message,
        ];
    }

    public function resetImport(): void
    {
        $this->importFile = null;
        $this->importFileName = '';
        $this->importFileSize = 0;
        $this->isFileParsed = false;
        $this->parseError = null;
        $this->parsedHeaders = [];
        $this->rawRows = [];
        $this->columnMapping = [];
        $this->previewRows = [];
        $this->totalRowsCount = 0;
        $this->pendingRows = [];
        $this->isImporting = false;
        $this->importProgress = 0;
        $this->importProcessed = 0;
        $this->importSuccess = 0;
        $this->importUpdated = 0;
        $this->importErrors = 0;
        $this->importLogs = [];
        $this->importFinished = false;
    }

    public function finishAndClose(): void
    {
        $this->resetImport();
        $this->unmountAction();
        $this->resetTable();
    }

    public function downloadSampleCsv(): StreamedResponse
    {
        $csvData = AssetImportService::generateSampleCsv();

        return response()->streamDownload(function () use ($csvData) {
            echo $csvData;
        }, 'asset_import_sample_template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function downloadSampleXlsx(): BinaryFileResponse
    {
        $path = AssetImportService::generateSampleXlsxPath();

        return response()->download($path, 'asset_import_sample_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
