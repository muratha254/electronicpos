<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Prescription Report {{ $startDate }} to {{ $endDate }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        .no-print { margin-bottom: 15px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 10px; }
        }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header .sub { margin: 5px 0; color: #555; font-size: 13px; }
        .company { font-size: 16px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table th, table td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        table th { background-color: #e9ecef; font-weight: bold; }
        .text-right { text-align: right; }
        .prescription-block { margin-bottom: 18px; page-break-inside: avoid; }
        .prescription-block h4 { margin: 0 0 8px 0; font-size: 13px; }
        .prescription-block table { margin-bottom: 0; }
        .summary { margin-top: 15px; padding: 10px; background: #f8f9fa; border: 1px solid #dee2e6; }
        .summary strong { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn" style="padding: 8px 16px; cursor: pointer; background: #3c8dbc; color: #fff; border: none; border-radius: 4px;">
            <i class="fa fa-print"></i> Print
        </button>
        <a href="javascript:window.close()" style="margin-left: 10px;">Close</a>
    </div>

    <div class="header">
        <div class="company">{{ $setting->nama_perusahaan ?? 'Pharmacy' }}</div>
        @if($setting && $setting->alamat)
            <div class="sub">{{ $setting->alamat }}</div>
        @endif
        <h1>Prescription Report</h1>
        <div class="sub">From {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
        <div class="sub">Generated: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    @if($prescriptions->isEmpty())
        <p>No prescriptions found for the selected date range.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th>Rx No</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Items</th>
                </tr>
            </thead>
            <tbody>
                @foreach($prescriptions as $index => $p)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $p->rx_number ?? '-' }}</td>
                    <td>{{ $p->patient_name }} @if($p->patient_phone)<br><small>{{ $p->patient_phone }}</small>@endif</td>
                    <td>{{ $p->doctor_name }}</td>
                    <td>{{ $p->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ strtoupper($p->status ?? 'pending') }}</td>
                    <td>
                        @foreach($p->items as $item)
                            {{ $item->product->nama_produk ?? 'N/A' }} &times; {{ $item->quantity }}@if(!$loop->last)<br>@endif
                        @endforeach
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary">
            <strong>Total prescriptions:</strong> {{ $prescriptions->count() }}
            &nbsp;|&nbsp;
            <strong>Pending:</strong> {{ $prescriptions->where('status', 'pending')->count() }}
            &nbsp;|&nbsp;
            <strong>Dispensed:</strong> {{ $prescriptions->where('status', 'dispensed')->count() }}
        </div>
    @endif
</body>
</html>
