<!DOCTYPE html>
<html>
<head>
    <title>Net Earnings Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        .header-bar { background: #f15a24; color: #fff; padding: 12px 16px; border-radius: 4px; margin-bottom: 12px; }
        .header-bar .title { font-size: 16px; font-weight: bold; }
        .header-bar .period { font-size: 11px; margin-top: 4px; }
        .summary { display: table; width: 100%; margin: 15px 0; }
        .summary-box { display: table-cell; width: 33%; padding: 10px; border: 1px solid #ddd; text-align: center; }
        .summary-box h3 { margin: 0 0 5px 0; font-size: 18px; }
        .summary-box p { margin: 0; color: #666; font-size: 11px; }
        .formula { background: #f7f7f7; border: 1px solid #ddd; padding: 10px; text-align: center; margin: 15px 0; }
        .net-total { background: #d4edda; border: 1px solid #c3e6cb; padding: 12px; text-align: center; font-size: 16px; margin-top: 15px; }
        h4 { margin: 20px 0 8px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table th, table td { border: 1px solid #e0e0e0; padding: 7px; }
        table th { background-color: #f4f4f4; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 16px; font-size: 10px; color: #777; }
    </style>
</head>
<body>
    <div class="header-bar">
        <div class="title">{{ $setting->nama_perusahaan ?? 'COMPANY NAME' }} — Net Earnings Report</div>
        <div class="period">{{ $period }}</div>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h3>{{ format_uang($salesProfit) }}</h3>
            <p>Sales Profit</p>
        </div>
        <div class="summary-box">
            <h3>{{ format_uang($totalExpenses) }}</h3>
            <p>Total Expenses</p>
        </div>
        <div class="summary-box">
            <h3>{{ format_uang($netEarnings) }}</h3>
            <p>Net Earnings</p>
        </div>
    </div>

    <div class="formula">
        Net Earnings = Sales Profit ({{ format_uang($salesProfit) }}) − Expenses ({{ format_uang($totalExpenses) }}) = <strong>{{ format_uang($netEarnings) }}</strong>
    </div>

    <h4>Sales Profit Breakdown</h4>
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th class="text-right">Qty Sold</th>
                <th class="text-right">BP</th>
                <th class="text-right">SP</th>
                <th class="text-right">Profit/Unit</th>
                <th class="text-right">Total Profit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($salesRows as $row)
            <tr>
                <td>{{ $row['item_name'] }}</td>
                <td class="text-right">{{ format_uang($row['qty_sold']) }}</td>
                <td class="text-right">{{ format_uang($row['buying_price']) }}</td>
                <td class="text-right">{{ format_uang($row['selling_price']) }}</td>
                <td class="text-right">{{ format_uang($row['profit_per_unit']) }}</td>
                <td class="text-right">{{ format_uang($row['total_profit']) }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">No sales for the selected period.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th>Total</th>
                <th class="text-right">{{ format_uang($totalQtySold) }}</th>
                <th colspan="3"></th>
                <th class="text-right">{{ format_uang($salesProfit) }}</th>
            </tr>
        </tfoot>
    </table>

    <h4>Expenses</h4>
    <table>
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="15%">Date</th>
                <th>Description</th>
                <th class="text-right" width="15%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expenseRows as $index => $row)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $row['date_formatted'] }}</td>
                <td>{{ $row['description'] }}</td>
                <td class="text-right">{{ format_uang($row['amount']) }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="text-center">No expenses recorded.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-right">Total Expenses</th>
                <th class="text-right">{{ format_uang($totalExpenses) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="net-total">
        <strong>Total Net Earnings: {{ format_uang($netEarnings) }}</strong>
    </div>

    <div class="footer">
        Generated on: {{ date('Y-m-d H:i:s') }} • Period: {{ $start->format('F d, Y') }} to {{ $end->format('F d, Y') }}
    </div>
</body>
</html>
