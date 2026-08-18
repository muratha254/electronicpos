@extends('layouts.master')

@section('title')
    Payment Details - {{ $payment->reference_number }}
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('payment.index') }}">Payment List</a></li>
    <li class="active">Payment Details</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Payment Details - {{ $payment->reference_number }}</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('payment.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Back to List
                    </a>
                    <a href="{{ route('payment.export-pdf', $payment->id) }}" target="_blank" class="btn btn-danger btn-sm">
                        <i class="fa fa-file-pdf-o"></i> Print PDF
                    </a>
                    <a href="{{ route('payment.export-excel', $payment->id) }}" class="btn btn-success btn-sm">
                        <i class="fa fa-file-excel-o"></i> Export Excel
                    </a>
                </div>
            </div>
            <div class="box-body">
                <!-- Payment Information -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="box box-info">
                            <div class="box-header with-border">
                                <h3 class="box-title">Payment Information</h3>
                            </div>
                            <div class="box-body">
                                <table class="table table-bordered" style="margin-bottom: 0;">
                                    <tbody>
                                        <tr>
                                            <th width="40%">Reference Number</th>
                                            <td>{{ $payment->reference_number }}</td>
                                        </tr>
                                        <tr>
                                            <th>Payment Date</th>
                                            <td>{{ $payment->date ? date('Y-m-d', strtotime($payment->date)) : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Payment Amount</th>
                                            <td><strong>Ksh {{ number_format($payment->amount, 2) }}</strong></td>
                                        </tr>
                                        <tr>
                                            <th>Payment Method</th>
                                            <td>{{ $payment->payment_method ?? 'Cash' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Payment Type</th>
                                            <td>{{ $payment->type ?? 'Supplier Payment' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Created At</th>
                                            <td>{{ $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">Supplier Information</h3>
                            </div>
                            <div class="box-body">
                                <table class="table table-bordered" style="margin-bottom: 0;">
                                    <tbody>
                                        <tr>
                                            <th width="40%">Name</th>
                                            <td>{{ $payment->supplier->nama ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Phone</th>
                                            <td>{{ $payment->supplier->telepon ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Address</th>
                                            <td>{{ $payment->supplier->alamat ?? 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-success">
                            <div class="box-header with-border">
                                <h3 class="box-title">Summary</h3>
                            </div>
                            <div class="box-body">
                                <table class="table table-bordered" style="margin-bottom: 0;">
                                    <tbody>
                                        <tr>
                                            <th width="50%">Items Paid For</th>
                                            <td><strong>{{ count($items) }}</strong></td>
                                        </tr>
                                        <tr>
                                            <th>Total Amount Paid</th>
                                            <td><strong>Ksh {{ number_format($items->sum('amount_paid'), 2) }}</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Items Paid For -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-warning">
                            <div class="box-header with-border">
                                <h3 class="box-title">Items Paid For</h3>
                                <div class="box-tools pull-right">
                                    <a href="{{ route('payment.export-pdf', $payment->id) }}" target="_blank" class="btn btn-danger btn-sm">
                                        <i class="fa fa-file-pdf-o"></i> Print PDF
                                    </a>
                                    <a href="{{ route('payment.export-excel', $payment->id) }}" class="btn btn-success btn-sm">
                                        <i class="fa fa-file-excel-o"></i> Export Excel
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                @if(count($items) > 0)
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th>Product Code</th>
                                            <th>Product Name</th>
                                            <th>Quantity</th>
                                            <th>Invoice Amount</th>
                                            <th>Amount Paid</th>
                                            <th>Balance</th>
                                            <th>Invoice Number</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($items as $index => $item)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $item['product_code'] }}</td>
                                            <td>{{ $item['product_name'] }}</td>
                                            <td>{{ $item['quantity'] }}</td>
                                            <td>Ksh {{ number_format($item['invoice_amount'], 2) }}</td>
                                            <td>Ksh {{ number_format($item['amount_paid'], 2) }}</td>
                                            <td>Ksh {{ number_format($item['balance'], 2) }}</td>
                                            <td>{{ $item['invoice_number'] }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="5" style="text-align: right;">Total Paid:</th>
                                            <th colspan="3">Ksh {{ number_format($items->sum('amount_paid'), 2) }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                                @else
                                <div class="alert alert-info">
                                    <i class="fa fa-info-circle"></i> No items found for this payment.
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection





