@extends('layouts.master')

@section('title')
    Expense Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Expense Report</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Expense Report</h3>
                <div class="pull-right">
                    <a href="{{ route('pengeluaran.index') }}" class="btn btn-success btn-flat">
                        <i class="fa fa-plus-circle"></i> Record Expense
                    </a>
                    <button type="button" onclick="exportPdf()" class="btn btn-danger btn-flat">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('reports.expenses') }}" id="filterForm">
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

                <div class="row">
                    <div class="col-lg-12">
                        <div class="alert alert-info">
                            <h4><i class="icon fa fa-info"></i> Report Period</h4>
                            <p><strong>From:</strong> {{ $start->format('F d, Y') }} <strong>To:</strong> {{ $end->format('F d, Y') }}</p>
                            <p><strong>Total expenses:</strong> Ksh {{ format_uang($totalAmount) }} ({{ $totalCount }} {{ $totalCount === 1 ? 'entry' : 'entries' }})</p>
                        </div>
                    </div>
                </div>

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
                            @forelse($reportRows as $index => $row)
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
                            <tr class="bg-primary">
                                <th colspan="3" class="text-right">Total</th>
                                <th class="text-right">{{ format_uang($totalAmount) }}</th>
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

    function exportPdf() {
        var filterType = $('#filter_type').val();
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var url = '{{ route('reports.expenses.export-pdf') }}?filter_type=' + encodeURIComponent(filterType);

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
