<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Orders</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        .header { text-align: center; margin-bottom: 12px; }
        .header h2 { margin: 4px 0; font-size: 16px; }
        .filters { margin-bottom: 12px; font-size: 9px; }
        .filters p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 5px 6px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 12px; font-size: 9px; text-align: center; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper($setting->nama_perusahaan ?? 'Purchase Orders') }}</h2>
        @if($setting && $setting->alamat)
            <p style="font-size: 9px;">{{ $setting->alamat }}</p>
        @endif
        <p style="margin-top: 6px;"><strong>Purchase Orders List</strong></p>
    </div>

    <div class="filters">
        <p><strong>Applied filters</strong></p>
        @foreach($filterSummary as $label => $value)
            <p>{{ $label }}: {{ $value }}</p>
        @endforeach
        <p>Generated: {{ now()->format('Y-m-d H:i:s') }}</p>
        <p>Total orders: {{ $purchaseOrders->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>PO Number</th>
                <th>Order Date</th>
                <th>Created</th>
                <th>Branch</th>
                <th>Supplier</th>
                <th>Status</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Received</th>
                <th class="text-right">Amount (KES)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($purchaseOrders as $index => $order)
            @php
                $uniqueSuppliers = $order->items->map(function ($item) use ($order) {
                    if ($item->supplier_id && $item->supplier) {
                        return $item->supplier->nama;
                    }
                    if ($item->product && $item->product->supplier) {
                        return $item->product->supplier->nama;
                    }
                    return $order->supplier->nama ?? null;
                })->unique()->filter();
                $supplierLabel = $uniqueSuppliers->count() > 1
                    ? 'Multiple Suppliers'
                    : ($uniqueSuppliers->first() ?? $order->supplier->nama ?? 'N/A');
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $order->po_number }}</td>
                <td>{{ optional($order->order_date)->format('Y-m-d') ?? '-' }}</td>
                <td>{{ optional($order->created_at)->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ $order->shop->shop_name ?? 'N/A' }}</td>
                <td>{{ $supplierLabel }}</td>
                <td>{{ $order->status_label }}</td>
                <td class="text-right">{{ number_format($order->items->sum('quantity')) }}</td>
                <td class="text-right">{{ number_format($order->items->sum('received_quantity')) }}</td>
                <td class="text-right">{{ number_format((float) $order->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center">No purchase orders match the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
        @if($purchaseOrders->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="9" class="text-right"><strong>Grand total (KES):</strong></td>
                <td class="text-right"><strong>{{ number_format($grandTotal, 2) }}</strong></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer">
        <p>Exported on {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>
</body>
</html>
