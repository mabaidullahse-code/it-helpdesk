<x-filament-panels::page>
    <style>
        .uhs-rep-card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .dark .uhs-rep-card {
            border-color: #1e293b;
            background: #0f172a;
            box-shadow: 0 1px 3px rgba(0,0,0,0.35);
        }
        .uhs-rep-kpi-neutral { border: 1px solid #e2e8f0; background: #ffffff; }
        .dark .uhs-rep-kpi-neutral { border-color: #1e293b; background: #0f172a; }
        .uhs-rep-kpi-neutral .uhs-rep-kpi-label { color: #64748b; }
        .dark .uhs-rep-kpi-neutral .uhs-rep-kpi-label { color: #94a3b8; }
        .uhs-rep-kpi-neutral .uhs-rep-kpi-val { color: #0f172a; }
        .dark .uhs-rep-kpi-neutral .uhs-rep-kpi-val { color: #f8fafc; }

        .uhs-rep-kpi-sky { border: 1px solid #bae6fd; background: #f0f9ff; }
        .dark .uhs-rep-kpi-sky { border-color: rgba(56, 189, 248, 0.3); background: rgba(12, 74, 110, 0.25); }
        .uhs-rep-kpi-red { border: 1px solid #fecaca; background: #fef2f2; }
        .dark .uhs-rep-kpi-red { border-color: rgba(248, 113, 113, 0.3); background: rgba(127, 29, 29, 0.25); }
        .uhs-rep-kpi-purple { border: 1px solid #e9d5ff; background: #faf5ff; }
        .dark .uhs-rep-kpi-purple { border-color: rgba(192, 132, 252, 0.3); background: rgba(88, 28, 135, 0.25); }
        .uhs-rep-kpi-amber { border: 1px solid #fde68a; background: #fffbeb; }
        .dark .uhs-rep-kpi-amber { border-color: rgba(251, 191, 36, 0.3); background: rgba(120, 53, 15, 0.25); }
        .uhs-rep-kpi-emerald { border: 1px solid #a7f3d0; background: #ecfdf5; }
        .dark .uhs-rep-kpi-emerald { border-color: rgba(52, 211, 153, 0.3); background: rgba(6, 78, 59, 0.25); }

        .uhs-rep-th-row {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .dark .uhs-rep-th-row {
            background: #1e293b;
            border-bottom-color: #334155;
            color: #cbd5e1;
        }
        .uhs-rep-tr { border-bottom: 1px solid #f1f5f9; color: #334155; }
        .dark .uhs-rep-tr { border-bottom-color: #1e293b; color: #cbd5e1; }
        .uhs-rep-text-strong { color: #0f172a; }
        .dark .uhs-rep-text-strong { color: #f8fafc; }
        .uhs-rep-text-muted { color: #64748b; }
        .dark .uhs-rep-text-muted { color: #94a3b8; }
        .uhs-rep-res-box {
            font-size: 12px;
            color: #0f172a;
            line-height: 1.35;
            background: #f8fafc;
            padding: 4px 8px;
            border-left: 3px solid #1e3a8a;
            border-radius: 4px;
        }
        .dark .uhs-rep-res-box {
            color: #e2e8f0;
            background: #1e293b;
            border-left-color: #38bdf8;
        }
    </style>

    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Filter Form -->
        <div class="uhs-rep-card" style="padding: 1.25rem;">
            <form wire:submit="applyFilters" style="display: flex; flex-direction: column; gap: 1rem;">
                {{ $this->form }}
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.5rem;">
                    <x-filament::button type="submit" color="primary">
                        Apply Report Filters
                    </x-filament::button>
                </div>
            </form>
        </div>

        <!-- KPI Statistic Cards -->
        @php $stats = $this->stats; @endphp
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem;">
            <div class="uhs-rep-kpi-neutral" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div class="uhs-rep-kpi-label" style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Total Complaints</div>
                <div class="uhs-rep-kpi-val" style="margin-top: 6px; font-size: 1.5rem; font-weight: 800;">{{ $stats['total'] }}</div>
            </div>

            <div class="uhs-rep-kpi-sky" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 11px; font-weight: 700; color: #0284c7; text-transform: uppercase; letter-spacing: 0.05em;">Active / Open</div>
                <div style="margin-top: 6px; font-size: 1.5rem; font-weight: 800; color: #0ea5e9;">{{ $stats['open'] }}</div>
            </div>

            <div class="uhs-rep-kpi-red" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 11px; font-weight: 700; color: #ef4444; text-transform: uppercase; letter-spacing: 0.05em;">Overdue / SLA Alert</div>
                <div style="margin-top: 6px; font-size: 1.5rem; font-weight: 800; color: #f87171;">{{ $stats['overdue'] }}</div>
            </div>

            <div class="uhs-rep-kpi-purple" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 11px; font-weight: 700; color: #a855f7; text-transform: uppercase; letter-spacing: 0.05em;">Awaiting Confirm</div>
                <div style="margin-top: 6px; font-size: 1.5rem; font-weight: 800; color: #c084fc;">{{ $stats['confirmation'] }}</div>
            </div>

            <div class="uhs-rep-kpi-amber" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 11px; font-weight: 700; color: #f59e0b; text-transform: uppercase; letter-spacing: 0.05em;">Reopened</div>
                <div style="margin-top: 6px; font-size: 1.5rem; font-weight: 800; color: #fbbf24;">{{ $stats['reopened'] }}</div>
            </div>

            <div class="uhs-rep-kpi-emerald" style="border-radius: 12px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 11px; font-weight: 700; color: #10b981; text-transform: uppercase; letter-spacing: 0.05em;">Confirmed Closed</div>
                <div style="margin-top: 6px; font-size: 1.5rem; font-weight: 800; color: #34d399;">{{ $stats['closed'] }} ({{ $stats['rate'] }}%)</div>
            </div>
        </div>

        <!-- Filtered Records Data Table -->
        <div class="uhs-rep-card" style="overflow: hidden;">
            <div style="padding: 12px 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.2); display: flex; align-items: center; justify-content: space-between;">
                <h3 class="uhs-rep-text-strong" style="margin: 0; font-size: 0.9375rem; font-weight: 700;">
                    Filtered Complaint Records (Preview)
                </h3>
                <span class="uhs-rep-text-muted" style="font-size: 12px;">Showing up to 15 recent filtered entries</span>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr class="uhs-rep-th-row">
                            <th style="padding: 10px 14px;">Tracking ID &amp; Complaint Time</th>
                            <th style="padding: 10px 14px;">Title &amp; Complainant</th>
                            <th style="padding: 10px 14px;">Department</th>
                            <th style="padding: 10px 14px;">Category</th>
                            <th style="padding: 10px 14px;">Priority</th>
                            <th style="padding: 10px 14px;">Status</th>
                            <th style="padding: 10px 14px;">Assigned Users (PKT)</th>
                            <th style="padding: 10px 14px;">Processed (PKT)</th>
                            <th style="padding: 10px 14px;">Completed &amp; Duration</th>
                            <th style="padding: 10px 14px;">Final Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->recentTickets as $ticket)
                            @php
                                $completedDate = $ticket->completed_at ?? $ticket->confirmed_resolved_at ?? $ticket->closed_at;
                                $reportService = app(\App\Services\ReportExportService::class);
                                $assignedLabel = $reportService->getAssignedUsersLabel($ticket);
                                $solvingDuration = $reportService->getSolvingDuration($ticket);
                            @endphp
                            <tr class="uhs-rep-tr">
                                <td style="padding: 10px 14px; font-weight: 700; color: #10b981; vertical-align: top;">
                                    <a href="{{ url('/admin/tickets/' . $ticket->id) }}" style="color: inherit; text-decoration: none;">
                                        {{ $ticket->tracking_id }}
                                    </a>
                                    @if($ticket->submitted_at)
                                        <div class="uhs-rep-text-muted" style="font-size: 11px; font-weight: 400; margin-top: 3px;">
                                            Sub: {{ $ticket->submitted_at->timezone('Asia/Karachi')->format('d/m/Y h:i A') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="uhs-rep-text-strong" style="padding: 10px 14px; font-weight: 600; vertical-align: top;">
                                    {{ Str::limit($ticket->title, 35) }}
                                    <div class="uhs-rep-text-muted" style="font-size: 11px; font-weight: 400; margin-top: 2px;">
                                        By: {{ $ticket->complainant?->name ?? 'N/A' }}
                                    </div>
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top;">{{ $ticket->department?->name }}</td>
                                <td style="padding: 10px 14px; vertical-align: top;">{{ $ticket->category?->name }}</td>
                                <td style="padding: 10px 14px; vertical-align: top;">
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700;
                                        @if($ticket->priority === 'critical') background: #fee2e2; color: #991b1b;
                                        @elseif($ticket->priority === 'high') background: #fef3c7; color: #92400e;
                                        @elseif($ticket->priority === 'medium') background: #e0f2fe; color: #0369a1;
                                        @else background: #f1f5f9; color: #475569; @endif">
                                        {{ ucfirst($ticket->priority) }}
                                    </span>
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top;">
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700;
                                        @if($ticket->status === 'closed') background: #dcfce7; color: #166534;
                                        @elseif($ticket->status === 'reopened') background: #fee2e2; color: #991b1b;
                                        @elseif($ticket->status === 'in_progress') background: #e0f2fe; color: #0369a1;
                                        @elseif($ticket->status === 'awaiting_confirmation') background: #f3e8ff; color: #6b21a8;
                                        @else background: #f1f5f9; color: #475569; @endif">
                                        {{ ucwords(str_replace('_', ' ', $ticket->status)) }}
                                    </span>
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top;">
                                    <div class="uhs-rep-text-strong" style="font-weight: 600;">{{ $assignedLabel }}</div>
                                    @if($ticket->assigned_at)
                                        <div class="uhs-rep-text-muted" style="font-size: 11px; margin-top: 2px;">
                                            {{ $ticket->assigned_at->timezone('Asia/Karachi')->format('d/m/Y h:i A') }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top;">
                                    @if($ticket->work_started_at)
                                        <div class="uhs-rep-text-strong" style="font-size: 12px; font-weight: 500;">
                                            {{ $ticket->work_started_at->timezone('Asia/Karachi')->format('d/m/Y h:i A') }}
                                        </div>
                                    @else
                                        <span style="font-size: 11px; color: #94a3b8; font-style: italic;">Pending Start</span>
                                    @endif
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top;">
                                    @if($completedDate)
                                        <div class="uhs-rep-text-strong" style="font-size: 12px; font-weight: 500;">
                                            {{ $completedDate->timezone('Asia/Karachi')->format('d/m/Y h:i A') }}
                                        </div>
                                    @else
                                        <span style="font-size: 11px; color: #94a3b8; font-style: italic;">In Progress</span>
                                    @endif
                                    <div style="font-size: 11px; font-weight: 700; color: #10b981; margin-top: 3px;">
                                        Duration: {{ $solvingDuration }}
                                    </div>
                                </td>
                                <td style="padding: 10px 14px; vertical-align: top; max-width: 220px;">
                                    @if($ticket->resolution_summary)
                                        <div class="uhs-rep-res-box">
                                            {{ Str::limit($ticket->resolution_summary, 90) }}
                                        </div>
                                    @elseif($ticket->status === 'closed')
                                        <span style="color: #166534; font-weight: 600; font-size: 12px;">Confirmed Resolved</span>
                                    @elseif($ticket->status === 'awaiting_confirmation')
                                        <span style="color: #0284c7; font-weight: 600; font-size: 12px;">Work Done (Pending Confirm)</span>
                                    @else
                                        <span style="font-size: 11px; color: #94a3b8; font-style: italic;">Troubleshooting in progress</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="padding: 24px; text-align: center; color: #94a3b8; font-style: italic;">
                                    No records match the current filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
