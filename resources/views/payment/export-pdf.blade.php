<!DOCTYPE html>
<html>
<head>
    <title>Payment Details - {{ $payment->reference_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            margin: 0;
            padding: 5px;
        }
        .page-container {
            width: 100%;
            position: relative;
        }
        .copy-section {
            width: 48%;
            border: 2px solid #000;
            padding: 8px;
            box-sizing: border-box;
            float: left;
            margin-right: 2%;
        }
        .copy-section:last-child {
            margin-right: 0;
        }
        .copy-header {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 5px;
            padding: 3px;
            background-color: #f0f0f0;
            border-bottom: 1px solid #000;
        }
        .header {
            text-align: center;
            margin-bottom: 8px;
        }
        .header img {
            width: 40px;
            height: 40px;
        }
        .header h2 {
            margin: 2px 0;
            font-size: 14px;
        }
        .header h3 {
            margin: 2px 0;
            font-size: 11px;
        }
        .info-section {
            margin-bottom: 8px;
        }
        .info-section h3 {
            background-color: #f0f0f0;
            padding: 3px;
            margin: 0 0 5px 0;
            font-size: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8px;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 3px;
            text-align: left;
        }
        table th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 8px;
        }
        .summary {
            font-weight: bold;
        }
        .items-table {
            font-size: 7px;
        }
        .items-table th, .items-table td {
            padding: 2px;
        }
    </style>
</head>
<body>
    <div class="page-container">
        <!-- Supplier Copy -->
        <div class="copy-section">
            <div class="copy-header">SUPPLIER COPY</div>
            <div class="header">
                @if($setting && $setting->path_logo)
                    <img src="{{ public_path($setting->path_logo) }}" alt="Logo" style="max-width: 40px; max-height: 40px;">
                @endif
                <h2>{{ $setting->nama_perusahaan ?? 'UTAMADUNI CRAFT CENTER' }}</h2>
                <h3>Payment Details</h3>
            </div>

            <div class="info-section">
                <h3>Payment Information</h3>
                <table>
                    <tr>
                        <th width="40%">Reference Number</th>
                        <td>{{ $payment->reference_number }}</td>
                    </tr>
                    <tr>
                        <th>Payment Date</th>
                        <td>{{ $payment->date ? \Carbon\Carbon::parse($payment->date)->format('d/m/Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Payment Amount</th>
                        <td><strong>Ksh {{ number_format($payment->amount, 2) }}</strong></td>
                    </tr>
                    <tr>
                        <th>Payment Type</th>
                        <td>{{ $payment->type ?? 'Cash' }}</td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Supplier Information</h3>
                <table>
                    <tr>
                        <th width="40%">Name</th>
                        <td>{{ $payment->supplier->nama ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td>{{ $payment->supplier->telepon ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td>{{ $payment->supplier->alamat ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Summary</h3>
                <table>
                    <tr>
                        <th width="60%">Items Paid For</th>
                        <td><strong>{{ count($items) }}</strong></td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Items Paid For</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Code</th>
                            <th>Product</th>
                            <th>Shop</th>
                            <th>Qty</th>
                            <th>Amount</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item['product_code'] }}</td>
                            <td>{{ $item['product_name'] }}</td>
                            <td>{{ strlen($item['shop_name'] ?? 'N/A') > 10 ? substr($item['shop_name'] ?? 'N/A', 0, 10) . '...' : ($item['shop_name'] ?? 'N/A') }}</td>
                            <td>{{ $item['quantity'] }}</td>
                            <td>{{ number_format($item['purchase_amount'] ?? 0, 0) }}</td>
                            <td>{{ number_format($item['amount_paid'] ?? 0, 0) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="summary">
                            <td colspan="6" style="text-align: right;">Total Paid:</td>
                            <td>Ksh {{ number_format(collect($items)->sum('amount_paid'), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Company Copy -->
        <div class="copy-section">
            <div class="copy-header">COMPANY COPY</div>
            <div class="header">
                @if($setting && $setting->path_logo)
                    <img src="{{ public_path($setting->path_logo) }}" alt="Logo" style="max-width: 40px; max-height: 40px;">
                @endif
                <h2>{{ $setting->nama_perusahaan ?? 'UTAMADUNI CRAFT CENTER' }}</h2>
                <h3>Payment Details</h3>
            </div>

            <div class="info-section">
                <h3>Payment Information</h3>
                <table>
                    <tr>
                        <th width="40%">Reference Number</th>
                        <td>{{ $payment->reference_number }}</td>
                    </tr>
                    <tr>
                        <th>Payment Date</th>
                        <td>{{ $payment->date ? \Carbon\Carbon::parse($payment->date)->format('d/m/Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Payment Amount</th>
                        <td><strong>Ksh {{ number_format($payment->amount, 2) }}</strong></td>
                    </tr>
                    <tr>
                        <th>Payment Type</th>
                        <td>{{ $payment->type ?? 'Cash' }}</td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Supplier Information</h3>
                <table>
                    <tr>
                        <th width="40%">Name</th>
                        <td>{{ $payment->supplier->nama ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td>{{ $payment->supplier->telepon ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td>{{ $payment->supplier->alamat ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Summary</h3>
                <table>
                    <tr>
                        <th width="60%">Items Paid For</th>
                        <td><strong>{{ count($items) }}</strong></td>
                    </tr>
                </table>
            </div>

            <div class="info-section">
                <h3>Items Paid For</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Code</th>
                            <th>Product</th>
                            <th>Shop</th>
                            <th>Qty</th>
                            <th>Amount</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item['product_code'] }}</td>
                            <td>{{ $item['product_name'] }}</td>
                            <td>{{ strlen($item['shop_name'] ?? 'N/A') > 10 ? substr($item['shop_name'] ?? 'N/A', 0, 10) . '...' : ($item['shop_name'] ?? 'N/A') }}</td>
                            <td>{{ $item['quantity'] }}</td>
                            <td>{{ number_format($item['purchase_amount'] ?? 0, 0) }}</td>
                            <td>{{ number_format($item['amount_paid'] ?? 0, 0) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="summary">
                            <td colspan="6" style="text-align: right;">Total Paid:</td>
                            <td>Ksh {{ number_format(collect($items)->sum('amount_paid'), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</body>
</html>












