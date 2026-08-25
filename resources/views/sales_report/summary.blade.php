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
@endpush

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Sales Report</h3>
                <div class="pull-right">
                    <button onclick="exportPdf()" class="btn btn-danger btn-flat">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </button>
                    <button onclick="exportExcel()" class="btn btn-success btn-flat">
                        <i class="fa fa-file-excel-o"></i> Export Excel
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('sales-report.summary') }}" id="filterForm">
                    <div class="row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="filter_type">Filter Type</label>
                                <select name="filter_type" id="filter_type" class="form-control" onchange="toggleCustomDates()">
                                    <option value="daily" {{ $filterType == 'daily' ? 'selected' : '' }}>Daily</option>
                                    <option value="monthly" {{ $filterType == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="yearly" {{ $filterType == 'yearly' ? 'selected' : '' }}>Yearly</option>
                                    <option value="custom" {{ $filterType == 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-3" id="start_date_group" style="display: {{ $filterType == 'custom' ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate ?? date('Y-m-01') }}">
                            </div>
                        </div>
                        <div class="col-lg-3" id="end_date_group" style="display: {{ $filterType == 'custom' ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate ?? date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>&nbsp;</label><br>
                                <button type="submit" class="btn btn-primary btn-flat">
                                    <i class="fa fa-filter"></i> Apply Filter
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="alert alert-info">
                            <h4><i class="icon fa fa-info"></i> Report Period</h4>
                            <p><strong>From:</strong> {{ $start->format('F d, Y') }} <strong>To:</strong> {{ $end->format('F d, Y') }}</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-3">
                        <div class="small-box bg-yellow">
                            <div class="inner">
                                <h4>Ksh {{ format_uang($credit['total_credit_sales'] ?? 0) }}</h4>
                                <p>Total Credit Sales</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="small-box bg-red">
                            <div class="inner">
                                <h4>Ksh {{ format_uang($credit['total_outstanding'] ?? 0) }}</h4>
                                <p>Total Outstanding</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="small-box bg-green">
                            <div class="inner">
                                <h4>Ksh {{ format_uang($credit['total_payments_received'] ?? 0) }}</h4>
                                <p>Payments Received</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="small-box bg-aqua">
                            <div class="inner">
                                <h4>{{ $credit['customers_with_outstanding'] ?? 0 }}</h4>
                                <p>Customers With Outstanding</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <table class="table table-stiped table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th class="text-right">Qty Sold</th>
                                    <th class="text-right">Buying Price (BP)</th>
                                    <th class="text-right">Selling Price (SP)</th>
                                    <th class="text-right">Profit per Unit</th>
                                    <th class="text-right">Total Profit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reportRows as $row)
                                <tr>
                                    <td>{{ $row['item_name'] }}</td>
                                    <td class="text-right">{{ format_uang($row['qty_sold']) }}</td>
                                    <td class="text-right">{{ format_uang($row['buying_price']) }}</td>
                                    <td class="text-right">{{ format_uang($row['selling_price']) }}</td>
                                    <td class="text-right">{{ format_uang($row['profit_per_unit']) }}</td>
                                    <td class="text-right">{{ format_uang($row['total_profit']) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">No sales data available for the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-primary">
                                    <th>Total</th>
                                    <th class="text-right">{{ format_uang($totalQtySold) }}</th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th class="text-right">{{ format_uang($totalProfit) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js') }}"></script>
<script>
    function toggleCustomDates() {
        var filterType = $('#filter_type').val();
        if (filterType === 'custom') {
            $('#start_date_group').show();
            $('#end_date_group').show();
        } else {
            $('#start_date_group').hide();
            $('#end_date_group').hide();
        }
    }

    function exportPdf() {
        var filterType = $('#filter_type').val();
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var url = '{{ route("sales-report.export-summary-pdf") }}?filter_type=' + filterType;
        if (filterType === 'custom') {
            url += '&start_date=' + startDate + '&end_date=' + endDate;
        }
        window.open(url, '_blank');
    }

    function exportExcel() {
        var filterType = $('#filter_type').val();
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var url = '{{ route("sales-report.export-summary-excel") }}?filter_type=' + filterType;
        if (filterType === 'custom') {
            url += '&start_date=' + startDate + '&end_date=' + endDate;
        }
        window.location.href = url;
    }

    $(function() {
        toggleCustomDates();
    });
</script>
@endpush
