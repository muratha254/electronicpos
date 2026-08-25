<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Receipt</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
        }
        .receipt-title-box {
            display: inline-block;
            border: 1px solid #1e3a8a;
            color: #1e3a8a;
            padding: 4px 18px;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 6px 0;
        }
        .receipt-tagline,
        .receipt-location,
        .receipt-contact {
            margin: 2px 0;
        }
        .receipt-location {
            font-weight: bold;
            text-transform: uppercase;
        }
        table.data td,
        table.data th {
            border: 1px solid #ccc;
            padding: 5px;
        }
        table.data {
            border-collapse: collapse;
            width: 100%;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .policy {
            font-style: italic;
            text-align: center;
            margin-top: 12px;
        }
    </style>
</head>
<body>
    @php
        extract(\App\Support\ReceiptViewData::for($setting, $penjualan));
    @endphp

    <div class="text-center">
        <div class="receipt-title-box">{{ $receiptTitle }}</div>
        <br>
        <div class="company-name">{{ strtoupper((string) ($setting->nama_perusahaan ?? '')) }}</div>
        @if($receiptTagline !== '')
            <div class="receipt-tagline">{{ $receiptTagline }}</div>
        @endif
        @foreach($receiptLocations as $locationLine)
            <div class="receipt-location">{{ strtoupper($locationLine) }}</div>
        @endforeach
        @if($receiptTel !== '')
            <div class="receipt-contact">Tel: {{ $receiptTel }}</div>
        @endif
        @if($receiptWhatsapp !== '')
            <div class="receipt-contact">WhatsApp: {{ $receiptWhatsapp }}</div>
        @endif
    </div>

    <table width="100%" style="margin-top: 16px;">
        <tr>
            <td width="50%">Date: {{ $saleDate->format('d-m-Y') }}</td>
            <td width="50%">No: {{ $penjualan->receiptno }}</td>
        </tr>
        <tr>
            <td colspan="2">Customer: {{ $customerName !== '' ? $customerName : 'Walk-in Customer' }}</td>
        </tr>
        @if($customerName !== '' && strcasecmp($customerName, 'Walk-in Customer') !== 0 && !empty($customerPhone) && strtoupper($customerPhone) !== 'N/A')
        <tr>
            <td colspan="2">Phone: {{ $customerPhone }}</td>
        </tr>
        @endif
    </table>

    <table class="data" style="margin-top: 12px;">
        <thead>
            <tr>
                <th width="8%">Qty</th>
                <th>Particulars</th>
                <th width="12%" class="text-right">{{ '@' }}</th>
                <th width="14%" class="text-right">Kshs.</th>
                <th width="8%" class="text-right">Cts.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detail as $item)
                @php
                    $lineTotal = (float) \App\Models\PenjualanDetail::computeLineSubtotal(
                        (float) $item->harga_jual,
                        (int) $item->jumlah,
                        (float) $item->diskon
                    );
                    $lineKshs = (int) floor($lineTotal);
                    $lineCts = (int) round(($lineTotal - $lineKshs) * 100);
                @endphp
                <tr>
                    <td class="text-center">{{ $item->jumlah }}</td>
                    <td>{{ optional($item->produk)->nama_produk }}</td>
                    <td class="text-right">{{ format_uang($item->harga_jual) }}</td>
                    <td class="text-right">{{ format_uang($lineKshs) }}</td>
                    <td class="text-right">{{ $lineCts > 0 ? str_pad((string) $lineCts, 2, '0', STR_PAD_LEFT) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                <td class="text-right"><strong>{{ format_uang($receiptPayable) }}</strong></td>
            </tr>
            <tr>
                <td colspan="4" class="text-right">Paid</td>
                <td class="text-right">{{ format_uang($receiptPaid) }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right">Balance</td>
                <td class="text-right">{{ format_uang($receiptBalance) }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right">Status</td>
                <td class="text-right"><strong>{{ strtoupper($receiptPaymentStatus) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <p class="policy">{{ $receiptPolicy }}</p>
    @if($servedByName !== '')
        <p style="text-align: center; margin-top: 6px;">Served by: {{ strtoupper($servedByName) }}</p>
    @endif
</body>
</html>
