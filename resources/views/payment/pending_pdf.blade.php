<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consignment List</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #444; padding: 6px; text-align: left; }
        th { background: #f0f0f0; }
        h2 { margin-bottom: 0; }
        .summary { margin-top: 10px; }
        .summary div { margin-bottom: 4px; }
    </style>
</head>
<body>
    <div style="text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px;">
        <h2 style="margin: 5px 0; text-transform: uppercase;">{{ $setting->nama_perusahaan ?? 'COMPANY NAME' }}</h2>
        @if($setting && $setting->alamat)
        <p style="margin: 5px 0; font-size: 11px; color: #666;">{{ $setting->alamat }}</p>
        @endif
        <h3 style="margin: 10px 0;">Consignment List</h3>
    </div>
    <div class="summary">
        <div><strong>Printing Date:</strong> {{ now()->format('d/m/Y H:i:s') }}</div>
        @if($filters['start_date'] || $filters['end_date'])
            <div><strong>Date Range:</strong> 
                @if($filters['start_date'])
                    {{ \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') }}
                @else
                    Beginning
                @endif
                 - 
                @if($filters['end_date'])
                    {{ \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y') }}
                @else
                    Now
                @endif
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Supplier Name</th>
                <th>Amount</th>
                <th>Items</th>
            </tr>
        </thead>
        <tbody>
            @forelse($suppliers as $index => $supplier)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $supplier['supplier_name'] ?? 'N/A' }}</td>
                    <td>Ksh {{ number_format($supplier['total_pending'] ?? 0, 2) }}</td>
                    <td>{{ $supplier['item_count'] ?? 0 }} item(s)</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center;">No pending consignments found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h3>Totals</h3>
    <table>
        <tr>
            <th>Total Amount</th>
        </tr>
        <tr>
            <td>Ksh {{ number_format($totalPending ?? 0, 2) }}</td>
        </tr>
    </table>
</body>
</html>
