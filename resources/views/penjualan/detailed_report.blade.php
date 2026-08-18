@extends('layouts.master')

@section('title')
    Sales Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Sales Report</li>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css') }}">
    <style>
        .report-pay-summary {
            margin-bottom: 20px;
        }
        .report-pay-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px 18px;
            margin-bottom: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        .report-pay-card .label-text {
            display: block;
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        .report-pay-card .amount {
            font-size: 24px;
            font-weight: 700;
            margin: 0;
            color: #111827;
        }
        .report-pay-card-cash {
            border-left: 4px solid #16a34a;
        }
        .report-pay-card-mpesa {
            border-left: 4px solid #2563eb;
        }
        .report-pay-card-total {
            border-left: 4px solid #111827;
        }
    </style>
@endpush

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Sales Report</h3>
            </div>
            <div class="box-body">
                <form id="reportForm" method="GET" action="{{ route('penjualan.detailed-report.export') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="period">Select Period</label>
                                <select name="period" id="period" class="form-control" required>
                                    <option value="today">Today</option>
                                    <option value="week">This Week</option>
                                    <option value="month">This Month</option>
                                    <option value="annual">This Year</option>
                                    <option value="custom">Custom Date Range</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" id="btnViewReport" class="btn btn-primary btn-block btn-flat">
                                    <i class="fa fa-eye"></i> View Report
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" id="btnExportPdf" class="btn btn-danger btn-block btn-flat">
                                    <i class="fa fa-file-pdf-o"></i> Export PDF
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-default btn-block btn-flat">
                                    <i class="fa fa-print"></i> Open / Print
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="customDateRange" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="text" name="start_date" id="start_date" class="form-control datepicker"
                                    value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="text" name="end_date" id="end_date" class="form-control datepicker"
                                    value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row" id="reportTableSection" style="display: none;">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Sales Report Details</h3>
            </div>
            <div class="box-body">
                <div class="row report-pay-summary" id="reportPaymentSummary" style="display: none;">
                    <div class="col-sm-4">
                        <div class="report-pay-card report-pay-card-total">
                            <span class="label-text"><i class="fa fa-line-chart"></i> Total sales</span>
                            <p class="amount" id="report-total-sales">KSh 0</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="report-pay-card report-pay-card-cash">
                            <span class="label-text"><i class="fa fa-money"></i> Cash sales</span>
                            <p class="amount" id="report-cash-sales">KSh 0</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="report-pay-card report-pay-card-mpesa">
                            <span class="label-text"><i class="fa fa-mobile"></i> M-Pesa sales</span>
                            <p class="amount" id="report-mpesa-sales">KSh 0</p>
                        </div>
                    </div>
                </div>
                <table class="table table-bordered table-striped" id="sales-report-table">
                    <thead>
                        <tr>
                            <th width="3%">#</th>
                            <th>Item Name</th>
                            <th class="text-right">Qty Sold</th>
                            <th class="text-right">Buying Price (BP)</th>
                            <th class="text-right">Selling Price (SP)</th>
                            <th class="text-right">Profit per Unit</th>
                            <th class="text-right">Total Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-right"><strong>Total</strong></th>
                            <th class="text-right" id="totalQtySold"></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th class="text-right" id="totalProfit"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js') }}"></script>
<script>
    $(function () {
        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true
        });

        $('#period').on('change', function() {
            if ($(this).val() === 'custom') {
                $('#customDateRange').show();
                $('#start_date').prop('required', true);
                $('#end_date').prop('required', true);
            } else {
                $('#customDateRange').hide();
                $('#start_date').prop('required', false);
                $('#end_date').prop('required', false);
            }
        });

        $('#reportForm').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var url = form.attr('action');
            var formData = form.serialize();
            window.open(url + '?' + formData, '_blank');
        });

        $('#btnExportPdf').on('click', function() {
            var period = $('#period').val();
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();
            if (period === 'custom' && (!startDate || !endDate)) {
                alert('Please select start date and end date for custom period.');
                return;
            }
            var url = '{{ route('penjualan.detailed-report.export') }}?' + $('#reportForm').serialize() + '&download=1';
            window.location.href = url;
        });

        let salesTable = null;

        $('#btnViewReport').on('click', function() {
            var period = $('#period').val();
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();

            if (period === 'custom' && (!startDate || !endDate)) {
                alert('Please select start date and end date for custom period.');
                return;
            }

            if (salesTable) {
                salesTable.destroy();
            }

            $('#reportTableSection').show();
            $('#reportPaymentSummary').show();

            salesTable = $('#sales-report-table').DataTable({
                responsive: true,
                processing: true,
                serverSide: false,
                autoWidth: false,
                ajax: {
                    url: '{{ route('penjualan.detailed-report.data') }}',
                    data: function(d) {
                        d.period = period;
                        d.start_date = startDate;
                        d.end_date = endDate;
                    },
                    dataSrc: function(json) {
                        if (json.totals) {
                            $('#totalQtySold').html('<strong>' + json.totals.qty_sold + '</strong>');
                            $('#totalProfit').html('<strong>' + json.totals.total_profit + '</strong>');
                            $('#report-total-sales').text('KSh ' + json.totals.total_sales);
                            $('#report-cash-sales').text('KSh ' + json.totals.cash_sales);
                            $('#report-mpesa-sales').text('KSh ' + json.totals.mpesa_sales);
                        }
                        return json.data;
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, sortable: false },
                    { data: 'item_name', name: 'item_name' },
                    { data: 'qty_sold', name: 'qty_sold', className: 'text-right' },
                    { data: 'buying_price', name: 'buying_price', className: 'text-right' },
                    { data: 'selling_price', name: 'selling_price', className: 'text-right' },
                    { data: 'profit_per_unit', name: 'profit_per_unit', className: 'text-right' },
                    { data: 'total_profit', name: 'total_profit', className: 'text-right' },
                ],
                order: [[1, 'asc']],
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]]
            });
        });
    });
</script>
@endpush
