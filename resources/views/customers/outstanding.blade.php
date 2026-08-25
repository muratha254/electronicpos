@extends('layouts.master')

@section('title')
Outstanding Balances
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('customers.index') }}">Customers</a></li>
    <li class="active">Outstanding Balances</li>
@endsection

@section('content')
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Customers with Outstanding Balances</h3>
    </div>
    <div class="box-body table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th class="text-right">Total Credit</th>
                    <th class="text-right">Total Paid</th>
                    <th class="text-right">Outstanding Balance</th>
                    <th width="180">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['customer']->nama }}</td>
                        <td>{{ $row['phone'] }}</td>
                        <td class="text-right">Ksh {{ format_uang($row['total_credit']) }}</td>
                        <td class="text-right">Ksh {{ format_uang($row['total_paid']) }}</td>
                        <td class="text-right"><strong>Ksh {{ format_uang($row['outstanding']) }}</strong></td>
                        <td>
                            <a href="{{ route('customers.show', $row['customer']->id_member) }}" class="btn btn-xs btn-info btn-flat">View Account</a>
                            <button type="button" class="btn btn-xs btn-success btn-flat js-record-payment" data-customer-id="{{ $row['customer']->id_member }}">Record Payment</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No customers currently owe money.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('customers._pay_modal')
@endsection
