@extends('layouts.master')

@section('title')
    Marketplace import sales
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('marketplace-import.index') }}">Marketplace import</a></li>
    <li class="active">Sales report</li>
@endsection

@section('content')
@if(!empty($migrationMissing))
    <div class="alert alert-warning">Run <code>php artisan migrate</code> to view this report.</div>
@else
    <div class="box">
        <div class="box-header with-border">
            <h3 class="box-title">Marketplace import sales</h3>
        </div>
        <div class="box-body">
            <form method="get" class="form-inline" style="margin-bottom:16px; flex-wrap:wrap;">
                <div class="form-group" style="margin-right:12px; margin-bottom:8px;">
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search order, product, SKU">
                </div>
                <div class="form-group" style="margin-right:12px; margin-bottom:8px;">
                    <select name="marketplace" class="form-control">
                        <option value="">All marketplaces</option>
                        <option value="jumia" {{ ($filters['marketplace'] ?? '') === 'jumia' ? 'selected' : '' }}>Jumia</option>
                        <option value="kilimall" {{ ($filters['marketplace'] ?? '') === 'kilimall' ? 'selected' : '' }}>Kilimall</option>
                    </select>
                </div>
                <div class="form-group" style="margin-right:12px; margin-bottom:8px;">
                    <label class="sr-only" for="date_from">From</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control" title="Period from (order date from file, or import date if missing)">
                </div>
                <div class="form-group" style="margin-right:12px; margin-bottom:8px;">
                    <label class="sr-only" for="date_to">To</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control" title="Period to">
                </div>
                <button type="submit" class="btn btn-primary btn-flat" style="margin-bottom:8px;">Apply</button>
                <a href="{{ route('marketplace-import.sales-report-pdf', request()->only(['q', 'marketplace', 'date_from', 'date_to'])) }}" class="btn btn-default btn-flat" style="margin-bottom:8px;" target="_blank">
                    <i class="fa fa-file-pdf-o"></i> Export PDF (same filters)
                </a>
            </form>
            <p class="text-muted" style="font-size:12px; margin-top:-8px; margin-bottom:16px;">
                <strong>Period filter</strong> uses the <strong>order / transaction date from the marketplace file</strong> when available; older rows without that value fall back to the calendar day of <strong>import</strong>. Totals and PDF use the same rule.
            </p>

            @if(!empty($totals))
                <div class="row" style="margin-bottom:16px;">
                    <div class="col-sm-4 col-xs-12" style="margin-bottom:8px;">
                        <div class="small-box bg-green" style="margin-bottom:0;">
                            <div class="inner">
                                <h4 style="margin:0 0 4px 0;">KSh {{ number_format($totals['net_income'], 2) }}</h4>
                                <p>Total net income <small>(filtered)</small></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4 col-xs-12" style="margin-bottom:8px;">
                        <div class="small-box bg-aqua" style="margin-bottom:0;">
                            <div class="inner">
                                <h4 style="margin:0 0 4px 0;">KSh {{ number_format($totals['total_sales'], 2) }}</h4>
                                <p>Total sales <small>(line totals)</small></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4 col-xs-12" style="margin-bottom:8px;">
                        <div class="small-box bg-yellow" style="margin-bottom:0;">
                            <div class="inner">
                                <h4 style="margin:0 0 4px 0;">KSh {{ number_format($totals['commission'], 2) }}</h4>
                                <p>Total commission &middot; {{ number_format($totals['row_count']) }} rows</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Marketplace</th>
                            <th>Order ID</th>
                            <th>Order date</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Commission</th>
                            <th>Total sales</th>
                            <th>Net income</th>
                            <th>Status</th>
                            <th>Import date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $o)
                            <tr>
                                <td>{{ ucfirst($o->marketplace_name) }}</td>
                                <td>{{ $o->order_id }}</td>
                                <td>{{ $o->order_date ? $o->order_date->format('Y-m-d') : '—' }}</td>
                                <td>
                                    @if($o->product)
                                        {{ $o->product->nama_produk }}
                                    @else
                                        <span class="text-muted">{{ $o->product_name }}</span>
                                    @endif
                                </td>
                                <td>{{ number_format($o->quantity, 2) }}</td>
                                <td>{{ number_format($o->price, 2) }}</td>
                                <td>{{ number_format($o->commission, 2) }}</td>
                                <td>{{ number_format($o->total_sales, 2) }}</td>
                                <td>{{ number_format($o->net_income, 2) }}</td>
                                <td>{{ $o->status }}</td>
                                <td>{{ $o->imported_at ? $o->imported_at->format('Y-m-d H:i') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">No imported orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </div>
@endif
@endsection
