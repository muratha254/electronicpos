@extends('layouts.master')

@section('title')
    Sales List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Sales List</li>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css') }}">
    <style>
        .sales-history-header {
            margin-bottom: 20px;
        }
        .sales-history-header .eyebrow {
            color: #6b7280;
            font-size: 13px;
            margin: 0 0 4px 0;
        }
        .sales-history-header h1 {
            font-size: 26px;
            font-weight: 700;
            margin: 0 0 6px 0;
            color: #111827;
        }
        .sales-history-header .sub {
            color: #6b7280;
            font-size: 14px;
            margin: 0;
        }
        .sales-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .sales-search-wrap {
            flex: 1;
            min-width: 200px;
            max-width: 420px;
            position: relative;
        }
        .sales-search-wrap .fa-search {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        .sales-search-wrap input {
            padding-left: 36px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            height: 40px;
        }
        .sales-payment-filters .btn {
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 600;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #374151;
        }
        .sales-payment-filters .btn.active {
            background: #1f2937;
            color: #fff;
            border-color: #1f2937;
        }
        .sales-payment-filters .btn:hover:not(.active) {
            background: #f9fafb;
        }
        .sales-summary-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            align-items: baseline;
            gap: 16px;
            margin-bottom: 16px;
            font-size: 14px;
            color: #6b7280;
        }
        .sales-summary-bar strong {
            color: #111827;
            font-size: 18px;
        }
        .sales-summary-bar .sales-summary-profit strong {
            color: #15803d;
        }
        .sales-summary-bar .sales-summary-profit.profit-negative strong {
            color: #b91c1c;
        }
        .sales-table-wrap {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .sales-table-wrap .table {
            margin-bottom: 0;
        }
        .sales-table-wrap .table thead th {
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.04em;
            color: #9ca3af;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
            padding: 12px 16px;
        }
        .sales-table-wrap .table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            border-top: 1px solid #f3f4f6;
        }
        .sales-pay-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
        }
        .sales-pay-badge-cash { background: #16a34a; }
        .sales-pay-badge-mpesa { background: #2563eb; }
        .sales-pay-badge-card { background: #9333ea; }
        .sales-pay-badge-split { background: #d97706; }
        .sales-toolbar-actions .btn {
            border-radius: 8px;
        }
        .sales-payment-cards {
            margin-bottom: 18px;
        }
        .sales-pay-card {
            border-radius: 10px;
            padding: 16px 18px;
            border: 1px solid #e5e7eb;
            background: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            height: 100%;
        }
        .sales-pay-card .label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6b7280;
            margin-bottom: 6px;
        }
        .sales-pay-card .amount {
            font-size: 22px;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }
        .sales-pay-card .hint {
            font-size: 12px;
            color: #9ca3af;
            margin: 8px 0 0 0;
        }
        .sales-pay-card-cash {
            border-left: 4px solid #16a34a;
        }
        .sales-pay-card-mpesa {
            border-left: 4px solid #2563eb;
        }
        .sales-pay-card-card {
            border-left: 4px solid #9333ea;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="sales-history-header">
                <p class="eyebrow">In-store sales</p>
                <h1>Sales List</h1>
                <p class="sub">View and manage completed POS sales and exports</p>
            </div>

            <div class="sales-toolbar">
                <div class="sales-search-wrap">
                    <i class="fa fa-search"></i>
                    <input type="text" id="sales-search" class="form-control" placeholder="Search by product or receipt…" autocomplete="off">
                </div>
                <div class="sales-payment-filters btn-group" role="group">
                    <button type="button" class="btn btn-default payment-btn active" data-payment="all">All</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="cash">Cash</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="mpesa">M-Pesa</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="card">Card</button>
                    <button type="button" class="btn btn-default payment-btn" data-payment="split">Split</button>
                </div>
                <div class="sales-toolbar-actions">
                    <button type="button" onclick="updatePeriode()" class="btn btn-default btn-flat"><i class="fa fa-calendar"></i> Date range</button>
                    <a href="#" id="export-sales-pdf" class="btn btn-default btn-flat" title="Balance-sheet style PDF"><i class="fa fa-file-pdf-o text-danger"></i> PDF</a>
                    <a href="#" id="export-sales-excel" class="btn btn-default btn-flat" title="Summary + line items"><i class="fa fa-file-excel-o text-success"></i> Excel</a>
                    <button type="button" class="btn btn-warning btn-flat" id="printButton"><i class="fa fa-print"></i> Print</button>
                    <a href="{{ route('transaksi.baru') }}" class="btn btn-primary btn-flat"><i class="fa fa-plus"></i> New sale</a>
                </div>
            </div>

            <input type="hidden" id="payment-filter" value="all">

            <div class="row sales-payment-cards">
                <div class="col-sm-6" style="margin-bottom: 12px;">
                    <div class="sales-pay-card sales-pay-card-cash">
                        <span class="label"><i class="fa fa-money"></i> Cash (net lines)</span>
                        <p class="amount" id="sales-summary-cash">KSh 0</p>
                        <p class="hint">Sale header payment is Cash, blank, or not set.</p>
                    </div>
                </div>
                <div class="col-sm-6" style="margin-bottom: 12px;">
                    <div class="sales-pay-card sales-pay-card-mpesa">
                        <span class="label"><i class="fa fa-mobile"></i> M-Pesa (net lines)</span>
                        <p class="amount" id="sales-summary-mpesa">KSh 0</p>
                        <p class="hint">Sale header payment contains M-Pesa / Mpesa.</p>
                    </div>
                </div>
                <div class="col-sm-6" style="margin-bottom: 12px;">
                    <div class="sales-pay-card sales-pay-card-card">
                        <span class="label"><i class="fa fa-credit-card"></i> Card (net lines)</span>
                        <p class="amount" id="sales-summary-card">KSh 0</p>
                        <p class="hint">Includes pure Card and Card share from Split payments.</p>
                    </div>
                </div>
            </div>

            <div class="sales-summary-bar">
                <span id="sales-summary-count">0 sales</span>
                <span>Net total: <strong id="sales-summary-total">KSh 0</strong></span>
                <span class="sales-summary-profit">Est. profit: <strong id="sales-summary-profit">KSh 0</strong></span>
            </div>

            <div class="sales-table-wrap">
                <table id="yourDataTable" class="table table-hover table-penjualan">
                    <thead>
                        <tr>
                            <th width="4%">#</th>
                            <th>Date</th>
                            <th>Receipt #</th>
                            <th>Product</th>
                            <th>Payment</th>
                            <th>Qty</th>
                            <th>Buying price</th>
                            <th>Unit price</th>
                            <th>Total</th>
                            <th title="Net line − cost (qty × product buy price); uses current buy price on the product">Est. profit</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    @includeIf('penjualan.detail')
    @includeIf('penjualan.form')
@endsection

@push('scripts')
    <script src="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js') }}"></script>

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
                var p = json.summary.profit != null ? json.summary.profit : 0;
                $('#sales-summary-count').text(c + ' sales');
                $('#sales-summary-total').text('KSh ' + formatKsh(t));
                $('#sales-summary-profit').text('KSh ' + formatKsh(p));
                $('.sales-summary-profit').toggleClass('profit-negative', parseFloat(p) < -0.0001);
                if (json.summary.paid_cash != null) {
                    $('#sales-summary-cash').text('KSh ' + formatKsh(json.summary.paid_cash));
                }
                if (json.summary.paid_mpesa != null) {
                    $('#sales-summary-mpesa').text('KSh ' + formatKsh(json.summary.paid_mpesa));
                }
                if (json.summary.paid_card != null) {
                    $('#sales-summary-card').text('KSh ' + formatKsh(json.summary.paid_card));
                }
            }
        }

        $(function () {
            table = $('.table-penjualan').DataTable({
                responsive: true,
                processing: true,
                serverSide: true,
                autoWidth: false,
                dom: 'rtip',
                ajax: {
                    url: '{{ route('penjualan.data') }}',
                    data: function (d) {
                        d.start_date = $('#start_date').val();
                        d.end_date = $('#end_date').val();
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
                    { data: 'buy_price', name: 'buy_price', searchable: false, sortable: false },
                    { data: 'unit_price', name: 'unit_price', searchable: false, sortable: false },
                    { data: 'line_total', name: 'line_total', searchable: false, sortable: false },
                    { data: 'line_profit', name: 'line_profit', searchable: false, sortable: false },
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

            $('.datepicker').datepicker({
                format: 'yyyy-mm-dd',
                autoclose: true
            });

            function salesHistoryExportQuery() {
                return $.param({
                    start_date: $('#start_date').val() || '',
                    end_date: $('#end_date').val() || '',
                    payment_method: $('#payment-filter').val() || 'all'
                });
            }

            $('#export-sales-pdf').on('click', function (e) {
                e.preventDefault();
                window.open('{{ route("penjualan.export.summary.pdf") }}?' + salesHistoryExportQuery(), '_blank');
            });

            $('#export-sales-excel').on('click', function (e) {
                e.preventDefault();
                window.location.href = '{{ route("penjualan.export.summary.excel") }}?' + salesHistoryExportQuery();
            });

            $('#printButton').on('click', function () {
                var dataTable = $('#yourDataTable').DataTable();
                if (dataTable.data().any()) {
                    var data = dataTable.rows({ search: 'applied' }).data().toArray();
                    var filteredData = data.map(function (row) {
                        var pay = row.payment_method;
                        if (pay && typeof pay === 'string' && pay.indexOf('<') !== -1) {
                            pay = $('<div>' + pay + '</div>').text();
                        }
                        var lineTot = row.line_total;
                        if (lineTot && typeof lineTot === 'string' && lineTot.indexOf('<') !== -1) {
                            lineTot = $('<div>' + lineTot + '</div>').text();
                        }
                        var lineProfit = row.line_profit;
                        if (lineProfit && typeof lineProfit === 'string' && lineProfit.indexOf('<') !== -1) {
                            lineProfit = $('<div>' + lineProfit + '</div>').text();
                        }
                        return [
                            row.DT_RowIndex,
                            row.saledate,
                            row.receipt_no || '',
                            row.nama_produk,
                            pay,
                            row.qty,
                            row.buy_price,
                            row.unit_price,
                            lineTot,
                            lineProfit || ''
                        ];
                    });

                    var tableHtml = '<table border="1" style="border-collapse: collapse; width:100%;">';
                    tableHtml += '<thead><tr><th>#</th><th>Date</th><th>Receipt #</th><th>Product</th><th>Payment</th><th>Qty</th><th>Buying Price</th><th>Unit Price</th><th>Total</th><th>Est. profit</th></tr></thead>';
                    tableHtml += '<tbody>';
                    filteredData.forEach(function (row) {
                        tableHtml += '<tr>';
                        row.forEach(function (cell) {
                            tableHtml += '<td>' + cell + '</td>';
                        });
                        tableHtml += '</tr>';
                    });
                    tableHtml += '</tbody></table>';

                    var printWindow = window.open('', '_blank');
                    printWindow.document.write('<html><head><title>Sales History</title></head><body>');
                    printWindow.document.write('<h2>Sales List</h2>');
                    printWindow.document.write('<p>Start: ' + ($('#start_date').val() || '') + ' &mdash; End: ' + ($('#end_date').val() || '') + '</p>');
                    printWindow.document.write(tableHtml);
                    printWindow.document.write('</body></html>');
                    printWindow.document.close();
                    printWindow.print();
                } else {
                    alert('No data available to print.');
                }
            });
        });

        function showDetail(url) {
            $('#modal-detail').modal('show');
            table1.ajax.url(url);
            table1.ajax.reload();
        }

        function deleteData(url) {
            if (confirm('Are you sure you want to delete selected data?')) {
                $.post(url, {
                    '_token': $('meta[name="csrf-token"]').attr('content'),
                    '_method': 'delete'
                })
                    .done((response) => {
                        table.ajax.reload();
                    })
                    .fail((errors) => {
                        alert('Unable to delete data');
                        return;
                    });
            }
        }

        function reprintReceipt(url) {
            let printWindow = window.open(url, 'Print Receipt', 'height=600,width=500');
            printWindow.onload = function() {
                setTimeout(function() {
                    printWindow.print();
                }, 500);
            };
        }

        function updatePeriode() {
            $('#modal-form').modal('show');
        }
    </script>
@endpush
