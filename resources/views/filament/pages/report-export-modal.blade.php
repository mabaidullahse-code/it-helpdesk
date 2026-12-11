@php
    $status = $reportExportStatus ?? 'idle';
    $progress = $reportExportProgress ?? 0;
    $step = $reportExportStep ?? 'Initializing...';
    $fileName = $reportExportFileName ?? '';
    $fileSize = $reportExportFileSize ?? 0;
    $totalItems = $reportExportTotalItems ?? 0;
    $error = $reportExportError ?? null;
    $reportType = $reportExportType ?? 'tickets_pdf';

    $typeLabel = match ($reportType) {
        'tickets_excel' => 'Complaints Report (Excel .xlsx)',
        'tickets_csv' => 'Complaints Report (CSV)',
        'users_pdf' => 'Users Directory Report (PDF)',
        'hod_pdf' => 'HOD & Departmental Complaints Report (PDF)',
        default => 'Official Complaints Report (PDF)',
    };
@endphp

<div class="space-y-4" style="color-scheme: light dark;">
    @if(in_array($status, ['queued', 'processing'], true))
        <div wire:poll.750ms="checkReportExportProgress"></div>
    @endif

    @if($status === 'idle')
        <div class="space-y-4">
            <div style="border-radius: 12px; padding: 14px 16px; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.08);">
                <div style="font-size: 13.5px; font-weight: 700; color: #059669;">
                    {{ $typeLabel }}
                </div>
                <p style="font-size: 12px; margin: 4px 0 0 0; opacity: 0.85;">
                    Report generation runs in the background queue so large datasets never time out.
                </p>
            </div>

            @if(in_array($reportType, ['tickets_pdf', 'tickets_excel', 'tickets_csv'], true))
                <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 10px; border: 1px solid rgba(148, 163, 184, 0.3); cursor: pointer;">
                    <input type="checkbox" wire:model.live="reportExportAllTime" style="width: 16px; height: 16px; accent-color: #059669;" />
                    <div>
                        <div style="font-size: 13px; font-weight: 700;">Export Complete History (Without Date Filter)</div>
                        <div style="font-size: 11.5px; opacity: 0.75;">Includes all complaints from start to end, ignoring From Date / To Date filters.</div>
                    </div>
                </label>
            @endif

            @if($reportType === 'users_pdf')
                <div class="space-y-3" style="padding: 12px; border-radius: 10px; border: 1px solid rgba(148, 163, 184, 0.3);">
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;">Filter by Role</label>
                        <select wire:model.live="reportExportUserRole" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(148, 163, 184, 0.4); font-size: 13px;">
                            <option value="all">All Roles</option>
                            <option value="department_hod">HOD (Department / IT HOD)</option>
                            <option value="it_technician">IT Support Technician</option>
                            <option value="employee">Department Employee / Complainant</option>
                            @if(auth()->user()?->isSuperAdmin())
                                <option value="super_admin">Super Administrator</option>
                            @endif
                        </select>
                    </div>

                    @if(!(auth()->user()?->isDepartmentHod() && !auth()->user()?->isItHod() && !auth()->user()?->isSuperAdmin()))
                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;">Department</label>
                            <select wire:model.live="reportExportUserDeptId" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(148, 163, 184, 0.4); font-size: 13px;">
                                <option value="">All Departments (Organization-Wide)</option>
                                @foreach(\App\Models\Department::where('is_active', true)->orderBy('name')->get() as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;">Account Status</label>
                        <select wire:model.live="reportExportUserStatus" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(148, 163, 184, 0.4); font-size: 13px;">
                            <option value="all">All Accounts</option>
                            <option value="active">Active Only</option>
                            <option value="inactive">Inactive Only</option>
                        </select>
                    </div>
                </div>
            @endif

            @if($reportType === 'hod_pdf')
                <div class="space-y-3" style="padding: 12px; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.08);">
                    @if(auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod())
                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;">Select HOD Report Scope</label>
                            <select wire:model.live="reportExportHodId" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(148, 163, 184, 0.4); font-size: 13px;">
                                <option value="">All HODs (Complete Organization-Wide Report)</option>
                                @foreach(\App\Models\User::query()->with('department')->whereNotIn('username', \App\Models\User::HIDDEN_USERNAMES)->where(fn ($q) => $q->whereIn('role', ['department_hod', 'Department HOD'])->orWhereHas('roles', fn ($rq) => $rq->whereIn('name', ['department_hod', 'Department HOD'])))->orderBy('name')->get() as $hodOption)
                                    <option value="{{ $hodOption->id }}">
                                        {{ $hodOption->name }} ({{ $hodOption->department?->name ?? 'No Department' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" wire:model.live="reportExportAllTime" style="width: 16px; height: 16px; accent-color: #059669;" />
                        <div>
                            <div style="font-size: 12.5px; font-weight: 700;">Export Complete History (Without Date Filter)</div>
                            <div style="font-size: 11px; opacity: 0.75;">Includes all complaints from start to end for the selected HOD(s).</div>
                        </div>
                    </label>
                </div>
            @endif

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 4px;">
                <button type="button" wire:click="startQueuedReportExport"
                    style="padding: 9px 18px; font-size: 13px; font-weight: 700; border-radius: 8px; border: none; background: #059669; color: #ffffff; cursor: pointer;">
                    Start Queued Generation
                </button>
            </div>
        </div>
    @endif

    @if(in_array($status, ['queued', 'processing'], true))
        <div class="space-y-3" style="padding: 16px; border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 14px; font-weight: 700;">Compiling {{ $typeLabel }}...</div>
                <div style="font-size: 22px; font-weight: 800; color: #059669;">{{ $progress }}%</div>
            </div>
            <div style="width: 100%; height: 10px; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                <div style="height: 100%; width: {{ $progress }}%; background: #059669; transition: width 0.3s ease;"></div>
            </div>
            <div style="font-size: 12px; opacity: 0.8;">{{ $step }}</div>
        </div>
    @endif

    @if($status === 'completed')
        <div class="space-y-3" style="padding: 16px; border-radius: 12px; border: 1px solid rgba(16, 185, 129, 0.4); background: rgba(16, 185, 129, 0.08);">
            <div style="font-size: 15px; font-weight: 800; color: #059669;">Report Ready for Download</div>
            <div style="font-size: 12px; opacity: 0.85;">
                File: <strong>{{ $fileName }}</strong> &bull;
                Records: <strong>{{ $totalItems }}</strong> &bull;
                Size: <strong>{{ $fileSize > 0 ? number_format($fileSize / 1024, 1) . ' KB' : 'Ready' }}</strong>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 6px;">
                <button type="button" wire:click="cancelOrResetReportExport"
                    style="padding: 8px 14px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid rgba(148, 163, 184, 0.4); background: transparent; cursor: pointer;">
                    Generate Another
                </button>
                <button type="button" wire:click="downloadReadyReport"
                    style="padding: 9px 18px; font-size: 13px; font-weight: 700; border-radius: 8px; border: none; background: #059669; color: #ffffff; cursor: pointer;">
                    Download Report
                </button>
            </div>
        </div>
    @endif

    @if($status === 'failed')
        <div class="space-y-3" style="padding: 16px; border-radius: 12px; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.08);">
            <div style="font-size: 14px; font-weight: 700; color: #dc2626;">Report Generation Failed</div>
            <div style="font-size: 12px;">{{ $error ?: 'An unexpected error occurred while generating the report.' }}</div>
            <div style="display: flex; justify-content: flex-end;">
                <button type="button" wire:click="cancelOrResetReportExport"
                    style="padding: 8px 14px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.4); background: transparent; cursor: pointer;">
                    Try Again
                </button>
            </div>
        </div>
    @endif
</div>
