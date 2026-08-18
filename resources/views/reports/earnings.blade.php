@extends('layouts.master')

@section('title')
    Net Earnings Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Net Earnings Report</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Net Earnings Report</h3>
                <div class="pull-right">
                    <button type="button" onclick="exportPdf()" class="btn btn-danger btn-flat">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('reports.earnings') }}" id="filterForm">
                    <div class="row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="filter_type">Report Type</label>
                                <select name="filter_type" id="filter_type" class="form-control" onchange="toggleCustomDates()">
                                    <option value="daily" {{ $filterType == 'daily' ? 'selected' : '' }}>Daily</option>
                                    <option value="weekly" {{ $filterType == 'weekly' ? 'selected' : '' }}>Weekly</option>
                                    <option value="monthly" {{ $filterType == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="annual" {{ $filterType == 'annual' ? 'selected' : '' }}>Annual</option>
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

                <div class="alert alert-info">
                    <h4><i class="icon fa fa-info"></i> Report Period</h4>
                    <p><strong>From:</strong> {{ $start->format('F d, Y') }} <strong>To:</strong> {{ $end->format('F d, Y') }}</p>
                </div>

                <div class="row">
                    <div class="col-lg-4 col-xs-12">
                        <div class="small-box bg-green">
                            <div class="inner">
                                <h3>{{ format_uang($salesProfit) }}</h3>
                                <p>Sales Profit</p>
                            </div>
                            <div class="icon"><i class="fa fa-line-chart"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-xs-12">
                        <div class="small-box bg-red">
                            <div class="inner">
                                <h3>{{ format_uang($totalExpenses) }}</h3>
                                <p>Total Expenses</p>
                            </div>
                            <div class="icon"><i class="fa fa-money"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-xs-12">
                        <div class="small-box {{ $netEarnings >= 0 ? 'bg-aqua' : 'bg-yellow' }}">
                            <div class="inner">
                                <h3>{{ format_uang($netEarnings) }}</h3>
                                <p>Net Earnings</p>
                            </div>
                            <div class="icon"><i class="fa fa-calculator"></i></div>
                        </div>
                    </div>
                </div>

                <div class="well well-sm text-center" style="font-size: 16px; margin-bottom: 25px;">
                    <strong>Net Earnings</strong> = Sales Profit ({{ format_uang($salesProfit) }}) − Expenses ({{ format_uang($totalExpenses) }})
                    = <strong>{{ format_uang($netEarnings) }}</strong>
                </div>

                <h4>Sales Profit Breakdown</h4>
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
                            @forelse($salesRows as $row)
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
                                <td colspan="6" class="text-center">No sales for the selected period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-light-blue">
                                <th>Total Sales Profit</th>
                                <th class="text-right">{{ format_uang($totalQtySold) }}</th>
                                <th colspan="3"></th>
                                <th class="text-right">{{ format_uang($salesProfit) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <h4>Expenses</h4>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="15%">Date</th>
                                <th>Description</th>
                                <th class="text-right" width="15%">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenseRows as $index => $row)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $row['date_formatted'] }}</td>
                                <td>{{ $row['description'] }}</td>
                                <td class="text-right">{{ format_uang($row['amount']) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center">No expenses recorded for the selected period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-red color-palette">
                                <th colspan="3" class="text-right">Total Expenses ({{ $expenseCount }} {{ $expenseCount === 1 ? 'entry' : 'entries' }})</th>
                                <th class="text-right">{{ format_uang($totalExpenses) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="well text-center" style="background: {{ $netEarnings >= 0 ? '#d4edda' : '#f8d7da' }}; border-color: {{ $netEarnings >= 0 ? '#c3e6cb' : '#f5c6cb' }};">
                    <h3 style="margin: 0;">
                        Total Net Earnings: <strong>{{ format_uang($netEarnings) }}</strong>
                    </h3>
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

    function exportPdf() {
        var filterType = $('#filter_type').val();
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var url = '{{ route('reports.earnings.export-pdf') }}?filter_type=' + encodeURIComponent(filterType);

        if (filterType === 'custom') {
            if (!startDate || !endDate) {
                alert('Please select both start and end dates before exporting.');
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
