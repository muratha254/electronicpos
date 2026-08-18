<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Balance Sheet — {{ $as_of }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; }
        .header { text-align: center; margin-bottom: 16px; }
        .header h2 { margin: 6px 0; }
        .meta { margin-bottom: 12px; font-size: 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; }
        th { background: #f0f0f0; text-align: left; }
        .text-right { text-align: right; }
        .section { font-weight: bold; background: #e8f4fc; }
        .total { font-weight: bold; background: #e8f5e9; }
        .total-liab { font-weight: bold; background: #fff8e1; }
        .equity-pos { font-weight: bold; background: #e8f5e9; }
        .equity-neg { font-weight: bold; background: #ffebee; }
        .two-col { width: 100%; }
        .two-col td { width: 50%; vertical-align: top; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper($setting->nama_perusahaan ?? 'COMPANY') }}</h2>
        @if($setting && $setting->alamat)
            <p style="font-size: 10px; margin: 2px 0;">{{ $setting->alamat }}</p>
        @endif
        <h3 style="margin-top: 10px;">Balance Sheet (simplified)</h3>
    </div>
    <div class="meta">
        <strong>As at:</strong> {{ date('d/m/Y', strtotime($as_of)) }}
        &nbsp;|&nbsp; <strong>Scope:</strong> {{ $shop_label }}
    </div>

    <table class="two-col" border="0" cellspacing="0" cellpadding="0" style="border: none;">
        <tr style="border: none;">
            <td style="border: none; padding-right: 8px;">
                <p style="font-weight: bold; margin: 0 0 6px 0;">ASSETS</p>
                <table>
                    <tr class="section"><td colspan="2">Cash &amp; payment accounts</td></tr>
                    @foreach($cash_accounts as $acc)
                    <tr>
                        <td style="padding-left: 12px;">{{ $acc->name }}</td>
                        <td class="text-right">{{ number_format($acc->balance, 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="total">
                        <td>Total cash &amp; equivalents</td>
                        <td class="text-right">{{ number_format($total_cash, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Inventory (stock × cost)</td>
                        <td class="text-right">{{ number_format($inventory_value, 2) }}</td>
                    </tr>
                    <tr class="total">
                        <td>TOTAL ASSETS</td>
                        <td class="text-right">{{ number_format($total_assets, 2) }}</td>
                    </tr>
                </table>
            </td>
            <td style="border: none; padding-left: 8px;">
                <p style="font-weight: bold; margin: 0 0 6px 0;">LIABILITIES &amp; NET POSITION</p>
                <table>
                    <tr>
                        <td>Accounts payable (unpaid purchase lines)</td>
                        <td class="text-right">{{ number_format($purchase_payables, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Supplier opening balances (unpaid)</td>
                        <td class="text-right">{{ number_format($supplier_opening_payable, 2) }}</td>
                    </tr>
                    <tr class="total-liab">
                        <td>TOTAL LIABILITIES</td>
                        <td class="text-right">{{ number_format($total_liabilities, 2) }}</td>
                    </tr>
                    <tr class="{{ $equity >= 0 ? 'equity-pos' : 'equity-neg' }}">
                        <td>Net position (assets − liabilities)</td>
                        <td class="text-right">{{ number_format($equity, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="font-size: 9px; color: #666; margin-top: 16px;">
        Cash balances reflect Accounts module totals (not split by branch). Inventory and payables follow the selected branch scope.
        Management snapshot only — not a full statutory balance sheet.
    </p>
</body>
</html>
