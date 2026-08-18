@extends('layouts.master')

@section('title')
    Return Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Return Report</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Marketplace Return Report</h3>
            </div>
            <div class="box-body">
                @if($migrationMissing)
                    <div class="alert alert-warning">
                        Returns table not found. Run <strong>php artisan migrate</strong> to enable this report.
                    </div>
                @endif

                <form method="GET" action="{{ route('reports.returns') }}" class="form-inline" style="margin-bottom: 15px;">
                    <div class="form-group" style="margin-right:10px;">
                        <label for="start_date">Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}">
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="end_date">End Date</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}">
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="platform">Platform</label>
                        <select name="platform" id="platform" class="form-control">
                            <option value="">All</option>
                            <option value="Jumia" {{ $platform === 'Jumia' ? 'selected' : '' }}>Jumia</option>
                            <option value="Kilimall" {{ $platform === 'Kilimall' ? 'selected' : '' }}>Kilimall</option>
                            <option value="Direct Sale" {{ $platform === 'Direct Sale' ? 'selected' : '' }}>Direct Sale</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="return_condition">Condition</label>
                        <select name="return_condition" id="return_condition" class="form-control">
                            <option value="">All</option>
                            <option value="customer_return" {{ $returnCondition === 'customer_return' ? 'selected' : '' }}>Customer Return</option>
                            <option value="damaged_delivery" {{ $returnCondition === 'damaged_delivery' ? 'selected' : '' }}>Damaged During Delivery</option>
                            <option value="wrong_item" {{ $returnCondition === 'wrong_item' ? 'selected' : '' }}>Wrong Item Sent</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-flat">Filter</button>
                </form>

                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-3">
                        <div class="small-box bg-aqua">
                            <div class="inner">
                                <h3>{{ $summary['total_returns'] }}</h3>
                                <p>Total Return Entries</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="small-box bg-yellow">
                            <div class="inner">
                                <h3>{{ number_format($summary['total_quantity'], 3) }}</h3>
                                <p>Total Returned Quantity</p>
                            </div>
                        </div>
                    </div>
                    @foreach($summary['platform_breakdown'] as $p => $vals)
                        <div class="col-md-3">
                            <div class="small-box bg-green">
                                <div class="inner">
                                    <h3>{{ number_format($vals['qty'], 3) }}</h3>
                                    <p>{{ $p }} ({{ $vals['count'] }} entries)</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Receipt No</th>
                                <th>Product</th>
                                <th>Platform</th>
                                <th>Sale Type</th>
                                <th>Condition</th>
                                <th>Returned Qty</th>
                                <th>Reason</th>
                                <th>Processed By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') }}</td>
                                    <td>{{ $row->receiptno ?? '-' }}</td>
                                    <td>{{ $row->nama_produk ?? '-' }}</td>
                                    <td>{{ $row->platform ?? 'Direct Sale' }}</td>
                                    <td>{{ $row->sale_type ?? 'pack' }}</td>
                                    <td>{{ str_replace('_', ' ', $row->return_condition) }}</td>
                                    <td>{{ number_format($row->returned_quantity, 3) }}</td>
                                    <td>{{ $row->reason ?: '-' }}</td>
                                    <td>{{ $row->processed_by_name ?: 'System' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">No return records found for the selected filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
