@extends('layouts.master')

@section('title')
    Payment
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Payment Transaction</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <table>
                    <tr>
                        <td>Supplier</td>
                        <td> : {{ $supplier->nama ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>Telephone</td>
                        <td> : {{ $supplier->telepon ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>Address</td>
                        <td> : {{ $supplier->alamat ?? '' }}</td>
                    </tr>
                </table>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-lg-12">
                        <!-- Hidden supplier information -->
                        <input type="hidden" id="supplier_id" name="supplier_id" value="{{ $supplier->id_supplier }}">
                        <input type="hidden" id="supplier_name" value="{{ $supplier->nama }}">
                        
                        <div class="form-group">
                            <label for="totalrp" class="col-lg-2 control-label">Total Outstanding</label>
                            <div class="col-lg-4">
                                <input type="text" id="totalrp" class="form-control" 
                                    data-value="{{ isset($totalOutstandingWithOpening) ? $totalOutstandingWithOpening : '0.00' }}"
                                    value="KSH {{ isset($totalOutstandingWithOpening) ? number_format($totalOutstandingWithOpening, 2) : '0.00' }}" 
                                    readonly>
                            </div>
                        </div>
                        @if(isset($openingBalanceOutstanding) && $openingBalanceOutstanding > 0)
                        <div class="form-group">
                            <label class="col-lg-2 control-label">Opening Balance</label>
                            <div class="col-lg-4">
                                <input type="text" class="form-control" 
                                    value="KSH {{ number_format($openingBalanceOutstanding, 2) }}" 
                                    readonly style="background-color: #f0f0f0;">
                                <small class="text-muted">Outstanding opening balance: KSH {{ number_format($openingBalanceOutstanding, 2) }}</small>
                            </div>
                        </div>
                        @endif
                        <div class="form-group">
                            <label for="paymentDate" class="col-lg-2 control-label">Payment Date</label>
                            <div class="col-lg-4">
                                <input type="date" id="paymentDate" name="paymentDate" class="form-control" value="{{ date('Y-m-d') }}" required max="{{ date('Y-m-d', strtotime('+1 day')) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="paymentMode" class="col-lg-2 control-label">Payment Mode</label>
                            <div class="col-lg-4">
                                <select id="paymentMode" name="paymentMode" class="form-control" required>
                                    <option value="">Select Payment Mode</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Mpesa">Mpesa</option>
                                    <option value="Cheque">Cheque</option>
                                </select>
                            </div>
                        </div>
                            <label for="bulkPayment" class="col-lg-2 control-label">Payment Amount</label>
                            <div class="col-lg-4">
                                <input type="number" id="bulkPayment" class="form-control" min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-lg-12">
                        <table class="table table-striped table-bordered" id="payment-table">
                            <thead>
                                <tr>
                                    <th>Purchase #</th>
                                    <th>Product</th>
                                    <th>Shop</th>
                                    <th>Quantity</th>
                                    <th>Purchase Price</th>
                                    <th>Total Amount</th>
                                    <th>Amount Paid</th>
                                    <th>Outstanding Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(isset($openingBalanceOutstanding) && $openingBalanceOutstanding > 0)
                                <tr data-is-opening-balance="true" style="background-color: #f9f9f9;">
                                    <td><strong>Opening Balance</strong></td>
                                    <td><em>Initial Balance</em></td>
                                    <td><em>-</em></td>
                                    <td><em>-</em></td>
                                    <td><em>-</em></td>
                                    <td class="original-amount">{{ number_format($openingBalanceOutstanding, 2) }}</td>
                                    <td>0.00</td>
                                    <td class="balance">{{ number_format($openingBalanceOutstanding, 2) }}</td>
                                </tr>
                                @endif
                                @foreach($purchaseDetails as $item)
                                    <tr data-pembelian-id="{{ $item->id_pembelian }}" data-item-id="{{ $item->id_pembelian_detail }}" data-produk-id="{{ $item->id_produk }}">
                                        <td>PUR-{{ str_pad($item->id_pembelian, 6, '0', STR_PAD_LEFT) }}</td>
                                        <td>{{ $item->nama_produk }}</td>
                                        <td>{{ $item->shop_name ?? 'N/A' }}</td>
                                        <td>{{ $item->jumlah }}</td>
                                        <td>{{ number_format($item->harga_beli, 2) }}</td>
                                        <td class="original-amount">{{ number_format($item->subtotal, 2) }}</td>
                                        <td>{{ number_format($item->paid_amount ?? 0, 2) }}</td>
                                        <td class="balance">{{ number_format($item->outstanding_balance, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Total Outstanding:</strong></td>
                                    <td><strong>{{ number_format($totalOutstandingWithOpening ?? $totalOutstanding, 2) }}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <button type="button" class="btn btn-primary btn-lg btn-block btn-simpan">
                            Process Payment
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    // Initialize date picker with default value
    var today = new Date();
    var dd = String(today.getDate()).padStart(2, '0');
    var mm = String(today.getMonth() + 1).padStart(2, '0');
    var yyyy = today.getFullYear();
    var defaultDate = yyyy + '-' + mm + '-' + dd;
    $('#paymentDate').val(defaultDate);

    // Initialize DataTable
    var table = $('#payment-table').DataTable({
        responsive: true,
        processing: true,
        serverSide: false,
        info: true,
        ordering: false,
        paging: false
    });

    // Store current outstanding balances
    var currentBalances = [];
    $('.balance').each(function() {
        var balance = parseFloat($(this).text().replace(/,/g, '')) || 0;
        currentBalances.push(balance);
    });

    function distributePayment(totalPayment) {
        var remaining = totalPayment;
        $('.balance').each(function(index) {
            var balance = currentBalances[index];
            if (balance > 0) {
                var payment = Math.min(balance, remaining);
                var newBalance = Math.max(0, balance - payment);
                $(this).text(newBalance.toFixed(2));
                remaining -= payment;
            }
        });
    }

    // Handle payment input
    $('#bulkPayment').on('input', function() {
        var bulkPayment = parseFloat($(this).val()) || 0;
        var rawValue = $('#totalrp').data('value');
        var totalOutstanding = parseFloat(rawValue) || 0;
        
        console.log('Bulk Payment:', bulkPayment);
        console.log('Raw Value:', rawValue);
        console.log('Total Outstanding:', totalOutstanding);

        if (bulkPayment > totalOutstanding) {
            alert('Payment amount cannot exceed total outstanding: ' + totalOutstanding);
            $(this).val(totalOutstanding);
            bulkPayment = totalOutstanding;
        }

        distributePayment(bulkPayment);
    });

    $('.btn-simpan').on('click', function(e) {
        e.preventDefault();
        
        var supplierId = $('#supplier_id').val();
        if (!supplierId) {
            alert('Invalid supplier information');
            return false;
        }

        // Get and validate payment date
        var paymentDate = $('#paymentDate').val();
        if (!paymentDate) {
            alert('Please select a payment date');
            return false;
        }

        // Ensure date is in YYYY-MM-DD format
        var dateRegex = /^\d{4}-\d{2}-\d{2}$/;
        if (!dateRegex.test(paymentDate)) {
            alert('Invalid date format. Please use YYYY-MM-DD format');
            return false;
        }

        // Get and validate payment mode
        var paymentMode = $('#paymentMode').val();
        if (!paymentMode || paymentMode === '') {
            alert('Please select a payment mode before processing the payment.');
            $('#paymentMode').focus();
            return false;
        }

        var bulkPayment = parseFloat($('#bulkPayment').val()) || 0;
        if (bulkPayment <= 0) {
            alert('Please enter a payment amount');
            return false;
        }

        // Collect invoice data and opening balance payment
        var invoiceData = [];
        var openingBalancePayment = 0;
        var totalPaymentAmount = 0;
        
        $('.balance').each(function(index) {
            var row = $(this).closest('tr');
            var currentBalance = parseFloat($(this).text().replace(/,/g, '')) || 0;
            var previousBalance = currentBalances[index];
            var amountToPay = previousBalance - currentBalance;

            if (amountToPay > 0) {
                // Check if this is opening balance row
                if (row.data('is-opening-balance') === true) {
                    openingBalancePayment = amountToPay;
                } else {
                    invoiceData.push({
                        pembelian_id: parseInt(row.data('pembelian-id')),
                        item_id: parseInt(row.data('item-id')),
                        amount_to_pay: amountToPay,
                        remaining_balance: currentBalance
                    });
                }
                totalPaymentAmount += amountToPay;
            }
        });

        // Round to 2 decimal places for comparison
        totalPaymentAmount = Math.round(totalPaymentAmount * 100) / 100;
        bulkPayment = Math.round(bulkPayment * 100) / 100;

        console.log('Payment validation:', {
            totalPaymentAmount: totalPaymentAmount,
            bulkPayment: bulkPayment,
            difference: Math.abs(totalPaymentAmount - bulkPayment)
        });

        if (Math.abs(totalPaymentAmount - bulkPayment) > 0.01) {
            alert('Payment amounts do not match. Please try again.');
            return false;
        }

        if (invoiceData.length === 0 && openingBalancePayment <= 0) {
            alert('No payments to process');
            return false;
        }

        // Prepare payment data
        var paymentData = {
            invoices: invoiceData,
            opening_balance_payment: openingBalancePayment,
            totalPay: bulkPayment,
            supplier_id: parseInt(supplierId),
            payment_date: paymentDate,
            payment_method: paymentMode
        };

        console.log('Sending payment data:', paymentData);

        // Send AJAX request
        $.ajax({
            url: "{{ route('payment.store') }}",
            type: "POST",
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                invoice_data: JSON.stringify(paymentData),
                payment_date: paymentDate,
                payment_method: paymentMode,
                paymentMode: paymentMode,
                supplier_id: supplierId,
                total_amount: bulkPayment
            },
            success: function(response) {
                console.log('Success response:', response);
                if(response.success) {
                    alert('Payment processed successfully! You will be redirected to view and print the payment details.');
                    if(response.redirect) {
                        window.location.href = response.redirect;
                    } else if(response.payment_id) {
                        window.location.href = "{{ url('/payment') }}/" + response.payment_id + "/view";
                    } else {
                        window.location.href = "{{ route('payment.index') }}";
                    }
                } else {
                    alert('Error processing payment: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Payment error details:', {
                    status: status,
                    error: error,
                    response: xhr.responseText
                });
                try {
                    var errorResponse = JSON.parse(xhr.responseText);
                    alert('Error: ' + (errorResponse.message || error));
                } catch(e) {
                    alert('Error processing payment: ' + error);
                }
            }
        });
    });
});
</script>
@endpush

