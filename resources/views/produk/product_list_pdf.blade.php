<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #000; margin: 10px; }
        h1 { font-size: 13pt; margin: 0 0 4px 0; }
        .meta { font-size: 8pt; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 3px 4px; }
        th { background: #e8e8e8; font-weight: bold; }
        .num { text-align: right; }
        .footer { margin-top: 8px; font-size: 7pt; color: #444; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        <strong>{{ $companyName }}</strong><br>
        Location: <strong>{{ $shopLabel }}</strong>
        @if(!empty($lowStockOnly))
            <br>Filter: products at or below reorder level only
        @endif
        <br>Printed: {{ $generatedAt }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:10%;">SKU</th>
                <th style="width:28%;">Product name</th>
                <th style="width:10%;" class="num">Qty in</th>
                <th style="width:10%;" class="num">Qty sold</th>
                <th style="width:12%;" class="num">Remaining qty</th>
                <th style="width:13%;" class="num">Min selling price</th>
                <th style="width:13%;" class="num">Max selling price</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $row['item_code'] }}</td>
                <td>{{ $row['nama_produk'] }}</td>
                <td class="num">{{ number_format($row['qty_in'], 2, '.', ',') }}</td>
                <td class="num">{{ number_format($row['qty_sold'], 2, '.', ',') }}</td>
                <td class="num">{{ number_format($row['remaining'], 2, '.', ',') }}</td>
                <td class="num">
                    @if($row['min_selling_price'] === null)
                        -
                    @else
                        Ksh {{ number_format($row['min_selling_price'], 2, '.', ',') }}
                    @endif
                </td>
                <td class="num">
                    @if($row['max_selling_price'] === null)
                        -
                    @else
                        Ksh {{ number_format($row['max_selling_price'], 2, '.', ',') }}
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:10px;">No products match the current filters.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">
        Qty in / sold match the product list. Remaining qty is current stock.
    </div>
</body>
</html>
