<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IT Helpdesk — HOD &amp; Departmental Complaints Report</title>
    <style>
        @page {
            margin: 10mm 10mm 12mm 10mm;
            size: a4 landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #1e293b;
            margin: 0;
            line-height: 1.35;
        }
        .header {
            border-bottom: 2px solid #92400e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            font-size: 16px;
            color: #92400e;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header .subtitle {
            font-size: 10.5px;
            color: #64748b;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 10px;
            font-size: 9.5px;
        }
        .meta-table td {
            padding: 2px 0;
        }
        .summary-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-bar td {
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 6px 8px;
            font-size: 8.5px;
            text-align: center;
        }
        .summary-bar strong {
            display: block;
            font-size: 11px;
            color: #78350f;
        }
        .section-heading {
            margin: 14px 0 6px 0;
            padding: 5px 8px;
            background: #f8fafc;
            border-left: 3px solid #92400e;
            font-size: 10px;
            font-weight: 700;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 10px;
            table-layout: fixed;
        }
        .data-table th {
            background-color: #92400e;
            color: #ffffff;
            font-weight: 600;
            text-align: left;
            padding: 6px 5px;
            font-size: 8.5px;
            border: 1px solid #92400e;
            vertical-align: middle;
        }
        .tickets-table th {
            background-color: #1e3a8a;
            border-color: #1e3a8a;
        }
        .data-table td {
            padding: 5px;
            border: 1px solid #e2e8f0;
            font-size: 8.5px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-it-hod { background-color: #dcfce7; color: #166534; }
        .badge-dept-hod { background-color: #fef3c7; color: #92400e; }
        .badge-active { background-color: #dcfce7; color: #166534; }
        .badge-inactive { background-color: #fee2e2; color: #991b1b; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-info { background-color: #e0f2fe; color: #075985; }
        .badge-success { background-color: #dcfce7; color: #166534; }
        .badge-secondary { background-color: #f1f5f9; color: #475569; }
        .sub-text {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .sub-date {
            font-weight: 600;
            color: #1e293b;
            font-size: 8px;
        }
        .sub-time {
            font-size: 7.5px;
            color: #64748b;
        }
        .sub-muted {
            font-size: 8px;
            color: #94a3b8;
            font-style: italic;
        }
        .tracking-id {
            font-weight: bold;
            color: #1e3a8a;
            font-size: 9px;
        }
        .resolution-summary {
            font-size: 8px;
            color: #0f172a;
            line-height: 1.25;
            background: #f1f5f9;
            padding: 3px 4px;
            border-left: 2px solid #1e3a8a;
            border-radius: 2px;
        }
        .footer {
            margin-top: 15px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 8px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $reportService = app(\App\Services\ReportExportService::class);
    @endphp

    <div class="header">
        <h1>IT Helpdesk &amp; Service Desk Portal — HOD &amp; Departmental Complaints Report</h1>
        <div class="subtitle">Heads of Department Overview &amp; Complete Complaints of Department Employees / Users</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;"><strong>Generated By:</strong> {{ $authUser->name }} ({{ $authUser->designation ?? ($authUser->isItHod() ? 'IT HOD' : ($authUser->isDepartmentHod() ? 'Department HOD' : 'Administrator')) }})</td>
            <td style="width: 50%; text-align: right;"><strong>Date &amp; Time (PKT):</strong> {{ $generatedAt }}</td>
        </tr>
        <tr>
            <td><strong>Scope:</strong> {{ $authUser->isDepartmentHod() && ! $authUser->isItHod() && ! $authUser->isSuperAdmin() ? ($authUser->department?->name ?? 'My Department') : ($hods->count() === 1 ? $hods->first()->name . ' (' . ($hods->first()->department?->name ?? 'Individual HOD') . ')' : 'Organization-Wide (All HODs & Department Complaints)') }}</td>
            <td style="text-align: right;"><strong>Total HODs:</strong> {{ $hods->count() }} &nbsp;|&nbsp; <strong>Total Complaints:</strong> {{ $totalDeptComplaints }}</td>
        </tr>
    </table>

    <table class="summary-bar">
        <tr>
            <td><strong>{{ $hods->count() }}</strong>Total HODs</td>
            <td><strong>{{ $hods->filter(fn ($u) => $u->isItHod())->count() }}</strong>IT HODs</td>
            <td><strong>{{ $hods->filter(fn ($u) => ! $u->isItHod())->count() }}</strong>Department HODs</td>
            <td><strong>{{ $totalDeptComplaints }}</strong>Total Complaints</td>
            <td><strong>{{ $totalDeptOpen }}</strong>Open / Active</td>
            <td><strong>{{ $totalDeptClosed }}</strong>Closed / Resolved</td>
        </tr>
    </table>

    <div class="section-heading">HOD Summary Overview</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 17%;">HOD Name &amp; Username</th>
                <th style="width: 13%;">Designation</th>
                <th style="width: 16%;">Department</th>
                <th style="width: 11%;">HOD Role</th>
                <th style="width: 16%;">Email &amp; Contact</th>
                <th style="width: 16%;">Department Complaints</th>
                <th style="width: 7%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hods as $index => $hod)
                @php
                    $stats = $deptStats[$hod->id] ?? ['total' => 0, 'open' => 0, 'closed' => 0, 'overdue' => 0];
                    $rate = $stats['total'] > 0 ? round(($stats['closed'] / $stats['total']) * 100, 1) : 0;
                    $isItHod = $hod->isItHod();
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <div style="font-weight: 700; color: #0f172a;">{{ $hod->name }}</div>
                        <div class="sub-text">{{ '@' . $hod->username }}</div>
                    </td>
                    <td>{{ $hod->designation ?? 'Head of Department' }}</td>
                    <td>{{ $hod->department?->name ?? 'N/A' }}</td>
                    <td>
                        <span class="badge {{ $isItHod ? 'badge-it-hod' : 'badge-dept-hod' }}">
                            {{ $isItHod ? 'IT HOD' : 'Department HOD' }}
                        </span>
                    </td>
                    <td>
                        <div>{{ $hod->email ?? 'N/A' }}</div>
                        @if($hod->phone)
                            <div class="sub-text">Ext/Ph: {{ $hod->phone }}</div>
                        @endif
                    </td>
                    <td>
                        <div>Total: <strong>{{ $stats['total'] }}</strong> &bull; Open: <strong>{{ $stats['open'] }}</strong></div>
                        <div class="sub-text">Closed: <strong>{{ $stats['closed'] }}</strong> ({{ $rate }}%) &bull; Overdue: <strong style="color: #b91c1c;">{{ $stats['overdue'] }}</strong></div>
                    </td>
                    <td>
                        <span class="badge {{ $hod->is_active ? 'badge-active' : 'badge-inactive' }}">
                            {{ $hod->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 15px; color: #64748b;">No HOD accounts found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @foreach($hods as $hod)
        @php
            $tickets = $hodTickets[$hod->id] ?? collect();
        @endphp
        <div class="section-heading">
            All Complaints Under {{ $hod->name }} ({{ $hod->department?->name ?? 'No Department' }}) — {{ $tickets->count() }} {{ Str::plural('Complaint', $tickets->count()) }}
        </div>
        <table class="data-table tickets-table">
            <thead>
                <tr>
                    <th style="width: 11%;">Tracking ID &amp; Complaint Time</th>
                    <th style="width: 17%;">Title &amp; Employee / User</th>
                    <th style="width: 10%;">Category</th>
                    <th style="width: 7%;">Priority</th>
                    <th style="width: 9%;">Status</th>
                    <th style="width: 14%;">Assigned Users (PKT)</th>
                    <th style="width: 9%;">Processed (PKT)</th>
                    <th style="width: 11%;">Completed &amp; Duration</th>
                    <th style="width: 12%;">Final Result / Resolution</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    @php
                        $completedDate = $ticket->completed_at ?? $ticket->confirmed_resolved_at ?? $ticket->closed_at;
                        $assignedLabel = $reportService->getAssignedUsersLabel($ticket);
                        $solvingDuration = $reportService->getSolvingDuration($ticket);
                        $prioClass = match(strtolower($ticket->priority)) {
                            'critical', 'high' => 'badge-danger',
                            'medium' => 'badge-warning',
                            default => 'badge-secondary',
                        };
                        $statusClass = match($ticket->status) {
                            'closed' => 'badge-success',
                            'awaiting_confirmation' => 'badge-info',
                            'in_progress', 'assigned' => 'badge-warning',
                            'reopened', 'cancelled' => 'badge-danger',
                            default => 'badge-secondary',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="tracking-id">{{ $ticket->tracking_id }}</div>
                            @if($ticket->submitted_at)
                                <div class="sub-date" style="margin-top: 2px;">{{ $ticket->submitted_at->timezone('Asia/Karachi')->format('d/m/Y') }}</div>
                                <div class="sub-time">{{ $ticket->submitted_at->timezone('Asia/Karachi')->format('h:i A') }} PKT</div>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #0f172a;">{{ Str::limit($ticket->title, 45) }}</div>
                            <div class="sub-text">User: <strong>{{ $ticket->complainant?->name ?? 'N/A' }}</strong> ({{ $ticket->complainant?->designation ?? 'Staff' }})</div>
                        </td>
                        <td>{{ $ticket->category?->name ?? 'N/A' }}</td>
                        <td><span class="badge {{ $prioClass }}">{{ ucfirst($ticket->priority) }}</span></td>
                        <td><span class="badge {{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span></td>
                        <td>
                            <div style="font-weight: 600; color: #0f172a;">{{ $assignedLabel }}</div>
                            @if($ticket->assigned_at)
                                <div class="sub-date" style="margin-top: 2px;">{{ $ticket->assigned_at->timezone('Asia/Karachi')->format('d/m/Y') }}</div>
                                <div class="sub-time">{{ $ticket->assigned_at->timezone('Asia/Karachi')->format('h:i A') }} PKT</div>
                            @elseif($assignedLabel === 'Unassigned')
                                <div class="sub-muted">Not Assigned</div>
                            @endif
                        </td>
                        <td>
                            @if($ticket->work_started_at)
                                <div class="sub-date">{{ $ticket->work_started_at->timezone('Asia/Karachi')->format('d/m/Y') }}</div>
                                <div class="sub-time">{{ $ticket->work_started_at->timezone('Asia/Karachi')->format('h:i A') }} PKT</div>
                            @else
                                <div class="sub-muted">Pending Start</div>
                            @endif
                        </td>
                        <td>
                            @if($completedDate)
                                <div class="sub-date">{{ $completedDate->timezone('Asia/Karachi')->format('d/m/Y') }}</div>
                                <div class="sub-time">{{ $completedDate->timezone('Asia/Karachi')->format('h:i A') }} PKT</div>
                            @else
                                <div class="sub-muted">In Progress</div>
                            @endif
                            <div class="sub-date" style="margin-top: 3px; color: #065f46;">Duration: {{ $solvingDuration }}</div>
                        </td>
                        <td>
                            @if($ticket->resolution_summary)
                                <div class="resolution-summary">{{ Str::limit($ticket->resolution_summary, 110) }}</div>
                            @elseif($ticket->status === 'closed')
                                <div style="color: #166534; font-weight: 600; font-size: 8px;">Confirmed Resolved</div>
                            @elseif($ticket->status === 'awaiting_confirmation')
                                <div style="color: #0369a1; font-weight: 600; font-size: 8px;">Work Done (Pending Confirm)</div>
                            @else
                                <div class="sub-muted">In Progress</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 10px; color: #64748b;">No complaints recorded for this department.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        Confidential — Internal Organizational Use Only — Generated from IT Helpdesk System &bull; All timestamps in Pakistan Standard Time (PKT)
    </div>
</body>
</html>
