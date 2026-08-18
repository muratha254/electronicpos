<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Combined order items list</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { text-align: center; margin-bottom: 14px; }
        .header h2 { margin: 6px 0; font-size: 16px; }
        .meta { font-size: 10px; color: #555; text-align: center; margin-bottom: 12px; }
        .sources { font-size: 9px; color: #444; margin-bottom: 12px; text-align: left; border: 1px solid #ccc; padding: 8px; background: #fafafa; }
        .sources strong { display: block; margin-bottom: 4px; }
        .note { font-size: 9px; color: #666; margin-top: 14px; font-style: italic; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 7px 8px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        tr:nth-child(even) { background: #fafafa; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper($setting->nama_perusahaan ?? 'Order request') }}</h2>
        @if($setting && $setting->alamat)
            <p style="font-size: 9px; margin: 2px 0;">{{ $setting->alamat }}</p>
        @endif
        <p style="margin-top: 8px;"><strong>Combined item list for supplier</strong></p>
    </div>
    <div class="meta">
        Generated: {{ $generatedAt->format('d/m/Y H:i') }}
        &nbsp;|&nbsp; {{ $batches->count() }} purchase order(s)
    </div>

    <div class="sources">
        <strong>Included POs (internal — not for supplier)</strong>
        <ul style="margin: 4px 0 0 18px; padding: 0;">
            @foreach($batches as $batch)
                <li>
                    {{ $batch->po_number }}
                    @if($batch->shop)
                        — {{ $batch->shop->shop_name ?? '' }}@if(!empty($batch->shop->shop_code)) ({{ $batch->shop->shop_code }})@endif
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th>Product name</th>
                <th>Manufacturer</th>
                <th style="width: 15%;" class="text-right">Quantity (combined)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lineRows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['product_name'] ?? '—' }}</td>
                    <td>{{ $row['manufacturer'] ?? '—' }}</td>
                    <td style="text-align: right;">{{ number_format((int) ($row['quantity'] ?? 0)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted">No line items to display.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">
        This list shows product, manufacturer, and total quantity only — suitable for sharing with any supplier.
        Lines with the same product and manufacturer from different branches are merged into one quantity.
    </p>
</body>
</html>
