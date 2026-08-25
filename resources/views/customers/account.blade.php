@extends('layouts.master')

@section('title')
Customer Account
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('customers.index') }}">Customers</a></li>
    <li class="active">{{ $customer->nama }}</li>
@endsection

@section('content')
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row">
    <div class="col-md-4">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $customer->nama }}</h3>
                @if($customer->isWalkIn())
                    <span class="label label-info">Walk-in</span>
                @endif
            </div>
            <div class="box-body">
                <p><strong>Phone:</strong> {{ $customer->telepon ?: '—' }}</p>
                <p><strong>Email:</strong> {{ $customer->email ?: '—' }}</p>
                <p><strong>Address:</strong> {{ $customer->alamat ?: '—' }}</p>
                @if($customer->notes)
                    <p><strong>Notes:</strong> {{ $customer->notes }}</p>
                @endif
                <p><strong>Status:</strong> {{ $customer->isActive() ? 'Active' : 'Inactive' }}</p>
                @if(!$customer->isWalkIn())
                    <p><strong>Credit Limit:</strong> {{ (float)($customer->credit_limit ?? 0) > 0 ? 'Ksh '.format_uang($customer->credit_limit) : 'None' }}</p>
                @endif
            </div>
            <div class="box-footer">
                @if($totals['outstanding'] > 0.009)
                    <button type="button" class="btn btn-success btn-flat js-record-payment" data-customer-id="{{ $customer->id_member }}">
                        <i class="fa fa-money"></i> Record Payment
                    </button>
                @endif
                <a href="{{ route('customers.index') }}" class="btn btn-default btn-flat">Back</a>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="row">
            <div class="col-sm-4">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($totals['total_purchases']) }}</h4>
                        <p>Total Purchases</p>
                    </div>
                    <div class="icon"><i class="fa fa-shopping-cart"></i></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="small-box bg-green">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($totals['total_paid']) }}</h4>
                        <p>Total Paid</p>
                    </div>
                    <div class="icon"><i class="fa fa-check"></i></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="small-box bg-red">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($totals['outstanding']) }}</h4>
                        <p>Outstanding Balance</p>
                    </div>
                    <div class="icon"><i class="fa fa-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Transaction History</h3>
    </div>
    <div class="box-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Invoice/Sale No.</th>
                    <th>Items Sold</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['date'] ? \Carbon\Carbon::parse($row['date'])->format('d/m/Y') : '—' }}</td>
                        <td>{{ $row['reference'] }}</td>
                        <td>
                            @if(!empty($row['items']))
                                @foreach($row['items'] as $item)
                                    {{ $item['qty'] }}{{ !empty($item['unit']) ? ' '.$item['unit'] : '' }} × {{ $item['name'] }}@if(!$loop->last)<br>@endif
                                @endforeach
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-right">{{ $row['total'] === null ? '—' : 'Ksh '.format_uang($row['total']) }}</td>
                        <td class="text-right">{{ $row['paid'] !== null ? 'Ksh '.format_uang($row['paid']) : '—' }}</td>
                        <td class="text-right">Ksh {{ format_uang($row['balance']) }}</td>
                        <td>
                            <span class="label label-{{ $row['status'] === 'Paid' ? 'success' : ($row['status'] === 'Payment' ? 'info' : ($row['status'] === 'Partially Paid' ? 'warning' : 'danger')) }}">
                                {{ $row['status'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No transactions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('customers._pay_modal')
@endsection
