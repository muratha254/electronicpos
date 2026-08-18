<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase vs Sales Comparison Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            padding: 0;
        }
        .period {
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-success {
            color: #28a745;
        }
        .text-danger {
            color: #dc3545;
        }
        .summary-box {
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #ddd;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 30px;
            font-size: 11px;
            text-align: right;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Purchase vs Sales Comparison Report</h2>
        @if(isset($setting) && $setting->nama_perusahaan)
        <div>{{ $setting->nama_perusahaan }}</div>
        @endif
        <div class="period">Period: {{ $periodLabel }}</div>
    </div>

    <!-- Summary Section -->
    <div class="summary-box">
        <h3 style="margin-top: 0;">Summary</h3>
        <div class="summary-row">
            <span><strong>Total Sales:</strong></span>
            <span class="text-success text-right">Ksh {{ number_format($totalSales, 2) }} ({{ $salesCount }} transactions)</span>
        </div>
        <div class="summary-row">
            <span><strong>Total Purchases:</strong></span>
            <span class="text-danger text-right">Ksh {{ number_format($totalPurchases, 2) }} ({{ $purchasesCount }} transactions)</span>
        </div>
        <div class="summary-row">
            <span><strong>Net Profit/Loss:</strong></span>
            <span class="text-right {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">Ksh {{ number_format($profit, 2) }}</span>
        </div>
        <div class="summary-row">
            <span><strong>Profit Margin:</strong></span>
            <span class="text-right">{{ number_format($profitMargin, 2) }}%</span>
        </div>
    </div>

    <!-- Daily Comparison Table -->
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th class="text-right">Sales</th>
                <th class="text-right">Purchases</th>
                <th class="text-right">Profit/Loss</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dailyData as $day)
            <tr>
                <td>{{ $day['date_formatted'] }}</td>
                <td class="text-right text-success">Ksh {{ number_format($day['sales'], 2) }}</td>
                <td class="text-right text-danger">Ksh {{ number_format($day['purchases'], 2) }}</td>
                <td class="text-right {{ $day['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    Ksh {{ number_format($day['profit'], 2) }}
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td><strong>Total</strong></td>
                <td class="text-right text-success"><strong>Ksh {{ number_format($totalSales, 2) }}</strong></td>
                <td class="text-right text-danger"><strong>Ksh {{ number_format($totalPurchases, 2) }}</strong></td>
                <td class="text-right {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">
                    <strong>Ksh {{ number_format($profit, 2) }}</strong>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Generated on: {{ date('Y-m-d H:i:s') }}
    </div>
</body>
</html>
















