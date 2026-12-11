@php
    $isFileParsed = $isFileParsed ?? false;
    $parseError = $parseError ?? null;
    $importFileName = $importFileName ?? '';
    $importFileSize = $importFileSize ?? 0;
    $parsedHeaders = $parsedHeaders ?? [];
    $rawRows = $rawRows ?? [];
    $columnMapping = $columnMapping ?? [];
    $previewRows = $previewRows ?? [];
    $totalRowsCount = $totalRowsCount ?? 0;
    $pendingRows = $pendingRows ?? [];
    $optUpdateExisting = $optUpdateExisting ?? true;
    $optAutoCreateDepartment = $optAutoCreateDepartment ?? true;
    $isImporting = $isImporting ?? false;
    $importProgress = $importProgress ?? 0;
    $importProcessed = $importProcessed ?? 0;
    $importSuccess = $importSuccess ?? 0;
    $importUpdated = $importUpdated ?? 0;
    $importErrors = $importErrors ?? 0;
    $importLogs = $importLogs ?? [];
    $importFinished = $importFinished ?? false;
@endphp

<div x-data="{
    uploading: false,
    uploadProgress: 0,
    activeTab: 'upload',
    processNext() {
        if ($wire.isImporting && ! $wire.importFinished) {
            $wire.processNextChunk();
        }
    }
}"
x-on:start-import-processing.window="processNext()"
x-on:chunk-processed.window="processNext()"
class="asset-import-modal space-y-6">

    <style>
        .asset-import-modal {
            color-scheme: light dark;
        }
        .asset-import-modal svg {
            display: inline-block !important;
            vertical-align: middle !important;
            flex-shrink: 0 !important;
            max-width: 100% !important;
        }
        .aim-icon-xs { width: 12px !important; height: 12px !important; min-width: 12px !important; min-height: 12px !important; max-width: 12px !important; max-height: 12px !important; }
        .aim-icon-sm { width: 14px !important; height: 14px !important; min-width: 14px !important; min-height: 14px !important; max-width: 14px !important; max-height: 14px !important; }
        .aim-icon-md { width: 16px !important; height: 16px !important; min-width: 16px !important; min-height: 16px !important; max-width: 16px !important; max-height: 16px !important; }
        .aim-icon-lg { width: 20px !important; height: 20px !important; min-width: 20px !important; min-height: 20px !important; max-width: 20px !important; max-height: 20px !important; }
        .aim-icon-xl { width: 28px !important; height: 28px !important; min-width: 28px !important; min-height: 28px !important; max-width: 28px !important; max-height: 28px !important; }

        /* Segmented Tabs */
        .aim-tabs-bar {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            gap: 2px;
        }
        .dark .aim-tabs-bar {
            background: #0f172a;
            border: 1px solid #1e293b;
        }
        .aim-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
        }
        .aim-tab-btn:hover {
            color: #0f172a;
        }
        .dark .aim-tab-btn:hover {
            color: #f8fafc;
        }
        .aim-tab-btn-active {
            background: #ffffff !important;
            color: #0f172a !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        .dark .aim-tab-btn-active {
            background: #1e293b !important;
            color: #f8fafc !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }

        /* Buttons */
        .aim-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: all 0.15s;
        }
        .aim-btn-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        .dark .aim-btn-secondary {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1;
        }
        .dark .aim-btn-secondary:hover {
            background: #334155;
        }

        .aim-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 8px;
            border: none;
            background: linear-gradient(135deg, #059669 0%, #0d9488 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(5, 150, 105, 0.25);
            transition: all 0.15s;
        }
        .aim-btn-primary:hover {
            background: linear-gradient(135deg, #047857 0%, #0f766e 100%);
            box-shadow: 0 4px 8px rgba(5, 150, 105, 0.35);
        }

        /* Dropzone */
        .aim-dropzone {
            position: relative;
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            padding: 32px 20px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.2s;
            cursor: pointer;
        }
        .aim-dropzone:hover {
            border-color: #059669;
            background: #f0fdf4;
        }
        .dark .aim-dropzone {
            border-color: #334155;
            background: rgba(15, 23, 42, 0.4);
        }
        .dark .aim-dropzone:hover {
            border-color: #10b981;
            background: rgba(6, 78, 59, 0.15);
        }

        /* Mapping Card */
        .aim-map-card {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: all 0.15s;
        }
        .aim-map-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        }
        .dark .aim-map-card {
            background: #1e293b;
            border-color: #334155;
        }
        .aim-map-card-required {
            border-color: #fde68a !important;
            background: #fffbeb !important;
        }
        .dark .aim-map-card-required {
            border-color: #78350f !important;
            background: rgba(120, 53, 15, 0.15) !important;
        }

        /* Select */
        .aim-select {
            width: 100%;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            outline: none;
            cursor: pointer;
        }
        .aim-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }
        .dark .aim-select {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }
    </style>

    <!-- Top Navigation Tabs & Template Downloads -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-gray-200 dark:border-gray-800">
        <!-- Segmented Tabs -->
        <div class="aim-tabs-bar">
            <button
                type="button"
                @click="activeTab = 'upload'"
                :class="activeTab === 'upload' ? 'aim-tab-btn aim-tab-btn-active' : 'aim-tab-btn'">
                <svg width="15" height="15" class="aim-icon-sm" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Import Spreadsheet</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'guide'"
                :class="activeTab === 'guide' ? 'aim-tab-btn aim-tab-btn-active' : 'aim-tab-btn'">
                <svg width="15" height="15" class="aim-icon-sm" style="color: #0284c7; width: 15px; height: 15px; min-width: 15px; min-height: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Columns Reference (14 Columns)</span>
            </button>
        </div>

        <!-- Download Sample Templates -->
        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="downloadSampleXlsx"
                wire:loading.attr="disabled"
                class="aim-btn-secondary"
                style="background: #ecfdf5; border-color: #a7f3d0; color: #047857;">
                <svg width="14" height="14" class="aim-icon-sm" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Sample Excel (.xlsx)</span>
            </button>

            <button
                type="button"
                wire:click="downloadSampleCsv"
                wire:loading.attr="disabled"
                class="aim-btn-secondary">
                <svg width="14" height="14" class="aim-icon-sm" style="color: #64748b;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Sample CSV (.csv)</span>
            </button>
        </div>
    </div>

    <!-- TAB 1: UPLOAD, COLUMN MAPPING & PROGRESS -->
    <div x-show="activeTab === 'upload'" class="space-y-6">

        @if (! $isImporting && ! $importFinished)
            <!-- STEP 1: FILE DROP & UPLOAD ZONE -->
            @if (! $isFileParsed)
                <div
                    x-on:livewire-upload-start="uploading = true; uploadProgress = 0"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="uploadProgress = $event.detail.progress"
                    class="aim-dropzone">

                    <input
                        type="file"
                        wire:model.live="importFile"
                        id="assetImportFileInput"
                        accept=".xlsx,.xls,.csv"
                        style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 10;" />

                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; pointer-events: none;">
                        <div style="width: 52px; height: 52px; border-radius: 16px; background: #d1fae5; color: #059669; display: flex; align-items: center; justify-content: center;">
                            <svg width="26" height="26" class="aim-icon-xl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                        </div>
                        <div>
                            <p style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0;">
                                <span style="color: #059669; text-decoration: underline; text-underline-offset: 3px;">Click to browse</span> or drag and drop your spreadsheet here
                            </p>
                            <p style="font-size: 12px; color: #64748b; margin: 4px 0 0 0;">
                                Supports Microsoft Excel (<strong>.xlsx, .xls</strong>) and CSV (<strong>.csv</strong>) up to 25MB
                            </p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #94a3b8; margin-top: 4px;">
                            <span style="background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-weight: 600;">14 Columns Supported</span>
                            <span>•</span>
                            <span style="background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-weight: 600;">Custom Column Mapping</span>
                            <span>•</span>
                            <span style="background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-weight: 600;">Live Progress Bar</span>
                        </div>
                    </div>

                    <!-- LIVE UPLOAD PROGRESS BAR -->
                    <div x-show="uploading" x-cloak style="margin-top: 20px; max-width: 420px; margin-left: auto; margin-right: auto; text-align: left;">
                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 12px; font-weight: 700; color: #059669; margin-bottom: 6px;">
                            <span style="display: flex; align-items: center; gap: 6px;">
                                <svg width="14" height="14" class="aim-icon-sm animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle opacity="0.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path opacity="0.75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                Uploading spreadsheet to server...
                            </span>
                            <span x-text="uploadProgress + '%'"></span>
                        </div>
                        <div style="width: 100%; background: #e2e8f0; border-radius: 999px; height: 10px; overflow: hidden; padding: 2px;">
                            <div
                                style="background: linear-gradient(90deg, #10b981 0%, #06b6d4 100%); height: 6px; border-radius: 999px; transition: width 0.15s ease;"
                                :style="'width: ' + uploadProgress + '%'"></div>
                        </div>
                    </div>

                    <!-- SERVER PROCESSING INDICATOR (shows while Livewire parses file) -->
                    <div wire:loading wire:target="importFile" style="margin-top: 18px; text-align: center;">
                        <div style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 8px 18px; border-radius: 999px;">
                            <svg width="16" height="16" class="aim-icon-md animate-spin" fill="none" viewBox="0 0 24 24" style="color: #059669;">
                                <circle opacity="0.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path opacity="0.75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Reading spreadsheet & analyzing 14 columns...</span>
                        </div>
                    </div>
                </div>

                @if ($parseError)
                    <div style="border-radius: 12px; border: 1px solid #fecaca; background: #fef2f2; padding: 14px; display: flex; align-items: flex-start; gap: 10px;">
                        <svg width="18" height="18" class="aim-icon-md" style="color: #dc2626; margin-top: 2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <div style="font-size: 12px; color: #991b1b;">
                            <strong style="display: block; font-weight: 700;">Upload Parse Error:</strong>
                            <p style="margin: 3px 0 0 0;">{{ $parseError }}</p>
                        </div>
                    </div>
                @endif
            @else
                <!-- STEP 2: FILE SUMMARY, COLUMN MAPPING & PREVIEW -->
                <div class="space-y-5">
                    <!-- File summary card -->
                    <div style="border-radius: 12px; border: 1px solid #e2e8f0; background: #ffffff; padding: 14px 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); display: flex; flex-direction: column; gap: 12px;" class="md:flex-row md:items-center md:justify-between">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 44px; height: 44px; border-radius: 12px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="22" height="22" class="aim-icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h4 style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                                    {{ $importFileName }}
                                    <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 6px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                        {{ number_format($totalRowsCount) }} Rows Found
                                    </span>
                                </h4>
                                <p style="font-size: 12px; color: #64748b; margin: 3px 0 0 0;">
                                    File size: {{ round($importFileSize / 1024, 1) }} KB • {{ count($parsedHeaders) }} detected spreadsheet columns
                                </p>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button
                                type="button"
                                wire:click="resetImport"
                                class="aim-btn-secondary">
                                Change File
                            </button>
                            <button
                                type="button"
                                wire:click="startImport"
                                class="aim-btn-primary">
                                <svg width="15" height="15" class="aim-icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                <span>Start Importing ({{ number_format($totalRowsCount) }} Records)</span>
                            </button>
                        </div>
                    </div>

                    <!-- COLUMN MAPPING SECTION -->
                    <div style="border-radius: 14px; border: 1px solid #e2e8f0; background: #ffffff; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);" class="dark:border-gray-800 dark:bg-gray-800/90 space-y-4">
                        <div style="display: flex; flex-direction: column; gap: 8px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;" class="sm:flex-row sm:items-center sm:justify-between dark:border-gray-700">
                            <div>
                                <h4 style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;" class="dark:text-white">
                                    <svg width="16" height="16" class="aim-icon-md" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                    </svg>
                                    Map Spreadsheet Columns to Asset Fields
                                </h4>
                                <p style="font-size: 12px; color: #64748b; margin: 3px 0 0 0;" class="dark:text-gray-400">
                                    Match each database asset field with the corresponding column from your uploaded file.
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="autoMapColumns"
                                class="aim-btn-secondary"
                                style="font-size: 11px;">
                                <svg width="13" height="13" class="aim-icon-sm" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Auto-Detect Matches</span>
                            </button>
                        </div>

                        <!-- 2-column Grid of Mapping Cards -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px;">
                            @foreach (\App\Services\AssetImportService::getColumnsDefinition() as $stdKey => $colDef)
                                @php
                                    $currentMapped = $columnMapping[$stdKey] ?? '';
                                    $isMapped = ($currentMapped !== '' && $currentMapped !== null);
                                    $isRequired = (bool) ($colDef['required'] ?? false);
                                @endphp
                                <div class="aim-map-card {{ $isRequired && ! $isMapped ? 'aim-map-card-required' : '' }}">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <label style="font-size: 12px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px;" class="dark:text-white">
                                            {{ $colDef['label'] }}
                                            @if ($isRequired)
                                                <span style="font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 4px; background: #ffe4e6; color: #be123c;">
                                                    Required *
                                                </span>
                                            @else
                                                <span style="font-size: 10px; font-weight: 500; padding: 1px 6px; border-radius: 4px; background: #f1f5f9; color: #64748b;" class="dark:bg-gray-800 dark:text-gray-400">
                                                    Optional
                                                </span>
                                            @endif
                                        </label>
                                        <span style="font-size: 10px; color: #94a3b8; font-family: monospace;">{{ $stdKey }}</span>
                                    </div>

                                    <!-- Dropdown selector -->
                                    <select
                                        wire:model.live="columnMapping.{{ $stdKey }}"
                                        class="aim-select">
                                        <option value="">-- Do Not Import / Skip Column --</option>
                                        @foreach ($parsedHeaders as $hIdx => $hName)
                                            <option value="{{ (string) $hIdx }}">
                                                Column {{ \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($hIdx + 1) }}: {{ $hName }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <!-- Status indicator -->
                                    <div style="font-size: 11px; margin-top: 2px;">
                                        @if ($isMapped)
                                            <span style="color: #059669; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                                                <svg width="13" height="13" class="aim-icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Mapped to: <em>{{ $parsedHeaders[(int) $currentMapped] ?? "Column " . ((int) $currentMapped + 1) }}</em>
                                            </span>
                                        @elseif ($isRequired)
                                            <span style="color: #d97706; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                                                <svg width="13" height="13" class="aim-icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                                </svg>
                                                Please select a column
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">Not mapped (uses default/blank)</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Options Checkboxes -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 12px;" class="dark:border-gray-800 dark:bg-gray-900/40">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input
                                type="checkbox"
                                wire:model="optUpdateExisting"
                                style="border-radius: 4px; border-color: #cbd5e1; color: #059669;" />
                            <span style="font-weight: 600; color: #334155;" class="dark:text-gray-200">Update existing assets if Asset Tag already exists</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input
                                type="checkbox"
                                wire:model="optAutoCreateDepartment"
                                style="border-radius: 4px; border-color: #cbd5e1; color: #059669;" />
                            <span style="font-weight: 600; color: #334155;" class="dark:text-gray-200">Auto-create department if not found in database</span>
                        </label>
                    </div>

                    <!-- DYNAMIC PREVIEW TABLE -->
                    <div style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; background: #ffffff;" class="dark:border-gray-800 dark:bg-gray-800">
                        <div style="padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;" class="dark:bg-gray-800/80 dark:border-gray-700">
                            <span style="font-size: 12px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px;" class="dark:text-gray-200">
                                <svg width="14" height="14" class="aim-icon-sm" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                Live Preview (First 5 Rows - dynamically updated with your chosen mapping):
                            </span>
                            <span style="font-size: 11px; color: #64748b;">Checking mapped data</span>
                        </div>
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 12px;">
                                <thead style="background: #f8fafc; color: #64748b; font-size: 11px; font-weight: 700; border-bottom: 1px solid #e2e8f0;" class="dark:bg-gray-900/50 dark:border-gray-700 dark:text-gray-400">
                                    <tr>
                                        <th style="padding: 8px 12px;">TAG</th>
                                        <th style="padding: 8px 12px;">Department</th>
                                        <th style="padding: 8px 12px;">Item</th>
                                        <th style="padding: 8px 12px;">Make</th>
                                        <th style="padding: 8px 12px;">Model</th>
                                        <th style="padding: 8px 12px;">Processor & Gen</th>
                                        <th style="padding: 8px 12px;">RAM</th>
                                        <th style="padding: 8px 12px;">ROM</th>
                                        <th style="padding: 8px 12px;">Release Year</th>
                                        <th style="padding: 8px 12px;">User with Designation</th>
                                        <th style="padding: 8px 12px;">Repair Date</th>
                                    </tr>
                                </thead>
                                <tbody style="divide-y: divide-gray-100;">
                                    @forelse ($previewRows as $pRow)
                                        <tr style="border-bottom: 1px solid #f1f5f9;" class="dark:border-gray-800">
                                            <td style="padding: 8px 12px; font-family: monospace; font-weight: 700; color: #059669;">
                                                {{ $pRow['asset_tag'] ?? 'N/A' }}
                                            </td>
                                            <td style="padding: 8px 12px;">{{ $pRow['department'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px; font-weight: 600;">{{ $pRow['item'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['make'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['model'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['processor'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['ram'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['rom'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['release_year'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['user_with_designation'] ?? '—' }}</td>
                                            <td style="padding: 8px 12px;">{{ $pRow['repair_date'] ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" style="padding: 16px; text-align: center; color: #94a3b8; font-style: italic;">
                                                No preview rows available. Please map at least the "TAG" column.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bottom Action Buttons -->
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding-top: 6px;">
                        <button
                            type="button"
                            wire:click="resetImport"
                            class="aim-btn-secondary">
                            Cancel & Choose Another File
                        </button>
                        <button
                            type="button"
                            wire:click="startImport"
                            class="aim-btn-primary">
                            <svg width="15" height="15" class="aim-icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>Start Importing ({{ number_format($totalRowsCount) }} Records)</span>
                        </button>
                    </div>
                </div>
            @endif
        @endif

        <!-- STEP 3: LIVE IMPORTING STATE WITH GORGEOUS PROGRESS BAR -->
        @if ($isImporting || $importFinished)
            <div class="space-y-6">
                <!-- LIVE PROGRESS BAR CARD -->
                <div style="border-radius: 16px; border: 1px solid #e2e8f0; background: #ffffff; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; gap: 16px;" class="dark:border-gray-800 dark:bg-gray-800/90">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">
                                @if ($importFinished)
                                    Import Status: Completed
                                @else
                                    Live Import in Progress
                                @endif
                            </span>
                            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 4px 0 0 0; display: flex; align-items: center; gap: 8px;" class="dark:text-white">
                                @if (! $importFinished)
                                    <span style="width: 10px; height: 10px; border-radius: 50%; background: #10b981; display: inline-block;"></span>
                                    <span>Importing {{ number_format($totalRowsCount) }} Assets to Inventory...</span>
                                @else
                                    <svg width="24" height="24" class="aim-icon-lg" style="color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Asset Inventory Import Finished!</span>
                                @endif
                            </h3>
                        </div>

                        <!-- Big Percentage Badge -->
                        <div style="text-align: right;">
                            <span style="font-size: 32px; font-weight: 900; color: {{ $importFinished ? '#059669' : '#0d9488' }};">
                                {{ $importProgress }}%
                            </span>
                        </div>
                    </div>

                    <!-- THE GORGEOUS PROGRESS BAR -->
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <div style="width: 100%; background: #e2e8f0; border-radius: 999px; height: 14px; overflow: hidden; padding: 2px;" class="dark:bg-gray-900">
                            <div
                                style="height: 10px; border-radius: 999px; transition: width 0.3s ease-out; background: {{ $importFinished ? 'linear-gradient(90deg, #059669 0%, #16a34a 100%)' : 'linear-gradient(90deg, #10b981 0%, #06b6d4 100%)' }}; width: {{ $importProgress }}%;"></div>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: #64748b; font-weight: 600;">
                            <span>
                                Processed: <strong style="color: #0f172a;" class="dark:text-white">{{ number_format($importProcessed) }}</strong> of {{ number_format($totalRowsCount) }} records
                            </span>
                            <span>
                                @if (! $importFinished)
                                    Processing batches...
                                @else
                                    All batches finished
                                @endif
                            </span>
                        </div>
                    </div>

                    <!-- 4 LIVE COUNTER BADGES -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 10px; padding-top: 6px;">
                        <div style="border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; padding: 10px; text-align: center;" class="dark:border-gray-800 dark:bg-gray-900/40">
                            <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total</span>
                            <p style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 2px 0 0 0;" class="dark:text-white">{{ number_format($totalRowsCount) }}</p>
                        </div>
                        <div style="border-radius: 12px; border: 1px solid #a7f3d0; background: #ecfdf5; padding: 10px; text-align: center;" class="dark:border-emerald-900 dark:bg-emerald-950/30">
                            <span style="font-size: 11px; font-weight: 700; color: #047857; text-transform: uppercase;">Created</span>
                            <p style="font-size: 20px; font-weight: 800; color: #059669; margin: 2px 0 0 0;">{{ number_format($importSuccess) }}</p>
                        </div>
                        <div style="border-radius: 12px; border: 1px solid #bae6fd; background: #f0f9ff; padding: 10px; text-align: center;" class="dark:border-sky-900 dark:bg-sky-950/30">
                            <span style="font-size: 11px; font-weight: 700; color: #0369a1; text-transform: uppercase;">Updated</span>
                            <p style="font-size: 20px; font-weight: 800; color: #0284c7; margin: 2px 0 0 0;">{{ number_format($importUpdated) }}</p>
                        </div>
                        <div style="border-radius: 12px; border: 1px solid #fecaca; background: #fef2f2; padding: 10px; text-align: center;" class="dark:border-rose-900 dark:bg-rose-950/30">
                            <span style="font-size: 11px; font-weight: 700; color: #b91c1c; text-transform: uppercase;">Errors / Skipped</span>
                            <p style="font-size: 20px; font-weight: 800; color: #dc2626; margin: 2px 0 0 0;">{{ number_format($importErrors) }}</p>
                        </div>
                    </div>

                    <!-- ACTIONS ON FINISH -->
                    @if ($importFinished)
                        <div style="padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;" class="dark:border-gray-800">
                            <p style="font-size: 12px; color: #059669; font-weight: 700; margin: 0;">
                                Import completed successfully. All asset records are saved.
                            </p>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <button
                                    type="button"
                                    wire:click="resetImport"
                                    class="aim-btn-secondary">
                                    Import Another File
                                </button>
                                <button
                                    type="button"
                                    wire:click="finishAndClose"
                                    class="aim-btn-primary">
                                    Done & Refresh Table
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- LIVE CONSOLE LOG BOX -->
                <div style="border-radius: 14px; border: 1px solid #1e293b; background: #020617; color: #e2e8f0; padding: 16px; font-family: monospace; font-size: 12px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid #1e293b; margin-bottom: 10px; font-size: 11px; color: #94a3b8;">
                        <span style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: #f8fafc;">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></span>
                            Live Execution Stream
                        </span>
                        <span>{{ count($importLogs) }} entries logged</span>
                    </div>

                    <div style="max-height: 200px; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; padding-right: 4px;">
                        @forelse ($importLogs as $log)
                            <div style="display: flex; align-items: flex-start; gap: 8px; line-height: 1.4;">
                                <span style="color: #64748b; font-size: 10px; margin-top: 2px;">[{{ $log['time'] ?? '' }}]</span>
                                @if (($log['status'] ?? '') === 'created')
                                    <span style="color: #34d399; font-weight: 700;">✔ CREATED</span>
                                @elseif (($log['status'] ?? '') === 'updated')
                                    <span style="color: #38bdf8; font-weight: 700;">↻ UPDATED</span>
                                @elseif (($log['status'] ?? '') === 'skipped')
                                    <span style="color: #fbbf24; font-weight: 700;">⚠ SKIPPED</span>
                                @else
                                    <span style="color: #f87171; font-weight: 700;">✖ ERROR</span>
                                @endif
                                <span style="color: #cbd5e1;">{{ $log['message'] ?? '' }}</span>
                            </div>
                        @empty
                            <div style="color: #64748b; font-style: italic; padding: 8px 0; text-align: center;">Starting import execution stream...</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- TAB 2: COMPLETE COLUMN NAMES & DEFINITIONS GUIDE -->
    <div x-show="activeTab === 'guide'" class="space-y-4">
        <div style="padding: 14px; border-radius: 12px; border: 1px solid #bae6fd; background: #f0f9ff; font-size: 12px; color: #0369a1;" class="dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200">
            <h4 style="font-weight: 700; margin: 0; display: flex; align-items: center; gap: 6px; color: #0284c7;">
                <svg width="16" height="16" class="aim-icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Complete Column Names Specification (14 Columns)
            </h4>
            <p style="margin: 4px 0 0 0;">
                You can upload files in <strong>.xlsx</strong>, <strong>.xls</strong>, or <strong>.csv</strong> format. Columns can be placed in any order. The column mapping tool allows you to map any header name to the corresponding database field.
            </p>
        </div>

        <div style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; background: #ffffff;" class="dark:border-gray-800 dark:bg-gray-800">
            <div style="overflow-x: auto;">
                <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 12px;">
                    <thead style="background: #f8fafc; color: #334155; font-weight: 700; border-bottom: 1px solid #e2e8f0;" class="dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
                        <tr>
                            <th style="padding: 10px 14px;">Column Name</th>
                            <th style="padding: 10px 14px;">Type</th>
                            <th style="padding: 10px 14px;">Description & Accepted Values</th>
                            <th style="padding: 10px 14px;">Example</th>
                        </tr>
                    </thead>
                    <tbody style="divide-y: divide-gray-100;">
                        @foreach (\App\Services\AssetImportService::getColumnsDefinition() as $colKey => $colDef)
                            <tr style="border-bottom: 1px solid #f1f5f9;" class="dark:border-gray-800">
                                <td style="padding: 10px 14px; font-family: monospace; font-weight: 700; color: #0f172a;" class="dark:text-white">
                                    {{ $colKey }}
                                </td>
                                <td style="padding: 10px 14px;">
                                    @if ($colDef['required'])
                                        <span style="font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 4px; background: #ffe4e6; color: #be123c;">
                                            Required *
                                        </span>
                                    @else
                                        <span style="font-size: 10px; font-weight: 500; padding: 2px 6px; border-radius: 4px; background: #f1f5f9; color: #64748b;">
                                            Optional
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 10px 14px; color: #475569;" class="dark:text-gray-300">
                                    <div>{{ $colDef['description'] }}</div>
                                    @if (! empty($colDef['accepted']))
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                            @foreach ($colDef['accepted'] as $acc)
                                                <span style="font-size: 10px; font-family: monospace; padding: 1px 6px; border-radius: 4px; background: #f1f5f9; color: #334155;">
                                                    {{ $acc }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 10px 14px; font-family: monospace; color: #64748b;">
                                    {{ $colDef['example'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
