@extends('layouts.master')

@section('title')
Payment History
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('customers.index') }}">Customers</a></li>
    <li class="active">Payment History</li>
@endsection

@section('content')
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Customer Payment History</h3>
    </div>
    <div class="box-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Sale / Receipt</th>
                    <th class="text-right">Amount</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th>Received by</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td>{{ optional($payment->payment_date)->format('d/m/Y H:i') }}</td>
                        <td>{{ optional($payment->customer)->nama ?? '—' }}</td>
                        <td>{{ optional($payment->sale)->receiptno ?? '—' }}</td>
                        <td class="text-right">Ksh {{ format_uang($payment->amount) }}</td>
                        <td>{{ $payment->payment_method }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td>{{ optional($payment->receiver)->name ?? '—' }}</td>
                        <td>{{ $payment->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">No customer payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if(method_exists($payments, 'links'))
            {{ $payments->links() }}
        @endif
    </div>
</div>
@endsection
