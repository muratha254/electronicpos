<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Prescription Report {{ $startDate }} to {{ $endDate }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; margin: 18px; }
        .header { text-align: center; margin-bottom: 18px; border-bottom: 2px solid #333; padding-bottom: 8px; }
        .header h1 { margin: 0; font-size: 16px; }
        .header .sub { margin: 4px 0; color: #555; font-size: 11px; }
        .company { font-size: 14px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table th, table td { border: 1px solid #333; padding: 5px 6px; text-align: left; }
        table th { background-color: #e9ecef; font-weight: bold; }
        .summary { margin-top: 12px; padding: 8px; background: #f0f0f0; border: 1px solid #ccc; }
        .summary strong { margin-right: 6px; }
    </style>
</head>
<body>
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
                            {{ $item->product->nama_produk ?? 'N/A' }} x {{ $item->quantity }}@if(!$loop->last)<br>@endif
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
