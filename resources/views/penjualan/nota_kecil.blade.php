<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Receipt</title>

    <?php
    $style = '
    <style>
        * {
            font-family: "consolas", monospace, sans-serif;
        }
        body {
            margin: 0;
            padding: 4px 2px;
            color: #000;
        }
        p {
            display: block;
            margin: 2px 0;
            font-size: 9pt;
            line-height: 1.25;
        }
        .receipt-title-box {
            display: inline-block;
            border: 1px solid #000;
            padding: 2px 14px;
            font-weight: bold;
            font-size: 10pt;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .company-name {
            font-size: 11pt;
            font-weight: bold;
            margin: 4px 0 2px;
            letter-spacing: 0.4px;
        }
        .receipt-tagline {
            font-size: 8pt;
            margin: 0 0 4px;
        }
        .receipt-location {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .receipt-contact {
            font-size: 8.5pt;
        }
        .receipt-meta {
            margin: 8px 0 4px;
            font-size: 9pt;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.items thead {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }
        table.items th,
        table.items td {
            font-size: 8pt;
            padding: 2px 1px;
            vertical-align: top;
        }
        table.items th {
            font-weight: bold;
        }
        table.items .col-qty {
            width: 8mm;
            text-align: center;
        }
        table.items .col-particulars {
            text-align: left;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        table.items .col-rate,
        table.items .col-kshs,
        table.items .col-cts {
            text-align: right;
            white-space: nowrap;
        }
        table.items .col-cts {
            width: 7mm;
        }
        table.items tbody tr td {
            border-bottom: 1px dashed #ccc;
        }
        .receipt-divider {
            text-align: center;
            margin: 4px 0;
            font-size: 8pt;
        }
        .receipt-total {
            width: 100%;
            font-size: 9pt;
            margin-top: 4px;
        }
        .receipt-total td {
            padding: 2px 0;
        }
        .receipt-footer {
            margin-top: 8px;
            font-size: 8pt;
        }
        .receipt-footer .policy {
            text-align: center;
            font-style: italic;
            margin-top: 6px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        @media print {
            @page {
                margin: 0;
                size: 75mm
    ';
    ?>
    <?php
    $style .=
        ! empty($_COOKIE['innerHeight'])
            ? $_COOKIE['innerHeight'] . 'mm; }'
            : '}';
    ?>
    <?php
    $style .= '
            html, body {
                width: 70mm;
            }
            .btn-print {
                display: none;
            }
        }
    </style>
    ';
    ?>

    {!! $style !!}
</head>
<body onload="window.print()">
    <button class="btn-print" style="position: absolute; right: 1rem; top: 1rem;" onclick="window.print()">Print</button>

    @php
        extract(\App\Support\ReceiptViewData::for($setting, $penjualan));
    @endphp

    <div class="text-center">
        <div class="receipt-title-box">{{ $receiptTitle }}</div>

        <p class="company-name">{{ strtoupper((string) ($setting->nama_perusahaan ?? '')) }}</p>

        @if($receiptTagline !== '')
            <p class="receipt-tagline">{{ $receiptTagline }}</p>
        @endif

        @foreach($receiptLocations as $locationLine)
            <p class="receipt-location">{{ strtoupper($locationLine) }}</p>
        @endforeach

        @if($receiptTel !== '')
            <p class="receipt-contact">Tel: {{ $receiptTel }}</p>
        @endif

        @if($receiptWhatsapp !== '')
            <p class="receipt-contact">WhatsApp: {{ $receiptWhatsapp }}</p>
        @endif
    </div>

    <div class="receipt-meta">
        <p>Date: {{ $saleDate->format('d-m-Y') }}</p>
        <p>No: {{ $penjualan->receiptno }}</p>
        <p>Customer: {{ $customerName !== '' ? $customerName : 'Walk-in Customer' }}</p>
        @if($customerName !== '' && strcasecmp($customerName, 'Walk-in Customer') !== 0 && $customerPhone !== '' && strtoupper($customerPhone) !== 'N/A')
            <p>Phone: {{ $customerPhone }}</p>
        @endif
    </div>

    <p class="receipt-divider">===================================</p>

    <table class="items">
        <thead>
            <tr>
                <th class="col-qty">Qty</th>
                <th class="col-particulars">Particulars</th>
                <th class="col-rate">{{ '@' }}</th>
                <th class="col-kshs">Kshs.</th>
                <th class="col-cts">Cts.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detail as $item)
                @php
                    $nm = optional($item->produk)->nama_produk ?? '';
                    $nm = \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', trim(strip_tags((string) $nm))), 42, '');
                    $lineTotal = (float) \App\Models\PenjualanDetail::computeLineSubtotal(
                        (float) $item->harga_jual,
                        (int) $item->jumlah,
                        (float) $item->diskon
                    );
                    $lineKshs = (int) floor($lineTotal);
                    $lineCts = (int) round(($lineTotal - $lineKshs) * 100);
                @endphp
                <tr>
                    <td class="col-qty">{{ $item->jumlah }}</td>
                    <td class="col-particulars">{{ $nm }}</td>
                    <td class="col-rate">{{ format_uang($item->harga_jual) }}</td>
                    <td class="col-kshs">{{ format_uang($lineKshs) }}</td>
                    <td class="col-cts">{{ $lineCts > 0 ? str_pad((string) $lineCts, 2, '0', STR_PAD_LEFT) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="receipt-divider">-----------------------------------</p>

    <table class="receipt-total">
        <tr>
            <td><strong>TOTAL</strong></td>
            <td class="text-right"><strong>{{ format_uang($receiptPayable) }}</strong></td>
        </tr>
        <tr>
            <td>Paid</td>
            <td class="text-right">{{ format_uang($receiptPaid) }}</td>
        </tr>
        <tr>
            <td>Balance</td>
            <td class="text-right">{{ format_uang($receiptBalance) }}</td>
        </tr>
        <tr>
            <td>Status</td>
            <td class="text-right"><strong>{{ strtoupper($receiptPaymentStatus) }}</strong></td>
        </tr>
    </table>

    <div class="receipt-footer">
        <p class="policy">{{ $receiptPolicy }}</p>
        @if($servedByName !== '')
            <p class="policy" style="font-style: normal; margin-top: 4px;">Served by: {{ strtoupper($servedByName) }}</p>
        @endif
    </div>

    <script>
        let body = document.body;
        let html = document.documentElement;
        let height = Math.max(
            body.scrollHeight, body.offsetHeight,
            html.clientHeight, html.scrollHeight, html.offsetHeight
        );

        document.cookie = "innerHeight=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
        document.cookie = "innerHeight="+ ((height + 50) * 0.264583);
    </script>
</body>
</html>
