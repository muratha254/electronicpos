<!DOCTYPE html>
<html>
<head>
    <title>Expense Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        .header-bar {
            background: #f15a24;
            color: #fff;
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 12px;
        }
        .header-bar .title { font-size: 16px; font-weight: bold; }
        .header-bar .period { font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table th, table td { border: 1px solid #e0e0e0; padding: 8px; }
        table th { background-color: #f4f4f4; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        tfoot th { background-color: #d4edda; }
        .footer { margin-top: 16px; font-size: 10px; color: #777; }
    </style>
</head>
<body>
    <div class="header-bar">
        <div class="title">{{ $setting->nama_perusahaan ?? 'COMPANY NAME' }} — Expense Report</div>
        <div class="period">{{ $period }}</div>
    </div>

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
            @forelse($reportRows as $index => $row)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $row['date_formatted'] }}</td>
                <td>{{ $row['description'] }}</td>
                <td class="text-right">{{ format_uang($row['amount']) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">No expenses recorded for the selected period.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-right">Total ({{ $totalCount }} {{ $totalCount === 1 ? 'entry' : 'entries' }})</th>
                <th class="text-right">{{ format_uang($totalAmount) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Generated on: {{ date('Y-m-d H:i:s') }} • Period: {{ $start->format('F d, Y') }} to {{ $end->format('F d, Y') }}
    </div>
</body>
</html>
