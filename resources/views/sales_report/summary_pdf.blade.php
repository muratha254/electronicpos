<!DOCTYPE html>
<html>
<head>
    <title>Sales Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 20px;
        }
        .header-bar {
            background: #f15a24;
            color: #fff;
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 4px;
        }
        .header-bar .title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .header-bar .period {
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        table th, table td {
            border: 1px solid #e0e0e0;
            padding: 8px;
        }
        table th {
            background-color: #f4f4f4;
            font-weight: bold;
            font-size: 11px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer {
            margin-top: 16px;
            font-size: 10px;
            color: #777;
        }
        tfoot th {
            background-color: #d4edda;
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <div class="title">{{ $setting->nama_perusahaan ?? 'COMPANY NAME' }} — Sales Report</div>
        <div class="period">Period: {{ $start->format('M d, Y') }} to {{ $end->format('M d, Y') }}</div>
    </div>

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
            @forelse($reportRows as $row)
            <tr>
                <td>{{ $row['item_name'] }}</td>
                <td class="text-right">{{ format_uang($row['qty_sold']) }}</td>
                <td class="text-right">{{ format_uang($row['buying_price']) }}</td>
                <td class="text-right">{{ format_uang($row['selling_price']) }}</td>
                <td class="text-right">{{ format_uang($row['profit_per_unit']) }}</td>
                <td class="text-right">{{ format_uang($row['total_profit']) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">No sales data available for the selected period.</td>
            </tr>
            @endforelse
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

    <div class="footer">
        Generated on: {{ date('Y-m-d H:i:s') }} • Period: {{ $start->format('F d, Y') }} to {{ $end->format('F d, Y') }}
    </div>
</body>
</html>
