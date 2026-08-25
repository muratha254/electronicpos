@extends('layouts.master')

@section('title')
Credit & Outstanding Report
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Credit & Outstanding</li>
@endsection

@section('content')
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Customer Credit Summary</h3>
    </div>
    <div class="box-body">
        <form method="GET" class="form-inline" style="margin-bottom: 20px;">
            <div class="form-group">
                <label for="start_date">From</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}">
            </div>
            <div class="form-group" style="margin-left: 8px;">
                <label for="end_date">To</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}">
            </div>
            <button type="submit" class="btn btn-primary btn-flat" style="margin-left: 8px;">Filter</button>
        </form>

        <div class="row">
            <div class="col-sm-3">
                <div class="small-box bg-yellow">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($summary['total_credit_sales']) }}</h4>
                        <p>Total Credit Sales</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="small-box bg-red">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($summary['total_outstanding']) }}</h4>
                        <p>Outstanding (period sales)</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="small-box bg-green">
                    <div class="inner">
                        <h4>Ksh {{ format_uang($summary['total_payments_received']) }}</h4>
                        <p>Payments Received</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h4>{{ $summary['customers_with_outstanding'] }}</h4>
                        <p>Customers With Outstanding</p>
                    </div>
                </div>
            </div>
        </div>
        <p class="text-muted">Current outstanding across all customers: <strong>Ksh {{ format_uang($summary['global_outstanding']) }}</strong></p>
        <a href="{{ route('customers.outstanding') }}" class="btn btn-default btn-flat">View Outstanding Balances</a>
    </div>
</div>
@endsection
