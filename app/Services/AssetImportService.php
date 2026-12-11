<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class AssetImportService
{
    /**
     * Complete definition of all supported Asset columns.
     * Exact 14 columns requested for university assets.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getColumnsDefinition(): array
    {
        return [
            'department' => [
                'label' => 'Department',
                'required' => false,
                'description' => 'Department name or code that houses or owns this asset.',
                'example' => 'Audio Visual/IT',
                'aliases' => ['department', 'dept', 'department_name', 'department_id', 'dept_name', 'assigned_department'],
            ],
            'item' => [
                'label' => 'Item',
                'required' => false,
                'description' => 'Type/name of the item or hardware device (e.g. Desktop Computer, Laptop, Printer).',
                'example' => 'Desktop Computer',
                'aliases' => ['item', 'item_name', 'device', 'equipment', 'asset_type', 'type', 'name', 'item_description'],
            ],
            'asset_tag' => [
                'label' => 'TAG',
                'required' => true,
                'description' => 'Unique asset hardware inventory tag or barcode identifier.',
                'example' => 'AST-2026-001',
                'aliases' => ['tag', 'asset_tag', 'tag_no', 'tag_number', 'asset_id', 'barcode', 'id', 'serial_tag'],
            ],
            'make' => [
                'label' => 'Make',
                'required' => false,
                'description' => 'Manufacturer or brand name of the equipment.',
                'example' => 'Dell',
                'aliases' => ['make', 'manufacturer', 'brand', 'company', 'vendor'],
            ],
            'model' => [
                'label' => 'Model',
                'required' => false,
                'description' => 'Hardware model name or series number.',
                'example' => 'OptiPlex 7090',
                'aliases' => ['model', 'model_no', 'model_number', 'model_name', 'hardware_model'],
            ],
            'processor' => [
                'label' => 'Processor and Generation',
                'required' => false,
                'description' => 'CPU specification and generation.',
                'example' => 'Intel Core i7 11th Gen',
                'aliases' => ['processor_and_generation', 'processor', 'generation', 'cpu', 'processor_generation', 'proc', 'cpu_specs'],
            ],
            'ram' => [
                'label' => 'RAM',
                'required' => false,
                'description' => 'Installed system RAM capacity.',
                'example' => '16 GB DDR4',
                'aliases' => ['ram', 'memory', 'ram_size', 'ram_capacity', 'installed_ram'],
            ],
            'rom' => [
                'label' => 'ROM',
                'required' => false,
                'description' => 'Storage disk capacity and type (SSD / HDD).',
                'example' => '512 GB NVMe SSD',
                'aliases' => ['rom', 'storage', 'hard_disk', 'hdd', 'ssd', 'disk', 'drive', 'disk_size'],
            ],
            'release_year' => [
                'label' => 'Release Year',
                'required' => false,
                'description' => 'Release or manufacturing year of the asset.',
                'example' => '2021',
                'aliases' => ['release_year', 'year', 'manufacturing_year', 'mfg_year', 'built_year', 'launch_year'],
            ],
            'user_with_designation' => [
                'label' => 'User with Designation',
                'required' => false,
                'description' => 'Assigned custodian name with their official academic/administrative designation.',
                'example' => 'Dr. Muhammad Tariq - Assistant Professor',
                'aliases' => ['user_with_designation', 'user', 'designation', 'user_designation', 'custodian', 'assigned_user', 'employee', 'custodian_name'],
            ],
            'repair_history' => [
                'label' => 'Repair History',
                'required' => false,
                'description' => 'Chronological maintenance, repair, or component replacement history.',
                'example' => 'SMPS replaced under warranty; fan cleaned',
                'aliases' => ['repair_history', 'history', 'repairs', 'maintenance_history', 'maintenance_log', 'service_history'],
            ],
            'repair_date' => [
                'label' => 'Repair Date',
                'required' => false,
                'description' => 'Date of last maintenance or repair (YYYY-MM-DD or DD/MM/YYYY).',
                'example' => '2025-08-14',
                'aliases' => ['repair_date', 'last_repair_date', 'service_date', 'repaired_at', 'maintenance_date', 'date_of_repair'],
            ],
            'remarks' => [
                'label' => 'Remarks',
                'required' => false,
                'description' => 'Current operating condition or administrative remarks.',
                'example' => 'Fully operational, located in Room 104',
                'aliases' => ['remarks', 'remark', 'condition', 'status_remarks', 'comments'],
            ],
            'description' => [
                'label' => 'Description',
                'required' => false,
                'description' => 'Comprehensive inventory details or technical description.',
                'example' => 'Core workstation for exam processing lab',
                'aliases' => ['description', 'desc', 'notes', 'details', 'specs', 'technical_specs'],
            ],
        ];
    }

    /**
     * Generate sample CSV content with complete 14 columns and realistic rows.
     */
    public static function generateSampleCsv(): string
    {
        $columns = array_keys(static::getColumnsDefinition());
        $sampleRows = static::getSampleDataRows();

        $output = fopen('php://temp', 'r+');
        fputcsv($output, $columns, ',', '"', '\\');

        foreach ($sampleRows as $row) {
            $rowValues = [];
            foreach ($columns as $col) {
                $rowValues[] = $row[$col] ?? '';
            }
            fputcsv($output, $rowValues, ',', '"', '\\');
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return $csvContent ?: '';
    }

    /**
     * Generate beautifully styled sample Excel (.xlsx) file.
     * Returns the absolute path of the generated temporary file.
     */
    public static function generateSampleXlsxPath(): string
    {
        $columnsDef = static::getColumnsDefinition();
        $sampleRows = static::getSampleDataRows();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Asset Import Template');

        // Header columns
        $colIndex = 1;
        foreach ($columnsDef as $key => $def) {
            $cell = $sheet->getCell([$colIndex, 1]);
            $cell->setValue($key);

            // Add column comment explaining requirements
            $comment = $sheet->getComment([$colIndex, 1]);
            $commentText = $def['label']."\n".
                ($def['required'] ? '[REQUIRED]' : '[OPTIONAL]')."\n".
                $def['description']."\n".
                'Example: '.$def['example'];
            $comment->getText()->createTextRun($commentText);
            $comment->setWidth('260pt');
            $comment->setHeight('80pt');

            $colIndex++;
        }

        // Fill sample rows
        $rowIndex = 2;
        foreach ($sampleRows as $row) {
            $colIndex = 1;
            foreach (array_keys($columnsDef) as $key) {
                $sheet->getCell([$colIndex, $rowIndex])->setValue($row[$key] ?? '');
                $colIndex++;
            }
            $rowIndex++;
        }

        // Style the Header Row
        $lastColLetter = Coordinate::stringFromColumnIndex(count($columnsDef));
        $headerRange = "A1:{$lastColLetter}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '047857'], // UHS Emerald Green
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '065F46'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Auto-fit all column widths
        for ($i = 1; $i <= count($columnsDef); $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Style data rows with light borders
        $totalRows = count($sampleRows) + 1;
        $dataRange = "A2:{$lastColLetter}{$totalRows}";
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_HAIR,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        for ($r = 2; $r <= $totalRows; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(22);
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'uhs_asset_tpl_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        return $tmpPath;
    }

    /**
     * Provide realistic sample rows with complete 14 university asset columns.
     *
     * @return array<int, array<string, string>>
     */
    public static function getSampleDataRows(): array
    {
        return [
            [
                'department' => 'Audio Visual/IT',
                'item' => 'Desktop Computer',
                'asset_tag' => 'AST-2026-001',
                'make' => 'Dell',
                'model' => 'OptiPlex 7090',
                'processor' => 'Intel Core i7 11th Gen',
                'ram' => '16 GB DDR4',
                'rom' => '512 GB NVMe SSD',
                'release_year' => '2021',
                'user_with_designation' => 'Dr. Muhammad Tariq - Director IT',
                'repair_history' => 'Power supply unit replaced in warranty',
                'repair_date' => '2025-08-14',
                'remarks' => 'Fully operational, placed in IT Data Center',
                'description' => 'High performance workstation for system administration',
            ],
            [
                'department' => 'Examination',
                'item' => 'Laptop',
                'asset_tag' => 'AST-2026-002',
                'make' => 'HP',
                'model' => 'EliteBook 840 G8',
                'processor' => 'Intel Core i5 11th Gen',
                'ram' => '16 GB DDR4',
                'rom' => '256 GB NVMe SSD',
                'release_year' => '2022',
                'user_with_designation' => 'Ms. Sadia Bibi - Controller Office',
                'repair_history' => 'None',
                'repair_date' => '',
                'remarks' => 'Issued for confidential exam tabulation',
                'description' => 'Dedicated laptop for secure examination processing',
            ],
            [
                'department' => 'Admin KSK',
                'item' => 'Desktop Computer',
                'asset_tag' => 'AST-2026-003',
                'make' => 'Lenovo',
                'model' => 'ThinkCentre M70q',
                'processor' => 'Intel Core i5 10th Gen',
                'ram' => '8 GB DDR4',
                'rom' => '1 TB HDD',
                'release_year' => '2020',
                'user_with_designation' => 'Mr. Usman Ali - Assistant Registrar',
                'repair_history' => 'RAM upgraded from 4GB to 8GB; Windows reinstalled',
                'repair_date' => '2024-03-10',
                'remarks' => 'Good working condition, daily office tasks',
                'description' => 'Standard campus terminal for administrative portal access',
            ],
            [
                'department' => 'Store',
                'item' => 'Laser Printer',
                'asset_tag' => 'AST-2026-004',
                'make' => 'HP',
                'model' => 'LaserJet Pro M404dn',
                'processor' => '1200 MHz Embedded',
                'ram' => '256 MB',
                'rom' => '512 MB Flash',
                'release_year' => '2019',
                'user_with_designation' => 'Mr. Farooq Ahmed - Store Keeper',
                'repair_history' => 'Paper pickup roller replaced and serviced',
                'repair_date' => '2025-01-20',
                'remarks' => 'Connected to network switch for dispatch slip printing',
                'description' => 'Network laser printer with automatic duplex printing',
            ],
        ];
    }

    /**
     * Parse uploaded file (CSV or XLSX/XLS) into raw headers and rows.
     *
     * @return array{
     *     success: bool,
     *     headers: array<int, string>,
     *     raw_rows: array<int, array<int, mixed>>,
     *     total_rows: int,
     *     suggested_mapping: array<string, string>,
     *     error?: string
     * }
     */
    public static function parseFile(string $filePath): array
    {
        if (! file_exists($filePath)) {
            return [
                'success' => false,
                'headers' => [],
                'raw_rows' => [],
                'total_rows' => 0,
                'suggested_mapping' => [],
                'error' => 'File does not exist or upload expired.',
            ];
        }

        try {
            $reader = IOFactory::createReaderForFile($filePath);
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }

            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, false);

            if (empty($rawRows)) {
                return [
                    'success' => false,
                    'headers' => [],
                    'raw_rows' => [],
                    'total_rows' => 0,
                    'suggested_mapping' => [],
                    'error' => 'The uploaded file is empty.',
                ];
            }

            // Extract headers from first non-empty row
            $headerRowIndex = 0;
            while ($headerRowIndex < count($rawRows) && empty(array_filter($rawRows[$headerRowIndex] ?? []))) {
                $headerRowIndex++;
            }

            if (! isset($rawRows[$headerRowIndex])) {
                return [
                    'success' => false,
                    'headers' => [],
                    'raw_rows' => [],
                    'total_rows' => 0,
                    'suggested_mapping' => [],
                    'error' => 'No headers found in the file.',
                ];
            }

            $headers = array_map(function ($val) {
                return is_string($val) ? trim($val) : (string) $val;
            }, $rawRows[$headerRowIndex]);

            // Filter out empty trailing columns
            while (! empty($headers) && end($headers) === '') {
                array_pop($headers);
            }

            $numCols = count($headers);
            $dataRows = [];

            for ($i = $headerRowIndex + 1; $i < count($rawRows); $i++) {
                $row = $rawRows[$i];
                if (empty(array_filter($row, fn ($v) => $v !== null && $v !== ''))) {
                    continue; // Skip entirely empty rows
                }

                $trimmedRow = array_slice($row, 0, $numCols);
                while (count($trimmedRow) < $numCols) {
                    $trimmedRow[] = null;
                }
                $dataRows[] = $trimmedRow;
            }

            $suggestedMapping = static::detectColumnMapping($headers);

            return [
                'success' => true,
                'headers' => $headers,
                'raw_rows' => $dataRows,
                'total_rows' => count($dataRows),
                'suggested_mapping' => $suggestedMapping,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'headers' => [],
                'raw_rows' => [],
                'total_rows' => 0,
                'suggested_mapping' => [],
                'error' => 'Error reading file: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Auto-detect the best column mapping from the file headers.
     *
     * @param  array<int, string>  $headers
     * @return array<string, string> Standard column key => Header column index (as string) or ''
     */
    public static function detectColumnMapping(array $headers): array
    {
        $columnsDef = static::getColumnsDefinition();
        $mapping = [];
        $usedIndices = [];

        foreach ($columnsDef as $stdKey => $def) {
            $mapping[$stdKey] = '';
        }

        // Pass 1: Exact matches against stdKey or aliases
        foreach ($columnsDef as $stdKey => $def) {
            $aliases = array_merge([$stdKey], $def['aliases'] ?? []);

            foreach ($headers as $idx => $headerText) {
                if (in_array($idx, $usedIndices, true)) {
                    continue;
                }

                $cleanHeader = Str::snake(strtolower(trim($headerText)));

                if (in_array($cleanHeader, $aliases, true)) {
                    $mapping[$stdKey] = (string) $idx;
                    $usedIndices[] = $idx;
                    break;
                }
            }
        }

        // Pass 2: Substring / contains matching for remaining unmapped fields
        foreach ($columnsDef as $stdKey => $def) {
            if ($mapping[$stdKey] !== '') {
                continue;
            }

            $aliases = array_merge([$stdKey], $def['aliases'] ?? []);

            foreach ($headers as $idx => $headerText) {
                if (in_array($idx, $usedIndices, true)) {
                    continue;
                }

                $cleanHeader = Str::snake(strtolower(trim($headerText)));

                foreach ($aliases as $alias) {
                    if (str_contains($cleanHeader, $alias) || str_contains($alias, $cleanHeader)) {
                        $mapping[$stdKey] = (string) $idx;
                        $usedIndices[] = $idx;
                        break 2;
                    }
                }
            }
        }

        return $mapping;
    }

    /**
     * Build standardized rows from raw spreadsheet data using chosen column mapping.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     * @param  array<string, mixed>  $columnMapping
     * @return array<int, array<string, mixed>>
     */
    public static function buildRowsFromMapping(array $rawRows, array $columnMapping): array
    {
        $standardizedRows = [];

        foreach ($rawRows as $rowIdx => $rawRow) {
            $stdRow = [];

            foreach ($columnMapping as $stdKey => $colIdx) {
                if ($colIdx !== '' && $colIdx !== null && isset($rawRow[(int) $colIdx])) {
                    $val = $rawRow[(int) $colIdx];
                    $stdRow[$stdKey] = is_string($val) ? trim($val) : $val;
                } else {
                    $stdRow[$stdKey] = null;
                }
            }

            $stdRow['_source_row_number'] = $rowIdx + 2;
            $standardizedRows[] = $stdRow;
        }

        return $standardizedRows;
    }

    /**
     * Process a single standardized row into the database.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, bool>  $options
     * @return array{
     *     status: 'created'|'updated'|'skipped'|'error',
     *     message: string,
     *     asset_tag: string,
     *     name: string
     * }
     */
    public static function processRow(array $row, array $options = []): array
    {
        $updateExisting = $options['update_existing'] ?? true;
        $autoCreateDept = $options['auto_create_department'] ?? true;

        $assetTag = trim((string) ($row['asset_tag'] ?? ''));
        if ($assetTag === '') {
            return [
                'status' => 'error',
                'message' => 'Missing Asset TAG.',
                'asset_tag' => 'N/A',
                'name' => 'Unknown',
            ];
        }

        try {
            return DB::transaction(function () use ($row, $assetTag, $updateExisting, $autoCreateDept) {
                $existing = Asset::where('asset_tag', $assetTag)->first();

                if ($existing && ! $updateExisting) {
                    return [
                        'status' => 'skipped',
                        'message' => "Asset TAG '{$assetTag}' already exists (skipped per settings).",
                        'asset_tag' => $assetTag,
                        'name' => $existing->name ?: $assetTag,
                    ];
                }

                // Resolve Department
                $departmentId = null;
                $deptInput = trim((string) ($row['department'] ?? ''));
                if ($deptInput !== '') {
                    $dept = Department::where('name', $deptInput)
                        ->orWhere('code', $deptInput)
                        ->orWhere('id', is_numeric($deptInput) ? (int) $deptInput : 0)
                        ->first();

                    if (! $dept && $autoCreateDept) {
                        $dept = Department::create([
                            'name' => $deptInput,
                            'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $deptInput), 0, 8)),
                            'is_active' => true,
                        ]);
                    }

                    if ($dept) {
                        $departmentId = $dept->id;
                    }
                }

                // Values for new 14 columns
                $item = ! empty($row['item']) ? trim((string) $row['item']) : null;
                $make = ! empty($row['make']) ? trim((string) $row['make']) : null;
                $model = ! empty($row['model']) ? trim((string) $row['model']) : null;
                $processor = ! empty($row['processor']) ? trim((string) $row['processor']) : null;
                $ram = ! empty($row['ram']) ? trim((string) $row['ram']) : null;
                $rom = ! empty($row['rom']) ? trim((string) $row['rom']) : null;
                $releaseYear = ! empty($row['release_year']) ? trim((string) $row['release_year']) : null;
                $userWithDesignation = ! empty($row['user_with_designation']) ? trim((string) $row['user_with_designation']) : null;
                $repairHistory = ! empty($row['repair_history']) ? trim((string) $row['repair_history']) : null;
                $repairDate = static::normalizeDate($row['repair_date'] ?? null);
                $remarks = ! empty($row['remarks']) ? trim((string) $row['remarks']) : null;
                $description = ! empty($row['description']) ? trim((string) $row['description']) : null;

                // Resolve assigned user relation if email or user match exists
                $assignedUserId = null;
                if ($userWithDesignation) {
                    $matchedUser = User::where('name', $userWithDesignation)
                        ->orWhere('email', $userWithDesignation)
                        ->first();
                    if ($matchedUser) {
                        $assignedUserId = $matchedUser->id;
                    }
                }

                // Backward compatible legacy attributes
                $assetName = trim("{$make} {$model} {$item}");
                if ($assetName === '') {
                    $assetName = $assetTag;
                }

                $attributes = [
                    'asset_tag' => $assetTag,
                    'department_id' => $departmentId,
                    'item' => $item,
                    'make' => $make,
                    'model' => $model,
                    'processor' => $processor,
                    'ram' => $ram,
                    'rom' => $rom,
                    'release_year' => $releaseYear,
                    'user_with_designation' => $userWithDesignation,
                    'repair_history' => $repairHistory,
                    'repair_date' => $repairDate,
                    'remarks' => $remarks,
                    'description' => $description,
                    // Sibling compatibility fields
                    'name' => $assetName,
                    'manufacturer' => $make,
                    'asset_type' => $item ?: 'Computer',
                    'assigned_user_id' => $assignedUserId,
                    'status' => 'in_service',
                    'notes' => $remarks ?: $description,
                ];

                if ($existing) {
                    $existing->update($attributes);

                    return [
                        'status' => 'updated',
                        'message' => "Updated existing asset '{$assetTag}' ({$assetName}).",
                        'asset_tag' => $assetTag,
                        'name' => $assetName,
                    ];
                }

                Asset::create($attributes);

                return [
                    'status' => 'created',
                    'message' => "Created new asset '{$assetTag}' ({$assetName}).",
                    'asset_tag' => $assetTag,
                    'name' => $assetName,
                ];
            });
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'message' => "Row error on '{$assetTag}': ".$e->getMessage(),
                'asset_tag' => $assetTag,
                'name' => trim((string) ($row['item'] ?? $assetTag)),
            ];
        }
    }

    /**
     * Normalize various date formats or Excel numeric timestamps to Y-m-d.
     */
    public static function normalizeDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (Throwable) {
                // fall through
            }
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || $value === '-' || $value === 'N/A' || $value === 'None') {
                return null;
            }

            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }
}
