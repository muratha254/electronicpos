@extends('layouts.master')

@php
    $p = $historyData['product'] ?? [];
    $rows = $historyData['history'] ?? collect();
@endphp

@section('title')
    History — {{ $p['name'] ?? 'Product' }}
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('produk.index') }}">Products</a></li>
    <li class="active">History</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-history"></i> {{ $p['name'] ?? 'Product' }}</h3>
                <div class="box-tools">
                    <a href="{{ route('produk.index') }}" class="btn btn-default btn-flat"><i class="fa fa-arrow-left"></i> Back to products</a>
                </div>
            </div>
            <div class="box-body">
                <h4 style="margin-top: 0;">Movement log</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Type</th>
                                <th>Change</th>
                                <th>Previous stock</th>
                                <th>Current stock</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $entry)
                                @php
                                    $isSale = ($entry['type'] ?? '') === 'sale';
                                    $chg = (float) ($entry['change_amount'] ?? 0);
                                @endphp
                                <tr>
                                    <td>{{ $entry['created_at'] ?? '—' }}</td>
                                    <td>
                                        @if($isSale)
                                            <span class="label label-success">{{ $entry['change_type'] ?? 'Sale' }}</span>
                                        @else
                                            <span class="label label-info">{{ $entry['change_type'] ?? 'Stock' }}</span>
                                        @endif
                                    </td>
                                    <td class="{{ $chg >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $chg >= 0 ? '+' : '' }}{{ number_format($chg, 4) }}
                                    </td>
                                    <td>{{ number_format((float) ($entry['previous_stock'] ?? 0), 4) }}</td>
                                    <td>{{ number_format((float) ($entry['current_stock'] ?? 0), 4) }}</td>
                                    <td>{{ $entry['notes'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No history.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
