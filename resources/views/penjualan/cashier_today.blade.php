@extends('layouts.master')

@section('title')
    My sales today
@endsection

@section('breadcrumb')
    @parent
    <li class="active">My sales today</li>
@endsection

@push('css')
    <style>
        .sales-history-header { margin-bottom: 16px; }
        .sales-history-header h1 { font-size: 24px; font-weight: 700; margin: 0 0 6px 0; color: #111827; }
        .sales-history-header .sub { color: #6b7280; font-size: 14px; margin: 0; }
        .sales-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; }
        .sales-search-wrap { flex: 1; min-width: 200px; max-width: 420px; position: relative; }
        .sales-search-wrap .fa-search { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #9ca3af; }
        .sales-search-wrap input { padding-left: 36px; border-radius: 8px; border: 1px solid #e5e7eb; height: 40px; }
        .sales-payment-filters .btn { border-radius: 8px; padding: 8px 16px; font-weight: 600; border: 1px solid #e5e7eb; background: #fff; color: #374151; }
        .sales-payment-filters .btn.active { background: #1f2937; color: #fff; border-color: #1f2937; }
        .sales-summary-bar { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 16px; margin-bottom: 14px; font-size: 14px; color: #6b7280; }
        .sales-summary-bar strong { color: #111827; font-size: 18px; }
        .sales-table-wrap { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }
        .sales-pay-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; color: #fff; }
        .sales-pay-badge-cash { background: #16a34a; }
        .sales-pay-badge-mpesa { background: #2563eb; }
        .sales-pay-badge-card { background: #9333ea; }
        .sales-pay-badge-split { background: #d97706; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="sales-history-header">
                <h1>My sales today</h1>
                <p class="sub">Line items you sold today in your current shop session.</p>
                <p class="sub" style="margin-top: 8px;">
                    <a href="{{ route('produk.catalog') }}" class="btn btn-default btn-sm btn-flat"><i class="fa fa-cubes"></i> Shop stock levels</a>
                    <a href="{{ route('transaksi.baru') }}" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-shopping-bag"></i> POS</a>
                </p>
            </div>

            <div class="sales-toolbar">
                <div class="sales-search-wrap">
                    <i class="fa fa-search"></i>
                    <input type="text" id="sales-search" class="form-control" placeholder="Search product or receipt…" autocomplete="off">
                </div>
                <div class="sales-payment-filters btn-group" role="group">
                    <button type="button" class="btn btn-default payment-btn active" data-payment="all">All</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="cash">Cash</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="mpesa">M-Pesa</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="card">Card</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="split">Split</button>
                </div>
            </div>

            <input type="hidden" id="payment-filter" value="all">

            <div class="sales-summary-bar">
                <span id="sales-summary-count">0 lines</span>
                <span>Net total: <strong id="sales-summary-total">KSh 0</strong></span>
            </div>

            <div class="sales-table-wrap">
                <table id="cashier-today-table" class="table table-hover table-penjualan" style="width:100%">
                    <thead>
                        <tr>
                            <th width="4%">#</th>
                            <th>Date</th>
                            <th>Receipt #</th>
                            <th>Product</th>
                            <th>Payment</th>
                            <th>Qty</th>
                            <th>Unit price</th>
                            <th>Total</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    @includeIf('penjualan.detail')
@endsection

@push('scripts')
<script>
    let table, table1;

    function formatKsh(num) {
        var n = parseFloat(num) || 0;
        return n.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function updateSummaryFromJson(json) {
        if (json && json.summary) {
            var c = json.summary.count != null ? json.summary.count : (json.recordsFiltered || 0);
            var t = json.summary.total != null ? json.summary.total : 0;
            $('#sales-summary-count').text(c + ' line(s)');
            $('#sales-summary-total').text('KSh ' + formatKsh(t));
        }
    }

    $(function () {
        table = $('#cashier-today-table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            dom: 'rtip',
            ajax: {
                url: '{{ route('penjualan.my-sales-today.data') }}',
                data: function (d) {
                    d.payment_method = $('#payment-filter').val();
                },
                dataSrc: function (json) {
                    updateSummaryFromJson(json);
                    return json.data;
                }
            },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'saledate', name: 'saledate' },
                { data: 'receipt_no', name: 'receipt_no' },
                { data: 'nama_produk', name: 'nama_produk' },
                { data: 'payment_method', name: 'payment_method', searchable: false, sortable: false },
                { data: 'qty', name: 'qty', searchable: false, sortable: false },
                { data: 'unit_price', name: 'unit_price', searchable: false, sortable: false },
                { data: 'line_total', name: 'line_total', searchable: false, sortable: false },
                { data: 'aksi', searchable: false, sortable: false },
            ],
            order: [[1, 'desc']]
        });

        $('#sales-search').on('keyup', function () {
            table.search(this.value).draw();
        });

        $('.payment-btn').on('click', function () {
            $('.payment-btn').removeClass('active');
            $(this).addClass('active');
            $('#payment-filter').val($(this).data('payment'));
            table.ajax.reload();
        });

        table1 = $('.table-detail').DataTable({
            processing: true,
            bSort: false,
            dom: 'Brt',
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'kode_produk' },
                { data: 'nama_produk' },
                { data: 'harga_jual' },
                { data: 'jumlah' },
                { data: 'subtotal' },
            ]
        });
    });

    function showDetail(url) {
        $('#modal-detail').modal('show');
        table1.ajax.url(url);
        table1.ajax.reload();
    }

    function reprintReceipt(url) {
        var printWindow = window.open(url, 'Print Receipt', 'height=600,width=500');
        printWindow.onload = function () {
            setTimeout(function () { printWindow.print(); }, 500);
        };
    }
</script>
@endpush
