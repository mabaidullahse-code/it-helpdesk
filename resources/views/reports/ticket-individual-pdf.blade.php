<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complaint Ticket Report - {{ $ticket->tracking_id }}</title>
    <style>
        @page {
            margin: 18mm 15mm 18mm 15mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        /* Institutional Header */
        .institution-header {
            width: 100%;
            border-bottom: 2.5px solid #065f46;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .institution-header table {
            width: 100%;
            border-collapse: collapse;
        }
        .institution-header td {
            vertical-align: middle;
            padding: 0;
        }
        .logo-cell {
            width: 75px;
            text-align: left;
        }
        .logo-cell img {
            width: 68px;
            height: auto;
            display: block;
        }
        .title-cell {
            padding-left: 12px !important;
            text-align: left;
        }
        .title-main {
            font-size: 17px;
            font-weight: 800;
            color: #064e3b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
            line-height: 1.2;
        }
        .title-sub {
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .title-department {
            font-size: 9.5px;
            color: #475569;
            margin-top: 2px;
        }
        .meta-cell {
            width: 160px;
            text-align: right;
            vertical-align: top !important;
        }
        .meta-badge {
            display: inline-block;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-date {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 4px;
        }

        /* Banner Box */
        .tracking-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #059669;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .tracking-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .tracking-id {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            font-family: 'Courier New', Courier, monospace;
            letter-spacing: 0.5px;
        }
        .ticket-title {
            font-size: 12px;
            font-weight: 700;
            color: #1e293b;
            margin-top: 3px;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .badge-status {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        .badge-priority-critical {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .badge-priority-high {
            background-color: #ffedd5;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }
        .badge-priority-medium {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .badge-priority-low {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        /* Section Title */
        .section-title {
            font-size: 10.5px;
            font-weight: 700;
            color: #064e3b;
            background-color: #f0fdf4;
            border-left: 3px solid #059669;
            padding: 4px 8px;
            margin-top: 12px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        /* Two-Column Detail Tables */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .info-table td {
            padding: 4px 7px;
            vertical-align: top;
            font-size: 9.5px;
            border: 1px solid #e2e8f0;
        }
        .info-table td.label {
            width: 22%;
            font-weight: 700;
            color: #334155;
            background-color: #f8fafc;
        }
        .info-table td.value {
            width: 78%;
            color: #0f172a;
        }

        /* Timeline Audit Table */
        .timeline-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .timeline-table th {
            background-color: #f1f5f9;
            color: #334155;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .timeline-table td {
            padding: 4px 6px;
            border: 1px solid #e2e8f0;
            font-size: 8.5px;
            vertical-align: top;
        }
        .timeline-table tr:nth-child(even) td {
            background-color: #fcfcfd;
        }

        /* Signatures block */
        .signatures-box {
            width: 100%;
            margin-top: 55px;
            border-collapse: collapse;
        }
        .signatures-box td {
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 12px;
        }
        .sign-line {
            border-top: 1.5px dashed #475569;
            padding-top: 6px;
            font-size: 8.5px;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
            text-transform: uppercase;
        }
        .sign-role {
            font-size: 8px;
            color: #64748b;
        }

        /* Footer */
        .footer {
            margin-top: 18px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 8px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/uhs-brand-logo.png');
        $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;
        $priorityClass = match($ticket->priority) {
            'critical' => 'badge-priority-critical',
            'high' => 'badge-priority-high',
            'low' => 'badge-priority-low',
            default => 'badge-priority-medium',
        };
    @endphp

    <!-- INSTITUTIONAL HEADER -->
    <div class="institution-header">
        <table>
            <tr>
                <td class="logo-cell">
                    @if($logoBase64)
                        <img src="data:image/png;base64,{{ $logoBase64 }}" alt="UHS Logo">
                    @endif
                </td>
                <td class="title-cell">
                    <div class="title-main">University of Health Sciences</div>
                    <div class="title-sub">IT Helpdesk &amp; Technical Support Services</div>
                    <div class="title-department">Directorate of IT &bull; Hardware &amp; Networking Division &bull; Lahore</div>
                </td>
                <td class="meta-cell">
                    <span class="meta-badge">Official Report</span>
                    <div class="meta-date">Date: {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- TRACKING SUMMARY BOX -->
    <div class="tracking-box">
        <table>
            <tr>
                <td style="width: 70%;">
                    <div class="tracking-id">{{ $ticket->tracking_id }}</div>
                    <div class="ticket-title">{{ $ticket->title }}</div>
                </td>
                <td style="width: 30%; text-align: right; vertical-align: middle;">
                    <span class="badge badge-status">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span>
                    <span class="badge {{ $priorityClass }}">{{ ucfirst($ticket->priority) }} Priority</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- COMPLAINANT & LOCATION -->
    <div class="section-title">1. Complainant &amp; Location Details</div>
    <table class="info-table">
        <tr>
            <td class="label">Complainant:</td>
            <td class="value">
                <strong>{{ $ticket->complainant?->name ?: 'N/A' }}</strong>
                @if($ticket->complainant?->designation)
                    &bull; {{ $ticket->complainant->designation }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Department:</td>
            <td class="value">{{ $ticket->department?->name ?: 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Contact / Extension:</td>
            <td class="value">{{ $ticket->contact_number ?: ($ticket->complainant?->phone ?: 'N/A') }}</td>
        </tr>
        <tr>
            <td class="label">Physical Location:</td>
            <td class="value">
                {{ $ticket->location ?: 'Main Campus' }}
                @if($ticket->room_number)
                    &bull; Room / Office: <strong>{{ $ticket->room_number }}</strong>
                @endif
            </td>
        </tr>
    </table>

    <!-- INCIDENT DETAILS -->
    <div class="section-title">2. Technical Incident Specification</div>
    <table class="info-table">
        <tr>
            <td class="label">Service Category:</td>
            <td class="value">
                <strong>{{ $ticket->category?->name ?: 'General' }}</strong>
                @if($ticket->subcategory)
                    / {{ $ticket->subcategory->name }}
                @endif
            </td>
        </tr>
        @if($ticket->asset_tag_or_serial || $ticket->asset)
        <tr>
            <td class="label">Hardware Asset / Serial:</td>
            <td class="value">{{ $ticket->asset_tag_or_serial ?: ($ticket->asset?->name . ' [' . $ticket->asset?->asset_tag . ']') }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Issue Description:</td>
            <td class="value" style="line-height: 1.5;">{{ $ticket->description }}</td>
        </tr>
        @if($ticket->additional_info)
        <tr>
            <td class="label">Additional Notes:</td>
            <td class="value">{{ $ticket->additional_info }}</td>
        </tr>
        @endif
    </table>

    <!-- RESOLUTION DETAILS -->
    <div class="section-title">3. Assignment &amp; Technical Resolution</div>
    <table class="info-table">
        <tr>
            <td class="label">Assigned Staff:</td>
            <td class="value">
                @if($ticket->activeAssignments->isNotEmpty())
                    @foreach($ticket->activeAssignments as $assignment)
                        <div style="margin-bottom: 3px;">
                            <strong>{{ $assignment->technician?->name }}</strong>
                            ({{ $assignment->technician?->designation ?: 'IT Staff' }})
                            &mdash; <strong>Status:</strong> {{ $assignment->status_label }}
                            @if($assignment->remarks)
                                <div style="font-size: 8pt; color: #475569; padding-left: 8px;">&bull; Note: {{ $assignment->remarks }}</div>
                            @endif
                        </div>
                    @endforeach
                @elseif($ticket->assignedTechnician)
                    <strong>{{ $ticket->assignedTechnician->name }}</strong> ({{ $ticket->assignedTechnician->designation ?: 'IT Staff' }})
                @else
                    <span style="color: #64748b; font-style: italic;">Pending Assignment</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Submitted Date &amp; Time:</td>
            <td class="value">{{ $ticket->submitted_at ? $ticket->submitted_at->timezone('Asia/Karachi')->format('d M Y, h:i A') . ' PKT' : 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Assigned Date &amp; Time:</td>
            <td class="value">{{ $ticket->assigned_at ? $ticket->assigned_at->timezone('Asia/Karachi')->format('d M Y, h:i A') . ' PKT' : 'Pending' }}</td>
        </tr>
        <tr>
            <td class="label">Work Started:</td>
            <td class="value">{{ $ticket->work_started_at ? $ticket->work_started_at->timezone('Asia/Karachi')->format('d M Y, h:i A') . ' PKT' : 'Not Started' }}</td>
        </tr>
        <tr>
            <td class="label">Work Completed Date:</td>
            <td class="value">{{ $ticket->completed_at ? $ticket->completed_at->timezone('Asia/Karachi')->format('d M Y, h:i A') . ' PKT' : ($ticket->isClosed() ? 'Closed' : 'In Progress') }}</td>
        </tr>
        @if($ticket->confirmed_resolved_at)
        <tr>
            <td class="label">Complainant Confirmed:</td>
            <td class="value" style="color: #065f46; font-weight: 700;">
                [Confirmed] on {{ $ticket->confirmed_resolved_at->timezone('Asia/Karachi')->format('d M Y, h:i A') }} PKT
            </td>
        </tr>
        @endif
        @if($ticket->resolution_summary)
        <tr>
            <td class="label" style="background-color: #ecfdf5; color: #064e3b;">Action Taken / Resolution:</td>
            <td class="value" style="background-color: #f0fdf4; color: #064e3b; font-weight: 700; line-height: 1.5;">
                {{ $ticket->resolution_summary }}
            </td>
        </tr>
        @endif
        @if($ticket->reopen_reason)
        <tr>
            <td class="label" style="background-color: #fef2f2; color: #991b1b;">Reopen Reason:</td>
            <td class="value" style="color: #991b1b;">{{ $ticket->reopen_reason }}</td>
        </tr>
        @endif
    </table>

    <!-- TIMELINE AUDIT ACTIVITY -->
    @if($ticket->statusHistories && $ticket->statusHistories->isNotEmpty())
    <div class="section-title">4. Timeline &amp; Activity Audit</div>
    <table class="timeline-table">
        <thead>
            <tr>
                <th style="width: 25%;">Timestamp (PKT)</th>
                <th style="width: 22%;">Action</th>
                <th style="width: 20%;">Actor</th>
                <th style="width: 33%;">Remarks / Details</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->statusHistories as $history)
            <tr>
                <td>{{ $history->created_at->timezone('Asia/Karachi')->format('d M Y, h:i A') }}</td>
                <td><strong>{{ $history->action_label ?: ucwords(str_replace('_', ' ', $history->to_status)) }}</strong></td>
                <td>{{ $history->changedBy?->name ?? 'System' }}</td>
                <td>{{ $history->comment ?: '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- SIGNATURES BLOCK -->
    <table class="signatures-box">
        <tr>
            <td>
                <div class="sign-line">Complainant Signature</div>
                <div class="sign-role">{{ $ticket->complainant?->name ?: 'Staff Member' }}</div>
            </td>
            <td>
                <div class="sign-line">Assigned Technician</div>
                <div class="sign-role">{{ $ticket->assignedTechnician?->name ?: 'IT Technical Staff' }}</div>
            </td>
            <td>
                <div class="sign-line">Head of IT / Incharge</div>
                <div class="sign-role">Directorate of IT (UHS)</div>
            </td>
        </tr>
    </table>

    <!-- FOOTER -->
    <div class="footer">
        Generated electronically from UHS IT Helpdesk System on {{ $generatedAt }} PKT &bull; Confidential &bull; Page 1 of 1
    </div>
</body>
</html>
