<!DOCTYPE html>
<html>
<head>
    <title>Sales Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 10px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h2 {
            margin: 5px 0;
            color: #333;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 10px 0 5px 0;
            color: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: auto;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        table th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        tfoot th {
            background-color: #d4edda;
        }
        .payment-summary {
            margin-bottom: 20px;
            width: 100%;
            border-collapse: collapse;
        }
        .payment-summary td {
            border: 1px solid #ddd;
            padding: 10px 12px;
            width: 33.33%;
            vertical-align: top;
        }
        .payment-summary .label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .payment-summary .value {
            font-size: 14px;
            font-weight: bold;
            color: #111;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper($setting->nama_perusahaan ?? 'COMPANY NAME') }}</h2>
        @if($setting && $setting->alamat)
        <div style="font-size: 10px; color: #666;">{{ $setting->alamat }}</div>
        @endif
        <h3>Sales Report</h3>
        <div style="font-size: 10px; color: #666;">Period: {{ $periodLabel }}</div>
        <div style="font-size: 9px; color: #888; margin-top: 5px;">Printed on: {{ date('d/m/Y H:i:s') }}</div>
    </div>

    <table class="payment-summary">
        <tr>
            <td>
                <div class="label">Total sales</div>
                <div class="value">KSh {{ format_uang($totalSales ?? 0) }}</div>
            </td>
            <td>
                <div class="label">Cash sales</div>
                <div class="value">KSh {{ format_uang($cashSales ?? 0) }}</div>
            </td>
            <td>
                <div class="label">M-Pesa sales</div>
                <div class="value">KSh {{ format_uang($mpesaSales ?? 0) }}</div>
            </td>
        </tr>
    </table>

    @if($reportRows->count() > 0)
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th class="text-right">Qty Sold</th>
                <th class="text-right">Buying Price (BP)</th>
                <th class="text-right">Selling Price (SP)</th>
                <th class="text-right">Profit per Unit</th>
                <th class="text-right">Total Profit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportRows as $row)
                <tr>
                    <td>{{ $row['item_name'] }}</td>
                    <td class="text-right">{{ format_uang($row['qty_sold']) }}</td>
                    <td class="text-right">{{ format_uang($row['buying_price']) }}</td>
                    <td class="text-right">{{ format_uang($row['selling_price']) }}</td>
                    <td class="text-right">{{ format_uang($row['profit_per_unit']) }}</td>
                    <td class="text-right">{{ format_uang($row['total_profit']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>Total</th>
                <th class="text-right">{{ format_uang($totalQtySold) }}</th>
                <th></th>
                <th></th>
                <th></th>
                <th class="text-right">{{ format_uang($totalProfit) }}</th>
            </tr>
        </tfoot>
    </table>
    @else
        <div style="text-align: center; padding: 40px; color: #999;">
            <h3>No sales data available for the selected period.</h3>
        </div>
    @endif

    <div class="footer">
        <p>This is a system generated report. No signature required.</p>
    </div>
</body>
</html>
