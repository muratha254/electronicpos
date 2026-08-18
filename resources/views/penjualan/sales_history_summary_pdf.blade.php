<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales history summary</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111; margin: 0; padding: 16px; }
        .header { text-align: center; margin-bottom: 18px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h2 { margin: 4px 0; text-transform: uppercase; font-size: 15px; }
        .meta { font-size: 9px; color: #555; margin-bottom: 14px; text-align: center; }
        .bs-wrap { width: 100%; margin-bottom: 20px; }
        .bs-title { font-size: 11px; font-weight: bold; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em; }
        table.bs { width: 100%; border-collapse: collapse; }
        table.bs td { padding: 8px 10px; border: 1px solid #ccc; vertical-align: top; }
        table.bs td.label { width: 62%; }
        table.bs td.amt { width: 38%; text-align: right; font-family: DejaVu Sans Mono, monospace; }
        table.bs tr.section td { background: #f5f5f5; font-weight: bold; }
        table.bs tr.total td { background: #e8e8e8; font-weight: bold; border-top: 2px solid #333; }
        .neg { color: #b91c1c; }
        table.detail { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 8px; }
        table.detail th, table.detail td { border: 1px solid #ddd; padding: 4px 5px; }
        table.detail th { background: #f0f0f0; font-weight: bold; text-align: left; }
        table.detail td.num { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        table.detail tfoot tr.detail-total td { border-top: 2px solid #333; font-weight: bold; background: #f0f0f0; }
        table.detail tfoot tr.detail-total td.num { font-family: DejaVu Sans Mono, monospace; }
        .note { font-size: 8px; color: #666; margin-top: 8px; }
        .footer { margin-top: 16px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 8px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper($setting->nama_perusahaan ?? 'Company') }}</h2>
        @if($setting && $setting->alamat)
            <div style="font-size: 9px; color: #666;">{{ $setting->alamat }}</div>
        @endif
        <p style="margin: 8px 0 0 0; font-size: 11px; font-weight: bold;">Sales history — income statement</p>
    </div>

    <div class="meta">
        <strong>Period:</strong> {{ $periodLabel }}
        &nbsp;|&nbsp;
        <strong>Payment filter:</strong> {{ $paymentLabel }}
    </div>

    <div class="bs-wrap">
        <div class="bs-title">Revenue &amp; losses</div>
        <table class="bs">
            <tr>
                <td class="label">Gross sales (sum of line subtotals before return losses)</td>
                <td class="amt">KSh {{ format_uang($summary['gross_sales']) }}</td>
            </tr>
            <tr>
                <td class="label">Less: approved returns (value of returned units — restock and non-restock)</td>
                <td class="amt neg">(KSh {{ format_uang($summary['total_losses']) }})</td>
            </tr>
            <tr class="total">
                <td class="label">Net sales after returns</td>
                <td class="amt">KSh {{ format_uang($summary['net_profit']) }}</td>
            </tr>
            <tr>
                <td class="label">Estimated cost of goods (qty × product buy price, scaled when returns reduced a line)</td>
                <td class="amt neg">(KSh {{ format_uang($summary['total_cogs_scaled'] ?? 0) }})</td>
            </tr>
            <tr class="total">
                <td class="label">Estimated gross profit (net sales − estimated COGS)</td>
                <td class="amt">KSh {{ format_uang($summary['total_estimated_profit'] ?? 0) }}</td>
            </tr>
        </table>
        <p class="note">Line items included in filters: {{ number_format($summary['line_count']) }}. Profit uses each product’s current <strong>buy price</strong> on the product card (same as the dashboard), not the historical purchase batch price.</p>
    </div>

    <div class="bs-title">Line detail (appendix)</div>
    @if($linesTruncated)
        <p class="note">Showing first {{ $lineLimit }} lines only. Use Excel export for a larger extract.</p>
    @endif

    @php
        $appendixTotGross = 0.0;
        $appendixTotReturn = 0.0;
        $appendixTotNet = 0.0;
        $appendixTotProfit = 0.0;
        foreach ($lines as $line) {
            $appendixTotGross += (float) ($line->subtotal ?? 0);
            $appendixTotReturn += isset($line->return_loss_sum) ? (float) $line->return_loss_sum : 0.0;
            $g = (float) ($line->subtotal ?? 0);
            $appendixTotNet += isset($line->effective_line_total) ? (float) $line->effective_line_total : $g;
            $appendixTotProfit += isset($line->line_profit) ? (float) $line->line_profit : 0.0;
        }
    @endphp

    <table class="detail">
        <thead>
            <tr>
                <th>Date</th>
                <th>Receipt</th>
                <th>Product</th>
                <th>Payment</th>
                <th class="num">Gross</th>
                <th class="num">Return</th>
                <th class="num">Net</th>
                <th class="num">Est. profit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lines as $line)
                @php
                    $d = !empty($line->saledate) ? date('Y-m-d', strtotime($line->saledate)) : date('Y-m-d', strtotime($line->created_at));
                    $gross = (float) ($line->subtotal ?? 0);
                    $loss = isset($line->return_loss_sum) ? (float) $line->return_loss_sum : 0.0;
                    $net = isset($line->effective_line_total) ? (float) $line->effective_line_total : $gross;
                    $profit = isset($line->line_profit) ? (float) $line->line_profit : 0.0;
                    $pn = strtolower(trim((string) ($line->payment_method ?? '')));
                    if ($pn === '' || $pn === 'cash') { $pl = 'Cash'; }
                    elseif (strpos(str_replace('-', '', $pn), 'mpesa') !== false) { $pl = 'M-Pesa'; }
                    elseif ($pn === 'card') { $pl = 'Card'; }
                    elseif ($pn === 'split') { $pl = 'Split'; }
                    else { $pl = $line->payment_method ?? 'Cash'; }
                @endphp
                <tr>
                    <td>{{ $d }}</td>
                    <td>{{ $line->receiptno ?? '' }}</td>
                    <td>{{ $line->nama_produk ?? '' }}</td>
                    <td>{{ $pl }}</td>
                    <td class="num">{{ format_uang($gross) }}</td>
                    <td class="num">{{ $loss > 0.0001 ? format_uang($loss) : '—' }}</td>
                    <td class="num">{{ format_uang($net) }}</td>
                    <td class="num">{{ format_uang($profit) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="detail-total">
                <td colspan="4" style="text-align: right;">Total (appendix lines)</td>
                <td class="num">{{ format_uang($appendixTotGross) }}</td>
                <td class="num">{{ $appendixTotReturn > 0.0001 ? format_uang($appendixTotReturn) : '—' }}</td>
                <td class="num">{{ format_uang($appendixTotNet) }}</td>
                <td class="num">{{ format_uang($appendixTotProfit) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">Generated {{ date('Y-m-d H:i') }}</div>
</body>
</html>
