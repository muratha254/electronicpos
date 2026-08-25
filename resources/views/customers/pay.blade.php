@extends('layouts.master')

@section('title')
Record Customer Payment
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('customers.index') }}">Customers</a></li>
    <li><a href="{{ route('customers.show', $customer->id_member) }}">{{ $customer->nama }}</a></li>
    <li class="active">Record Payment</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title">Record Payment</h3>
            </div>
            <form method="post" action="{{ route('customers.pay.store', $customer->id_member) }}" id="customer-pay-form">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid()->toString() }}">
                <div class="box-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    <div class="form-group">
                        <label>Customer</label>
                        <input type="text" class="form-control" value="{{ $customer->nama }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Outstanding Balance</label>
                        <input type="text" class="form-control" value="Ksh {{ format_uang($totals['outstanding']) }}" readonly>
                    </div>
                    <div class="form-group">
                        <label for="id_penjualan">Apply to sale (optional)</label>
                        <select name="id_penjualan" id="id_penjualan" class="form-control">
                            <option value="">Oldest outstanding first</option>
                            @foreach($openSales as $sale)
                                <option value="{{ $sale->id_penjualan }}" {{ (string)$saleId === (string)$sale->id_penjualan ? 'selected' : '' }}>
                                    {{ $sale->receiptno }} — outstanding Ksh {{ format_uang($sale->outstandingAmount()) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount">Amount to Pay</label>
                        <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0.01" max="{{ $totals['outstanding'] }}" required>
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="Cash">Cash</option>
                            <option value="Mpesa">M-Pesa</option>
                            <option value="Card">Card</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reference">Reference (optional)</label>
                        <input type="text" name="reference" id="reference" class="form-control" maxlength="120" placeholder="M-Pesa code or bank slip">
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes (optional)</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-flat" id="btn-record-payment">
                        <i class="fa fa-save"></i> Record Payment
                    </button>
                    <a href="{{ route('customers.show', $customer->id_member) }}" class="btn btn-default btn-flat">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#customer-pay-form').on('submit', function () {
        var btn = $('#btn-record-payment');
        if (btn.data('submitting')) {
            return false;
        }
        btn.data('submitting', true).prop('disabled', true).text('Recording...');
    });
</script>
@endpush
