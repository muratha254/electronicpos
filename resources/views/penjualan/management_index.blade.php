@extends('layouts.master')

@section('title')
    Management Sales List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Management Sales List</li>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css') }}">
@endpush

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-gift"></i> Management Sales List</h3>
                    <div class="box-tools pull-right">
                        <button onclick="updatePeriode()" class="btn btn-primary btn-flat"><i class="fa fa-plus-circle"></i> Search By Date</button>
                        <button class="btn btn-danger btn-flat" id="printButton"><i class="fa fa-file-pdf-o"></i> Export to PDF</button>
                        <a href="{{ route('transaksi.baru.management') }}" class="btn btn-success btn-flat"><i class="fa fa-plus"></i> New Management Sale</a>
                    </div>
                </div>

                <div class="box-body table-responsive">
                    <table id="yourDataTable" class="table table-stiped table-bordered table-penjualan table-hover">
                        <thead>
                            <th width="5%">#</th>
                            <th>Date</th>
                            <th>Receipt No</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Total Price</th>
                            <th>Discount</th>
                            <th>Total Pay</th>
                            <th>Payment Mode</th>
                            <th>Cashier</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </thead>
                        <tfoot>
                            <tr>
                                <th colspan="7">Total management sales</th>
                                <th id="totalBayar"></th>
                                <th></th>
                                <th></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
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
        let formattedTotalBayar;

        $(function () {
            table = $('.table-penjualan').DataTable({
                responsive: true,
                processing: true,
                serverSide: true,
                autoWidth: false,
                ajax: {
                    url: '{{ route('penjualan.management.data') }}',
                    data: function (d) {
                        d.start_date = $('#start_date').val();
                        d.end_date = $('#end_date').val();
                    },
                },
                columns: [
                    { data: 'DT_RowIndex', searchable: false, sortable: false },
                    { data: 'saledate' },
                    { data: 'receiptno' },
                    { data: 'sale_type_badge' },
                    { data: 'total_item' },
                    { data: 'total_harga' },
                    { data: 'diskon' },
                    { data: 'bayar' },
                    { data: 'payment_method' },
                    { data: 'kasir' },
                    { data: 'aksi', searchable: false, sortable: false },
                ],
                footerCallback: function (row, data, start, end, display) {
                    var api = this.api(), data;
                    // Convert the bayar column data to floats for summation
                    var intVal = function (i) {
                        return typeof i === 'string' ?
                            i.replace(/[^\d.-]/g, '') * 1 :
                            typeof i === 'number' ?
                            i : 0;
                    };
                    // Total over all pages
                    totalBayar = api
                        .column(7) // Index of the bayar column (updated index after adding sale_type_badge)
                        .data()
                        .reduce(function (a, b) {
                            // Handle non-numeric values
                            var numA = intVal(a);
                            var numB = intVal(b);
                            if (!isNaN(numA) && !isNaN(numB)) {
                                return numA + numB;
                            } else if (!isNaN(numA)) {
                                return numA;
                            } else if (!isNaN(numB)) {
                                return numB;
                            } else {
                                return 0;
                            }
                        }, 0);

                    // Update the total bayar cell in the footer
                    // Assuming totalBayar is a number
                    formattedTotalBayar = totalBayar.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
                    $('#totalBayar').html('Ksh ' + formattedTotalBayar);
                }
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

            $('#printButton').on('click', function () {
                var startDate = $('#start_date').val();
                var endDate = $('#end_date').val();
                
                var url = '{{ route('penjualan.management.export-pdf') }}';
                var params = [];
                
                if (startDate) {
                    params.push('start_date=' + encodeURIComponent(startDate));
                }
                if (endDate) {
                    params.push('end_date=' + encodeURIComponent(endDate));
                }
                
                if (params.length) {
                    url += '?' + params.join('&');
                }
                
                // Open PDF in new window
                window.open(url, '_blank');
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
                    '_token': $('[name=csrf-token]').attr('content'),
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
            // Open receipt in new window and trigger print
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



