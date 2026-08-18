<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marketplace import sales</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #111; margin: 0; padding: 14px; }
        .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h2 { margin: 4px 0; font-size: 14px; text-transform: uppercase; }
        .meta { font-size: 8px; color: #444; margin-bottom: 10px; line-height: 1.5; }
        .totals { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9px; }
        .totals td { padding: 6px 8px; border: 1px solid #ccc; }
        .totals td.label { background: #f5f5f5; font-weight: bold; width: 55%; }
        .totals td.num { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .totals tr.grand td { background: #e8e8e8; font-weight: bold; border-top: 2px solid #333; }
        table.lines { width: 100%; border-collapse: collapse; font-size: 7px; }
        table.lines th, table.lines td { border: 1px solid #ddd; padding: 4px 5px; vertical-align: top; }
        table.lines th { background: #f0f0f0; text-align: left; }
        table.lines td.num { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .note { font-size: 7px; color: #666; margin-top: 8px; }
        .footer { margin-top: 12px; font-size: 7px; color: #888; text-align: center; border-top: 1px solid #ddd; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $setting->nama_perusahaan ?? 'Marketplace import sales' }}</h2>
        @if($setting && $setting->alamat)
            <div style="font-size: 8px; color: #666;">{{ $setting->alamat }}</div>
        @endif
        <p style="margin: 8px 0 0 0; font-size: 10px; font-weight: bold;">Import sales report</p>
    </div>

    <div class="meta">
        <strong>Generated:</strong> {{ now()->format('Y-m-d H:i') }}
        @if(!empty($filters['marketplace']))
            &nbsp;|&nbsp; <strong>Marketplace:</strong> {{ ucfirst($filters['marketplace']) }}
        @else
            &nbsp;|&nbsp; <strong>Marketplace:</strong> All
        @endif
        @if(!empty($filters['q']))
            &nbsp;|&nbsp; <strong>Search:</strong> {{ $filters['q'] }}
        @endif
        <br>
        <strong>Period filter (order date from file, else import day):</strong>
        @if(!empty($filters['date_from']) || !empty($filters['date_to']))
            {{ $filters['date_from'] ?: '…' }} — {{ $filters['date_to'] ?: '…' }}
        @else
            All dates
        @endif
    </div>

    <table class="totals">
        <tr class="grand">
            <td class="label">Total net income (sum of net income)</td>
            <td class="num">KSh {{ format_uang($totalNetIncome) }}</td>
        </tr>
        <tr>
            <td class="label">Total sales (sum of line totals)</td>
            <td class="num">KSh {{ format_uang($totalSales) }}</td>
        </tr>
        <tr>
            <td class="label">Total commission</td>
            <td class="num">KSh {{ format_uang($totalCommission) }}</td>
        </tr>
    </table>

    @if($truncated)
        <p class="note">Only the first {{ $rowLimit }} rows are listed below. Narrow the date filter or search and export again for a smaller set.</p>
    @endif

    <table class="lines">
        <thead>
            <tr>
                <th>Order date</th>
                <th>Import date</th>
                <th>Marketplace</th>
                <th>Order ID</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Commission</th>
                <th>Total sales</th>
                <th>Net income</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $o)
                <tr>
                    <td>{{ $o->order_date ? $o->order_date->format('Y-m-d') : '—' }}</td>
                    <td>{{ $o->imported_at ? $o->imported_at->format('Y-m-d H:i') : '—' }}</td>
                    <td>{{ ucfirst($o->marketplace_name) }}</td>
                    <td>{{ $o->order_id }}</td>
                    <td>{{ $o->product ? $o->product->nama_produk : $o->product_name }}</td>
                    <td class="num">{{ number_format($o->quantity, 2) }}</td>
                    <td class="num">{{ number_format($o->price, 2) }}</td>
                    <td class="num">{{ number_format($o->commission, 2) }}</td>
                    <td class="num">{{ number_format($o->total_sales, 2) }}</td>
                    <td class="num">{{ number_format($o->net_income, 2) }}</td>
                    <td>{{ $o->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Marketplace import — filtered export</div>
</body>
</html>
