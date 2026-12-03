<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Electrical P611 - Analytics Report</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0F172A;
            margin: 0;
            padding: 24px 32px;
            background: #FFFFFF;
            font-size: 12px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #103766;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .eyebrow {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #2563EB;
            text-transform: uppercase;
        }
        h1 {
            margin: 4px 0;
            font-size: 20px;
            color: #0D2E57;
        }
        .meta {
            font-size: 11px;
            color: #475569;
        }
        .kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }
        .kpi {
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            padding: 10px 14px;
            background: #F8FAFC;
        }
        .kpi-label { font-size: 10px; text-transform: uppercase; color: #64748B; font-weight: 700; }
        .kpi-val { font-size: 18px; font-weight: 800; color: #0F294A; margin-top: 2px; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #103766;
            color: #FFFFFF;
            text-align: left;
            padding: 8px 10px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        td {
            padding: 7px 10px;
            border-bottom: 1px solid #E2E8F0;
            vertical-align: top;
        }
        tr:nth-child(even) td { background: #F8FAFC; }
        .badge-avail { color: #047857; font-weight: 700; }
        .badge-unavail { color: #B45309; font-weight: 700; }
        .print-actions {
            margin-bottom: 16px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn {
            padding: 7px 14px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: #2563EB;
            border-color: #2563EB;
            color: #FFFFFF;
        }
        @media print {
            .print-actions { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="print-actions">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
        <button type="button" class="btn" onclick="window.close()">Close</button>
    </div>

    <div class="header">
        <div>
            <div class="eyebrow">Electrical Department P611 &bull; Technical Library</div>
            <h1>Document Inventory &amp; Analytics Report</h1>
            <div class="meta">Filter Scope: <strong>{{ $activeFilterSummary }}</strong></div>
        </div>
        <div class="meta" style="text-align:right;">
            <div>Generated: {{ now()->format('d M Y, H:i') }}</div>
            <div>Records: {{ number_format($totalDocuments) }}</div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-label">Total Documents</div>
            <div class="kpi-val">{{ number_format($totalDocuments) }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Available</div>
            <div class="kpi-val">{{ number_format($availableDocuments) }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Unavailable</div>
            <div class="kpi-val">{{ number_format($unavailableDocuments) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Document Number</th>
                <th>Document Title</th>
                <th>Vendor</th>
                <th>Document Type</th>
                <th>Rack</th>
                <th>Date Added</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($documents as $idx => $doc)
                @php $docType = trim((string) ($doc->type ?: $doc->display_content)); @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $doc->document_no }}</strong></td>
                    <td>{{ $doc->title ?: '-' }}</td>
                    <td>{{ $doc->vendor ?: '-' }}</td>
                    <td>{{ $docType !== '' ? $docType : '-' }}</td>
                    <td>{{ $doc->rack ?: '-' }}</td>
                    <td>{{ $doc->created_at ? $doc->created_at->format('d M Y') : ($doc->date ?: '-') }}</td>
                    <td>
                        @if ($doc->is_unavailable)
                            <span class="badge-unavail">Unavailable</span>
                        @else
                            <span class="badge-avail">Available</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:24px;color:#64748B;">No records match the applied filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
