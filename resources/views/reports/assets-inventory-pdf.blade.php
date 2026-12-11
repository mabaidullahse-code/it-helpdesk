<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>UHS Asset Inventory & Department Allocation Report</title>
    <style>
        @page {
            margin: 12mm 10mm 14mm 10mm;
            size: A4 landscape;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #0f172a;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* Institutional Header */
        .header-wrapper {
            width: 100%;
            border-bottom: 2.5px solid #065f46;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            padding: 0;
        }
        .logo-col {
            width: 70px;
            text-align: left;
        }
        .logo-col img {
            width: 62px;
            height: auto;
            display: block;
        }
        .title-col {
            padding-left: 12px;
            text-align: left;
        }
        .org-name {
            font-size: 15px;
            font-weight: 800;
            color: #064e3b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 2px 0;
        }
        .report-title {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 2px 0;
        }
        .report-subtitle {
            font-size: 8.5px;
            color: #475569;
            margin: 0;
        }
        .meta-col {
            width: 240px;
            text-align: right;
            vertical-align: top;
        }
        .meta-box {
            display: inline-block;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 8px;
            text-align: left;
            font-size: 8px;
            line-height: 1.3;
        }
        .meta-row {
            margin-bottom: 2px;
        }
        .meta-label {
            font-weight: 700;
            color: #475569;
            display: inline-block;
            width: 75px;
        }
        .meta-value {
            font-weight: 600;
            color: #0f172a;
        }

        /* KPI Cards Grid */
        .kpi-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-grid td {
            width: 25%;
            padding: 0 4px;
        }
        .kpi-grid td:first-child { padding-left: 0; }
        .kpi-grid td:last-child { padding-right: 0; }

        .kpi-card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            background: #ffffff;
        }
        .kpi-card-emerald {
            border-left: 4px solid #059669;
            background: #f0fdf4;
        }
        .kpi-card-blue {
            border-left: 4px solid #0284c7;
            background: #f0f9ff;
        }
        .kpi-card-amber {
            border-left: 4px solid #d97706;
            background: #fffbeb;
        }
        .kpi-card-indigo {
            border-left: 4px solid #6366f1;
            background: #eef2ff;
        }
        .kpi-label {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.3px;
        }
        .kpi-value {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin: 2px 0;
            line-height: 1.1;
        }
        .kpi-desc {
            font-size: 7.5px;
            color: #475569;
        }

        /* Section Header */
        .section-header {
            background: #065f46;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 5px 8px;
            border-radius: 4px;
            margin: 12px 0 6px 0;
        }

        .section-subtext {
            font-size: 8px;
            color: #64748b;
            margin-bottom: 6px;
        }

        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            table-layout: fixed;
        }
        .data-table th {
            background-color: #047857;
            color: #ffffff;
            font-weight: 700;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 5px 6px;
            border: 1px solid #065f46;
            vertical-align: middle;
            text-align: left;
        }
        .data-table td {
            padding: 4px 6px;
            border: 1px solid #e2e8f0;
            font-size: 8px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: 700;
            border-top: 2px solid #065f46;
            border-bottom: 2px solid #065f46;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-tag {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            font-family: monospace;
            font-weight: 700;
        }
        .badge-desktop { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .badge-laptop { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-printer { background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; }
        .badge-other { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        /* Department Detailed Banner */
        .dept-banner {
            background: #f1f5f9;
            border-left: 3px solid #047857;
            padding: 5px 8px;
            margin-top: 10px;
            margin-bottom: 4px;
            page-break-after: avoid;
        }
        .dept-title {
            font-size: 10px;
            font-weight: 800;
            color: #064e3b;
        }
        .dept-meta {
            font-size: 8px;
            color: #64748b;
        }

        /* Signatures block */
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .signatures-table td {
            width: 33.33%;
            padding: 0 15px;
            vertical-align: top;
            text-align: center;
        }
        .sign-line {
            border-top: 1px dashed #475569;
            padding-top: 5px;
            font-size: 8.5px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .sign-title {
            font-size: 8px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Footer */
        .report-footer {
            margin-top: 16px;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 7.5px;
            color: #94a3b8;
            text-align: center;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>

    <!-- 1. INSTITUTIONAL HEADER -->
    <div class="header-wrapper">
        <table class="header-table">
            <tr>
                <td class="logo-col">
                    @if($logoBase64)
                        <img src="data:image/png;base64,{{ $logoBase64 }}" alt="UHS Logo" />
                    @endif
                </td>
                <td class="title-col">
                    <h1 class="org-name">University of Health Sciences Lahore</h1>
                    <div class="report-title">Asset Inventory & Department-Wise Allocation Report</div>
                    <div class="report-subtitle">Directorate of Information Technology & Telecommunications • Hardware Management System</div>
                </td>
                <td class="meta-col">
                    <div class="meta-box">
                        <div class="meta-row"><span class="meta-label">Report ID:</span> <span class="meta-value">{{ $reportId }}</span></div>
                        <div class="meta-row"><span class="meta-label">Scope:</span> <span class="meta-value">{{ $selectedDepartment ? $selectedDepartment->name : 'All University Departments' }}</span></div>
                        <div class="meta-row"><span class="meta-label">Generated:</span> <span class="meta-value">{{ $generatedAt }}</span></div>
                        <div class="meta-row"><span class="meta-label">Audited By:</span> <span class="meta-value">{{ $generatedBy }}</span></div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 2. EXECUTIVE SUMMARY KPI CARDS -->
    <table class="kpi-grid">
        <tr>
            <td>
                <div class="kpi-card kpi-card-emerald">
                    <div class="kpi-label">Total Hardware Items</div>
                    <div class="kpi-value">{{ number_format($totalItems) }}</div>
                    <div class="kpi-desc">Total verified inventory equipment</div>
                </div>
            </td>
            <td>
                <div class="kpi-card kpi-card-blue">
                    <div class="kpi-label">Departments Covered</div>
                    <div class="kpi-value">{{ number_format($departmentsCount) }}</div>
                    <div class="kpi-desc">With active hardware allocations</div>
                </div>
            </td>
            <td>
                <div class="kpi-card kpi-card-amber">
                    <div class="kpi-label">Desktops & Workstations</div>
                    <div class="kpi-value">
                        @php
                            $desktopsCount = ($itemCategoryCounts['Desktop'] ?? 0) + ($itemCategoryCounts['Desktop Computer'] ?? 0) + ($itemCategoryCounts['Computer'] ?? 0);
                        @endphp
                        {{ number_format($desktopsCount) }}
                    </div>
                    <div class="kpi-desc">
                        {{ $totalItems > 0 ? round(($desktopsCount / $totalItems) * 100, 1) : 0 }}% of total campus computing fleet
                    </div>
                </div>
            </td>
            <td>
                <div class="kpi-card kpi-card-indigo">
                    <div class="kpi-label">Laptops & Printers</div>
                    <div class="kpi-value">
                        @php
                            $lapPrintCount = ($itemCategoryCounts['Laptop'] ?? 0) + ($itemCategoryCounts['Printer'] ?? 0) + ($itemCategoryCounts['Laser Printer'] ?? 0) + ($itemCategoryCounts['Photocopier'] ?? 0) + ($itemCategoryCounts['Scanner'] ?? 0);
                        @endphp
                        {{ number_format($lapPrintCount) }}
                    </div>
                    <div class="kpi-desc">
                        {{ ($itemCategoryCounts['Laptop'] ?? 0) }} Laptops • {{ ($itemCategoryCounts['Printer'] ?? 0) }} Printers
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- 3. SECTION: DEPARTMENT-WISE INVENTORY SUMMARY -->
    <div class="section-header">
        1. Department-Wise Hardware Summary & Allocation Breakdown
    </div>
    <div class="section-subtext">
        Total hardware assets distributed across departments, item counts, and relative allocation percentage.
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px; text-align: center;">#</th>
                <th style="width: 200px;">Department Name</th>
                <th style="width: 60px; text-align: center;">Code</th>
                <th style="width: 70px; text-align: center;">Total Items</th>
                <th style="width: 65px; text-align: center;">Desktops</th>
                <th style="width: 65px; text-align: center;">Laptops</th>
                <th style="width: 65px; text-align: center;">Printers</th>
                <th style="width: 65px; text-align: center;">Other Periph.</th>
                <th style="width: 60px; text-align: center;">% Share</th>
                <th>Hardware Types Overview</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sr = 1;
                $sumTotal = 0;
                $sumDesktops = 0;
                $sumLaptops = 0;
                $sumPrinters = 0;
                $sumOthers = 0;
            @endphp
            @foreach($departmentsData as $deptId => $dept)
                @php
                    $dCount = $dept['total_count'];
                    $sumTotal += $dCount;

                    $dDesktop = ($dept['items_summary']['Desktop'] ?? 0) + ($dept['items_summary']['Desktop Computer'] ?? 0) + ($dept['items_summary']['Computer'] ?? 0);
                    $dLaptop = $dept['items_summary']['Laptop'] ?? 0;
                    $dPrinter = ($dept['items_summary']['Printer'] ?? 0) + ($dept['items_summary']['Laser Printer'] ?? 0);
                    $dOther = $dCount - ($dDesktop + $dLaptop + $dPrinter);

                    $sumDesktops += $dDesktop;
                    $sumLaptops += $dLaptop;
                    $sumPrinters += $dPrinter;
                    $sumOthers += $dOther;

                    $share = $totalItems > 0 ? round(($dCount / $totalItems) * 100, 1) : 0;
                @endphp
                <tr>
                    <td style="text-align: center; color: #64748b;">{{ $sr++ }}</td>
                    <td style="font-weight: 700; color: #064e3b;">
                        {{ $dept['name'] }}
                        @if($dept['location'])
                            <div style="font-size: 7px; color: #64748b; font-weight: normal;">{{ $dept['location'] }}</div>
                        @endif
                    </td>
                    <td style="text-align: center; font-family: monospace; color: #475569;">{{ $dept['code'] }}</td>
                    <td style="text-align: center; font-weight: 800; font-size: 9px; color: #0f172a;">{{ $dCount }}</td>
                    <td style="text-align: center; font-weight: 600;">{{ $dDesktop ?: '—' }}</td>
                    <td style="text-align: center; font-weight: 600;">{{ $dLaptop ?: '—' }}</td>
                    <td style="text-align: center; font-weight: 600;">{{ $dPrinter ?: '—' }}</td>
                    <td style="text-align: center; font-weight: 600; color: #64748b;">{{ $dOther ?: '—' }}</td>
                    <td style="text-align: center; font-weight: 700; color: #047857;">{{ $share }}%</td>
                    <td style="font-size: 7.5px; color: #475569;">
                        @foreach($dept['items_summary'] as $iName => $iQty)
                            <span style="font-weight: 600; color: #1e293b;">{{ $iName }}:</span> {{ $iQty }}{{ ! $loop->last ? ' • ' : '' }}
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" style="text-align: right; padding-right: 10px; font-weight: 800; text-transform: uppercase;">Grand Total Summary:</td>
                <td style="text-align: center; font-weight: 800; font-size: 9.5px; color: #064e3b;">{{ number_format($sumTotal) }}</td>
                <td style="text-align: center; font-weight: 800;">{{ number_format($sumDesktops) }}</td>
                <td style="text-align: center; font-weight: 800;">{{ number_format($sumLaptops) }}</td>
                <td style="text-align: center; font-weight: 800;">{{ number_format($sumPrinters) }}</td>
                <td style="text-align: center; font-weight: 800;">{{ number_format($sumOthers) }}</td>
                <td style="text-align: center; font-weight: 800;">100%</td>
                <td style="font-size: 7.5px; color: #334155; font-weight: 600;">Verified across {{ count($departmentsData) }} departments</td>
            </tr>
        </tfoot>
    </table>

    <!-- 4. SECTION: ITEM TYPES & BRAND DISTRIBUTION -->
    <div class="section-header" style="margin-top: 14px;">
        2. Hardware Classification & Brand Share
    </div>
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <table class="data-table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Hardware Item Category</th>
                            <th style="width: 70px; text-align: center;">Total Items</th>
                            <th style="width: 70px; text-align: center;">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($itemCategoryCounts as $catName => $catCount)
                            <tr>
                                <td style="font-weight: 600;">{{ $catName }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ number_format($catCount) }}</td>
                                <td style="text-align: center; font-weight: 600; color: #047857;">
                                    {{ $totalItems > 0 ? round(($catCount / $totalItems) * 100, 1) : 0 }}%
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 8px;">
                <table class="data-table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Manufacturer / Make</th>
                            <th style="width: 70px; text-align: center;">Total Units</th>
                            <th style="width: 70px; text-align: center;">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_slice($makeCounts, 0, 8, true) as $mName => $mCount)
                            <tr>
                                <td style="font-weight: 600;">{{ $mName }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ number_format($mCount) }}</td>
                                <td style="text-align: center; font-weight: 600; color: #0284c7;">
                                    {{ $totalItems > 0 ? round(($mCount / $totalItems) * 100, 1) : 0 }}%
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="page-break"></div>

    <!-- 5. SECTION: DETAILED DEPARTMENT-WISE ASSET INVENTORY CATALOG -->
    <div class="section-header">
        3. Detailed Department-Wise Hardware Inventory Catalog
    </div>
    <div class="section-subtext">
        Itemized equipment specification catalog, inventory tags, processor configurations, release years, and custodian designations.
    </div>

    @foreach($departmentsData as $deptId => $dept)
        <div class="dept-banner">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td class="dept-title">
                        {{ $dept['name'] }}
                        @if($dept['code'] && $dept['code'] !== 'N/A')
                            <span style="font-size: 8.5px; font-weight: normal; color: #475569;">(Code: {{ $dept['code'] }})</span>
                        @endif
                    </td>
                    <td style="text-align: right;" class="dept-meta">
                        Total Allocated: <strong>{{ $dept['total_count'] }} Item(s)</strong>
                        @if($dept['location'])
                            • Location: {{ $dept['location'] }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 80px;">TAG</th>
                    <th style="width: 75px;">Item</th>
                    <th style="width: 90px;">Make & Model</th>
                    <th style="width: 110px;">Processor & Gen</th>
                    <th style="width: 80px;">RAM / ROM</th>
                    <th style="width: 45px; text-align: center;">Year</th>
                    <th style="width: 130px;">Custodian / Designation</th>
                    <th style="width: 85px;">Repair History</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dept['assets'] as $asset)
                    @php
                        $itemLower = strtolower($asset->item ?? '');
                        $badgeClass = 'badge-other';
                        if (str_contains($itemLower, 'desktop') || str_contains($itemLower, 'comp')) {
                            $badgeClass = 'badge-desktop';
                        } elseif (str_contains($itemLower, 'laptop')) {
                            $badgeClass = 'badge-laptop';
                        } elseif (str_contains($itemLower, 'print')) {
                            $badgeClass = 'badge-printer';
                        }
                    @endphp
                    <tr>
                        <td style="font-weight: 700;">
                            <span class="badge badge-tag">{{ $asset->asset_tag }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $asset->item ?: 'Equipment' }}</span>
                        </td>
                        <td style="font-weight: 600;">
                            {{ $asset->make }}
                            @if($asset->model)
                                <div style="font-size: 7.5px; color: #475569; font-weight: normal;">{{ $asset->model }}</div>
                            @endif
                        </td>
                        <td style="color: #1e293b;">
                            {{ $asset->processor ?: '—' }}
                        </td>
                        <td>
                            @if($asset->ram || $asset->rom)
                                <span style="font-weight: 600;">{{ $asset->ram ?: '—' }}</span>
                                @if($asset->rom)
                                    <div style="font-size: 7.5px; color: #64748b;">{{ $asset->rom }}</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td style="text-align: center; color: #475569;">
                            {{ $asset->release_year ?: '—' }}
                        </td>
                        <td>
                            @if($asset->user_with_designation)
                                <span style="font-weight: 600; color: #0f172a;">{{ $asset->user_with_designation }}</span>
                            @else
                                <span style="color: #94a3b8; font-style: italic;">Unassigned Custodian</span>
                            @endif
                        </td>
                        <td style="font-size: 7.5px;">
                            @if($asset->repair_history || $asset->repair_date)
                                <div style="color: #b45309; font-weight: 600;">
                                    {{ $asset->repair_date ? \Carbon\Carbon::parse($asset->repair_date)->format('d M Y') : 'Repaired' }}
                                </div>
                                <div style="color: #475569;">{{ Str::limit($asset->repair_history, 45) }}</div>
                            @else
                                <span style="color: #94a3b8;">None</span>
                            @endif
                        </td>
                        <td style="font-size: 7.5px; color: #475569;">
                            {{ $asset->remarks ?: ($asset->description ?: '—') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <!-- 6. OFFICIAL ENDORSEMENT SIGNATURES BLOCK -->
    <table class="signatures-table">
        <tr>
            <td>
                <div class="sign-line">Prepared By</div>
                <div class="sign-title">IT Inventory & Hardware Officer<br />Directorate of IT, UHS Lahore</div>
            </td>
            <td>
                <div class="sign-line">Verified By</div>
                <div class="sign-title">In-Charge Hardware & Networking<br />University of Health Sciences</div>
            </td>
            <td>
                <div class="sign-line">Approved & Endorsed By</div>
                <div class="sign-title">Director (IT) / Treasurer<br />University of Health Sciences Lahore</div>
            </td>
        </tr>
    </table>

    <div class="report-footer">
        Official Document — University of Health Sciences, Lahore • Khayaban-e-Jamia Punjab, Lahore-54600 • Directorate of Information Technology & Telecommunications
    </div>

    <!-- DOMPDF DYNAMIC PAGE NUMBERS IN FOOTER -->
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
            $size = 7.5;
            $font = $fontMetrics->getFont("Helvetica", "normal");
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $pdf->page_text($pdf->get_width() - $width - 28, $pdf->get_height() - 22, $text, $font, $size, array(0.4, 0.4, 0.4));
            $pdf->page_text(28, $pdf->get_height() - 22, "UHS Asset Inventory Report • " . date("d M Y") . " • Confidential Institutional Audit", $font, $size, array(0.4, 0.4, 0.4));
        }
    </script>
</body>
</html>
