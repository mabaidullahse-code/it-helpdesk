@php
    $status = $pdfExportStatus ?? 'idle';
    $progress = $pdfExportProgress ?? 0;
    $step = $pdfExportStep ?? 'Initializing...';
    $fileName = $pdfExportFileName ?? '';
    $fileSize = $pdfExportFileSize ?? 0;
    $totalItems = $pdfExportTotalItems ?? 0;
    $error = $pdfExportError ?? null;
    $selectedDeptId = $pdfExportDeptId ?? '';
@endphp

<div class="space-y-5" style="color-scheme: light dark;">

    {{-- Live Poller when job is active --}}
    @if(in_array($status, ['queued', 'processing']))
        <div wire:poll.750ms="checkExportProgress"></div>
    @endif

    {{-- STATE 1: IDLE / CONFIGURATION --}}
    @if($status === 'idle')
        <div class="space-y-4">
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #dcfce7; color: #047857; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h4 style="font-size: 13.5px; font-weight: 700; color: #064e3b; margin: 0 0 2px 0;">
                        Queued PDF Inventory Generation
                    </h4>
                    <p style="font-size: 11.5px; color: #334155; margin: 0; line-height: 1.4;">
                        Generating multi-page audit reports runs in the background queue so the browser never freezes. You can watch live progress or download as soon as it's ready.
                    </p>
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px;" class="dark:border-gray-800 dark:bg-gray-800/90 space-y-3">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #0f172a;" class="dark:text-white">
                    Select Department Scope:
                </label>
                <select
                    wire:model.live="pdfExportDeptId"
                    style="width: 100%; padding: 8px 12px; font-size: 13px; font-weight: 500; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; outline: none; cursor: pointer;"
                    class="dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100">
                    <option value="">All Departments (Complete Campus Inventory • 456+ Items)</option>
                    @foreach(\App\Models\Department::whereHas('assets')->withCount('assets')->orderBy('name')->get() as $dept)
                        <option value="{{ $dept->id }}">
                            {{ $dept->name }} ({{ $dept->assets_count }} items)
                        </option>
                    @endforeach
                </select>
                <p style="font-size: 11px; color: #64748b; margin: 0;">
                    Choose a specific department for a targeted audit or leave on "All Departments" for the full catalog.
                </p>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding-top: 6px;">
                <button
                    type="button"
                    x-on:click="$dispatch('close-modal', { id: 'fi-action-export_pdf_report' }); $wire.unmountAction();"
                    style="padding: 8px 16px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer;">
                    Cancel
                </button>

                <button
                    type="button"
                    wire:click="startQueuedPdfExport"
                    style="padding: 8px 20px; font-size: 13px; font-weight: 700; border-radius: 8px; border: none; background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(5, 150, 105, 0.25);">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Start Queued Generation</span>
                </button>
            </div>
        </div>
    @endif

    {{-- STATE 2: LIVE PROGRESS (QUEUED OR PROCESSING) --}}
    @if(in_array($status, ['queued', 'processing']))
        <div style="border-radius: 16px; border: 1px solid #e2e8f0; background: #ffffff; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; gap: 16px;" class="dark:border-gray-800 dark:bg-gray-800/90">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #059669; display: flex; align-items: center; gap: 6px;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block;" class="animate-pulse"></span>
                        Queue Worker Active
                    </span>
                    <h3 style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 4px 0 0 0;" class="dark:text-white">
                        Generating Asset Inventory PDF...
                    </h3>
                </div>

                <div style="text-align: right;">
                    <span style="font-size: 32px; font-weight: 900; color: #059669;">
                        {{ $progress }}%
                    </span>
                </div>
            </div>

            <!-- Animated Progress Bar -->
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <div style="width: 100%; background: #e2e8f0; border-radius: 999px; height: 14px; overflow: hidden; padding: 2px;" class="dark:bg-gray-900">
                    <div
                        style="height: 10px; border-radius: 999px; transition: width 0.35s ease-out; background: linear-gradient(90deg, #10b981 0%, #06b6d4 100%); width: {{ $progress }}%;"></div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: #64748b; font-weight: 600;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; color: #047857; font-weight: 700;">
                        <svg width="14" height="14" class="animate-spin" fill="none" viewBox="0 0 24 24" style="color: #059669;">
                            <circle opacity="0.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path opacity="0.75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ $step }}</span>
                    </span>

                    <span style="font-size: 11px; color: #94a3b8;">
                        Redis Queue #{{ substr($currentExportId, 0, 8) }}
                    </span>
                </div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; font-size: 11.5px; color: #475569;" class="dark:border-gray-700 dark:bg-gray-900/40">
                <p style="margin: 0; line-height: 1.4;">
                    Your report is being compiled by background workers. As soon as processing reaches 100%, the download will be ready automatically.
                </p>
            </div>
        </div>
    @endif

    {{-- STATE 3: COMPLETED / READY TO DOWNLOAD --}}
    @if($status === 'completed')
        <div style="border-radius: 16px; border: 1px solid #bbf7d0; background: #ffffff; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; gap: 16px;" class="dark:border-emerald-800 dark:bg-gray-800/90">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 48px; height: 48px; border-radius: 14px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #a7f3d0;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #059669; letter-spacing: 0.05em;">
                        Export Finished • 100% Complete
                    </span>
                    <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 2px 0 0 0;" class="dark:text-white">
                        Your PDF Inventory Report is Ready!
                    </h3>
                </div>
            </div>

            <!-- Report Details Card -->
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 14px 18px; display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px;">
                <div>
                    <span style="font-size: 10.5px; font-weight: 700; color: #047857; text-transform: uppercase;">File Name</span>
                    <div style="font-size: 12px; font-weight: 700; color: #0f172a; margin-top: 2px; word-break: break-all;" class="dark:text-white">
                        {{ $fileName }}
                    </div>
                </div>
                <div>
                    <span style="font-size: 10.5px; font-weight: 700; color: #047857; text-transform: uppercase;">Equipment Included</span>
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-top: 2px;" class="dark:text-white">
                        {{ number_format($totalItems) }} Hardware Items
                    </div>
                </div>
                <div>
                    <span style="font-size: 10.5px; font-weight: 700; color: #047857; text-transform: uppercase;">File Size</span>
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-top: 2px;" class="dark:text-white">
                        {{ round($fileSize / 1024, 1) }} KB
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 6px;">
                <button
                    type="button"
                    wire:click="cancelOrResetPdfExport"
                    style="padding: 8px 16px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer;">
                    Generate Another Scope
                </button>

                <button
                    type="button"
                    wire:click="downloadReadyPdf"
                    style="padding: 10px 24px; font-size: 13.5px; font-weight: 800; border-radius: 8px; border: none; background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 6px rgba(5, 150, 105, 0.3);">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Download PDF Now</span>
                </button>
            </div>
        </div>
    @endif

    {{-- STATE 4: FAILED / ERROR --}}
    @if($status === 'failed')
        <div style="border-radius: 14px; border: 1px solid #fecaca; background: #fef2f2; padding: 20px; display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; align-items: flex-start; gap: 10px;">
                <svg width="22" height="22" style="color: #dc2626; flex-shrink: 0; margin-top: 2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <h4 style="font-size: 14px; font-weight: 700; color: #991b1b; margin: 0 0 4px 0;">PDF Generation Failed</h4>
                    <p style="font-size: 12px; color: #b91c1c; margin: 0;">{{ $error ?: 'An unexpected error occurred while compiling the report.' }}</p>
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                <button
                    type="button"
                    wire:click="cancelOrResetPdfExport"
                    style="padding: 8px 16px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid #fecaca; background: #ffffff; color: #991b1b; cursor: pointer;">
                    Retry Export
                </button>
            </div>
        </div>
    @endif

</div>
