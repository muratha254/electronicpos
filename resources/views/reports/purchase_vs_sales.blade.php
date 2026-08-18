@extends('layouts.master')

@section('title')
    Purchase vs Sales Comparison Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Purchase vs Sales Comparison</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Purchase vs Sales Comparison Report</h3>
                <div class="box-tools">
                    <button type="button" class="btn btn-success" onclick="exportPdf()">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="box-body">
                @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif
                
                <form action="{{ route('reports.purchase-vs-sales') }}" method="GET" id="filter-form" class="mb-3">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="period">Period</label>
                                <select name="period" id="period" class="form-control" onchange="toggleCustomDates()">
                                    <option value="today" {{ request('period', 'month') == 'today' ? 'selected' : '' }}>Today</option>
                                    <option value="week" {{ request('period') == 'week' ? 'selected' : '' }}>This Week</option>
                                    <option value="month" {{ request('period') == 'month' ? 'selected' : '' }}>This Month</option>
                                    <option value="annual" {{ request('period') == 'annual' ? 'selected' : '' }}>This Year</option>
                                    <option value="custom" {{ request('period') == 'custom' ? 'selected' : '' }}>Custom Range</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3" id="start-date-group" style="{{ request('period') == 'custom' ? '' : 'display:none;' }}">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" name="start_date" id="start_date" class="form-control"
                                    value="{{ request('start_date', date('Y-m-01')) }}">
                            </div>
                        </div>
                        <div class="col-md-3" id="end-date-group" style="{{ request('period') == 'custom' ? '' : 'display:none;' }}">
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" name="end_date" id="end_date" class="form-control"
                                    value="{{ request('end_date', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-search"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="small-box bg-green">
                            <div class="inner">
                                <h3>Ksh {{ number_format($totalSales, 2) }}</h3>
                                <p>Total Sales ({{ $salesCount }})</p>
                            </div>
                            <div class="icon">
                                <i class="fa fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="small-box bg-red">
                            <div class="inner">
                                <h3>Ksh {{ number_format($totalPurchases, 2) }}</h3>
                                <p>Total Purchases ({{ $purchasesCount }})</p>
                            </div>
                            <div class="icon">
                                <i class="fa fa-truck"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="small-box {{ $profit >= 0 ? 'bg-aqua' : 'bg-yellow' }}">
                            <div class="inner">
                                <h3>Ksh {{ number_format($profit, 2) }}</h3>
                                <p>Net Profit</p>
                            </div>
                            <div class="icon">
                                <i class="fa fa-line-chart"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="small-box bg-blue">
                            <div class="inner">
                                <h3>{{ number_format($profitMargin, 2) }}%</h3>
                                <p>Profit Margin</p>
                            </div>
                            <div class="icon">
                                <i class="fa fa-percent"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Period Label -->
                <div class="alert alert-info">
                    <strong>Period:</strong> {{ $periodLabel }}
                </div>

                <!-- Daily Comparison Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="text-right">Sales</th>
                                <th class="text-right">Purchases</th>
                                <th class="text-right">Profit/Loss</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyData as $day)
                            <tr>
                                <td>{{ $day['date_formatted'] }}</td>
                                <td class="text-right text-success">Ksh {{ number_format($day['sales'], 2) }}</td>
                                <td class="text-right text-danger">Ksh {{ number_format($day['purchases'], 2) }}</td>
                                <td class="text-right {{ $day['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    Ksh {{ number_format($day['profit'], 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="font-weight: bold;">
                                <td>Total</td>
                                <td class="text-right text-success">Ksh {{ number_format($totalSales, 2) }}</td>
                                <td class="text-right text-danger">Ksh {{ number_format($totalPurchases, 2) }}</td>
                                <td class="text-right {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">
                                    Ksh {{ number_format($profit, 2) }}
                                </td>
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
        const period = document.getElementById('period').value;
        const startDateGroup = document.getElementById('start-date-group');
        const endDateGroup = document.getElementById('end-date-group');
        
        if (period === 'custom') {
            startDateGroup.style.display = '';
            endDateGroup.style.display = '';
        } else {
            startDateGroup.style.display = 'none';
            endDateGroup.style.display = 'none';
        }
    }

    function exportPdf() {
        const form = document.getElementById('filter-form');
        const formData = new FormData(form);
        const params = new URLSearchParams(formData).toString();
        window.open('{{ route("reports.purchase-vs-sales.export-pdf") }}?' + params, '_blank');
    }
</script>
@endpush
















