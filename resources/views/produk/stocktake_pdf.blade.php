<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 9pt; color: #111; margin: 12px; }
        h1 { font-size: 16pt; margin: 0 0 6px 0; }
        .meta { font-size: 9pt; color: #444; margin-bottom: 14px; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #222; padding: 5px 6px; vertical-align: top; }
        th { background: #eee; font-weight: bold; font-size: 8.5pt; }
        .num { text-align: right; white-space: nowrap; }
        .footer { margin-top: 16px; font-size: 8pt; color: #555; line-height: 1.5; }
        .muted { color: #666; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        <strong>{{ $setting->nama_perusahaan ?? config('app.name') }}</strong><br>
        Location: <strong>{{ $shopLabel }}</strong>
        @if(!empty($lowStockOnly))
            <br><span class="muted">Filter: products at or below reorder level only</span>
        @endif
        <br><span class="muted">Printed: {{ $generatedAt }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:13%;">Code</th>
                <th style="width:34%;">Product</th>
                <th style="width:16%;">Category</th>
                <th style="width:10%;" class="num">System qty</th>
                <th style="width:10%;" class="num">Reorder</th>
                <th style="width:14%;" class="num">Physical count</th>
            </tr>
        </thead>
        <tbody>
        @forelse($products as $i => $p)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ trim((string) ($p->item_code ?? '')) !== '' ? $p->item_code : ($p->kode_produk ?? '—') }}</td>
                <td>{{ $p->nama_produk ?? '—' }}</td>
                <td>{{ $p->nama_kategori ?? '—' }}</td>
                <td class="num">{{ format_uang($p->stok ?? 0) }}</td>
                <td class="num">
                    @if(isset($p->reorder) && $p->reorder !== null && $p->reorder !== '' && (float) $p->reorder > 0)
                        {{ format_uang($p->reorder) }}
                    @else
                        —
                    @endif
                </td>
                <td class="num">&nbsp;</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align:center;padding:12px;">No products match the current filters.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">
        Enter the counted quantity in the last column. Use the same unit as system stock (e.g. packs).<br>
        Verified by: ________________________________ &nbsp;&nbsp; Date: ______________
    </div>
</body>
</html>
