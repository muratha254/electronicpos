@extends('layouts.master')

@section('title')
    Sales Reports
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Sales Reports</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Sales Reports</h3>
                <div class="pull-right">
                    <button type="button" onclick="printReport()" class="btn btn-success btn-flat">
                        <i class="fa fa-print"></i> Print Report
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('report.index') }}" id="filterForm">
                    <div class="row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="filter_type">Report Type</label>
                                <select name="filter_type" id="filter_type" class="form-control" onchange="toggleCustomDates()">
                                    <option value="daily" {{ $filterType == 'daily' ? 'selected' : '' }}>Daily Report</option>
                                    <option value="weekly" {{ $filterType == 'weekly' ? 'selected' : '' }}>Weekly Report</option>
                                    <option value="monthly" {{ $filterType == 'monthly' ? 'selected' : '' }}>Monthly Report</option>
                                    <option value="annual" {{ $filterType == 'annual' ? 'selected' : '' }}>Annual Report</option>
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

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover">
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
@endsection

@push('scripts')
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

    function printReport() {
        var filterType = $('#filter_type').val();
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var url = '{{ route('report.print') }}?type=' + encodeURIComponent(filterType);

        if (filterType === 'custom') {
            if (!startDate || !endDate) {
                alert('Please select both start and end dates before printing.');
                return;
            }
            url += '&start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate);
        }

        window.open(url, '_blank');
    }

    $(function() {
        toggleCustomDates();
    });
</script>
@endpush
