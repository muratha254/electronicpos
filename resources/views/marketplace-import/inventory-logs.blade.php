@extends('layouts.master')

@section('title')
    Marketplace inventory log
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('marketplace-import.index') }}">Marketplace import</a></li>
    <li class="active">Inventory log</li>
@endsection

@section('content')
@if(!empty($migrationMissing))
    <div class="alert alert-warning">Run <code>php artisan migrate</code> to view inventory logs.</div>
@else
    <div class="box">
        <div class="box-header with-border">
            <h3 class="box-title">Stock movements (marketplace imports)</h3>
        </div>
        <div class="box-body">
            <form method="get" class="form-inline" style="margin-bottom:16px;">
                <div class="form-group" style="margin-right:12px;">
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Product or order ref">
                </div>
                <div class="form-group" style="margin-right:12px;">
                    <select name="source" class="form-control">
                        <option value="">All sources</option>
                        <option value="jumia" {{ $filters['source'] === 'jumia' ? 'selected' : '' }}>Jumia</option>
                        <option value="kilimall" {{ $filters['source'] === 'kilimall' ? 'selected' : '' }}>Kilimall</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-flat">Filter</button>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Stock change</th>
                            <th>Reason</th>
                            <th>Source</th>
                            <th>Related order</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->product->nama_produk ?? '—' }}</td>
                                <td>{{ $log->stock_change > 0 ? '+' : '' }}{{ number_format($log->stock_change, 4) }}</td>
                                <td>{{ $log->reason }}</td>
                                <td>{{ ucfirst($log->source) }}</td>
                                <td>
                                    @if($log->marketplaceOrder)
                                        {{ $log->marketplaceOrder->order_id }} ({{ ucfirst($log->marketplaceOrder->marketplace_name) }})
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><small>{{ $log->note }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No stock movements from marketplace imports yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        </div>
    </div>
@endif
@endsection
