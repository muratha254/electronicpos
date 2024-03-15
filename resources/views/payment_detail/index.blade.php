@extends('layouts.master')

@section('title')
    Payment
@endsection

@push('css')
<style>
    .tampil-bayar {
        font-size: 5em;
        text-align: center;
        height: 100px;
    }

    .tampil-terbilang {
        padding: 10px;
        background: #f0f0f0;
    }

    .table-pembelian tbody tr:last-child {
        display: none;
    }

    @media(max-width: 768px) {
        .tampil-bayar {
            font-size: 3em;
            height: 70px;
            padding-top: 5px;
        }
    }

    .hiddendatepicker {
        display: none;
    }
</style>
@endpush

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

                    <tr>
                        <td>Means of payment</td>
                        <td> : {{ $supplier->mop ?? '' }}</td>
                    </tr>

                    <div class="box-header with-border">
                        <button class="btn btn-warning btn-flat" id="printButton">Print payment</button>
                    </div>
                </table>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="tampil-bayar bg-primary"></div>
                        <div class="tampil-terbilang"></div>
                    </div>
                    <div class="col-lg-6">
                        <form action="{{ route('payment.store') }}" class="form-pembelian" method="post">
                            @csrf
                            <input type="hidden" name="supplier_id" value="{{ $supplier->id ?? '' }}">
                            <input type="hidden" name="id_pembelian" value="{{ $id_pembelian ?? '' }}">
                            <input type="hidden" name="total" id="total">
                            <input type="hidden" name="total_item" id="total_item">
                            <input type="hidden" name="bayar" id="bayar">
                            <input type="date" id="purchasedate2" class="hiddendatepicker" name="purchasedate2" value="{{ \Carbon\Carbon::now()->toDateString() }}" >
                            <input type="hidden" name="invoice_data" id="invoice_data">

                            <div class="form-group row">
                                <label for="totalrp" class="col-lg-2 control-label">Accounts payable</label>
                                <div class="col-lg-8">
                                    <input type="text" id="totalrp" class="form-control" value="{{ isset($balance) ? $balance : '' }}" readonly>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="bayar" class="col-lg-2 control-label">Pay</label>
                                <div class="col-lg-8">
                                    <input type="text" id="bayarrp" class="form-control" value="{{ isset($balance) ? $balance : '' }}" readonly>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </div>

            <form action="" method="post">
                @csrf
                <table id="yourDataTable" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Invoice Number</th>
                            <th>Description</th>
                            <th>Total Amount</th>
                            <th>Amount due</th>
                            <th>Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoiceItems as $item)
                            <tr>
                                <td>{{ $item->uniqid }}</td>
                                <td>{{ $item->nama_produk }}</td>
                                <td>{{ $item->amount_owed }}</td>
                                <td class="balance">{{ $item->real_balance - $item->amount_paid }}</td>
                                <td>
                                    <input type="number" class="form-control amount-to-pay" data-invoice-id="{{ $item->id }}" value="{{ old('amount_to_pay.'.$item->id, 0) }}" min="0" max="{{ $item->real_balance }}" step="0.01">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </form>

            <div class="box-footer">
                <button type="submit" class="btn btn-primary btn-sm btn-flat pull-right btn-simpan"><i class="fa fa-floppy-o"></i> Process Payment</button>
            </div>
        </div>
    </div>
</div>
@includeIf('payment_detail.produk')
@endsection

@push('scripts')
<script>
    $(document).ready(function () {

        // Event listener for input fields with class 'amount-to-pay'
        $(document).on('input', '.amount-to-pay', function () {
            var totalAmount = parseFloat($('td:eq(2)', $(this).closest('tr')).text()); // Get total amount
            var amountPaid = parseFloat($('td.balance', $(this).closest('tr')).text()); // Get amount paid
            var amountToPay = parseFloat($(this).val()) || 0; // Get amount to pay, default to 0 if blank

            // Check if all values are numbers
            if (!isNaN(totalAmount) && !isNaN(amountPaid) && !isNaN(amountToPay)) {
                // Ensure amount to pay does not exceed total amount
                amountToPay = Math.min(amountToPay, totalAmount);

                // Calculate new balance
                var balance = totalAmount - amountToPay;

                // Update balance column in the current row
                $('td.balance', $(this).closest('tr')).text(balance.toFixed(2));
            } else {
                // Display 'N/A' if any value is not a number
                $('td.balance', $(this).closest('tr')).text('N/A');
            }

            // Calculate the total sum of amounts to pay
            var totalAmountToPay = 0;
            $('.amount-to-pay').each(function () {
                totalAmountToPay += parseFloat($(this).val()) || 0;
            });

            // Get the accounts payable
            var accountsPayable = parseFloat($('#totalrp').val()) || 0;

            // Calculate the difference between accounts payable and total sum of amounts to pay
            var difference = accountsPayable - totalAmountToPay;

            // Update the "Pay" input field with the difference
            $('#bayarrp').val(difference.toFixed(2));

            // Get the supplier_id
            var supplierId = "{{ $supplier->id_supplier ?? '' }}";

            // Construct the array of invoice data
            var invoiceData = [];
            $('.amount-to-pay').each(function () {
                var invoiceId = $(this).data('invoice-id');
                var amountToPay = parseFloat($(this).val()) || 0;
                invoiceData.push({ invoice_id: invoiceId, amount_to_pay: amountToPay });
            });

            // Add the supplier_id to the invoice data array
            invoiceData.push({ supplier_id: supplierId });
            invoiceData.push({totalPay: totalAmountToPay});

            // Update the value of the hidden input field with the JSON stringified array
            $('#invoice_data').val(JSON.stringify(invoiceData));
        });

        $('.btn-simpan').on('click', function () {
            $('.form-pembelian').submit();
        });
    });


    $('#printButton').on('click', function () {
        var dataTable = $('#yourDataTable').DataTable();
        if (dataTable.data().any()) {
            var data = dataTable.rows().data().toArray();

            var totalAmount = 0;

            var tableHtml = '<table border="1" style="border-collapse: collapse;">';
            tableHtml += '<thead><tr><th>Invoice Number</th><th>Description</th><th>Total Amount</th><th>Amount due</th></tr></thead>';
            tableHtml += '<tbody>';

            data.forEach(function (row) {
                totalAmount += parseFloat(row[2]);
                tableHtml += '<tr>';
                tableHtml += '<td>' + row[0] + '</td>';
                tableHtml += '<td>' + row[1] + '</td>';
                tableHtml += '<td>' + row[2] + '</td>';
                tableHtml += '<td>' + row[3] + '</td>';
                tableHtml += '</tr>';
            });

            tableHtml += '</tbody>';
            
            // Calculate total balance
            var totalBalance = data.reduce(function (acc, curr) {
                return acc + parseFloat(curr[3]);
            }, 0);

            tableHtml += '<tfoot><tr><td colspan="2">Supplier: {{ $supplier->nama ?? "" }}</td><td>Total Amount: ' + totalAmount.toFixed(2) + '</td><td>Total Balance: ' + totalBalance.toFixed(2) + '</td></tr></tfoot>';
            tableHtml += '</table>';

            var printWindow = window.open('', '_target');
            printWindow.document.write('<html><head><title>PAYMENT LIST</title></head><body>');
            var imagePath = '{{ asset('images/utamaduni.png') }}';
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();

            printWindow.document.write('<div style="display: inline-block;margin: 20px;">');
            printWindow.document.write('<img src="' + imagePath + '" style="width: 60px; height: 60px;" alt="Example Image">');
            printWindow.document.write('<h2 style="display: inline-block; margin-left: 10px;">UTAMADUNI CRAFT CENTER</h2>');
            printWindow.document.write('</div>');
            printWindow.document.write('</br>');
            printWindow.document.write('<div style="display: inline-block;">');
            printWindow.document.write('</div>');
            printWindow.document.write(tableHtml);
            printWindow.document.write('</body></html>');
            printWindow.document.close();
            printWindow.print();
        } else {
            alert('No data available to print.');
        }
    });



</script>
@endpush
