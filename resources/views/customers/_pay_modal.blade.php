<div class="modal fade" id="modal-record-payment" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="" id="modal-record-payment-form">
                @csrf
                <input type="hidden" name="idempotency_key" id="pay_idempotency_key" value="">
                <div class="modal-header bg-success" style="color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-money"></i> Record Payment</h4>
                </div>
                <div class="modal-body">
                    <div id="pay_modal_alert" class="alert alert-danger" style="display:none;"></div>
                    <div class="form-group">
                        <label>Customer</label>
                        <input type="text" class="form-control" id="pay_customer_name" readonly>
                    </div>
                    <div class="form-group">
                        <label>Outstanding Balance</label>
                        <input type="text" class="form-control" id="pay_outstanding_label" readonly>
                    </div>
                    <div class="form-group">
                        <label for="pay_id_penjualan">Apply to sale (optional)</label>
                        <select name="id_penjualan" id="pay_id_penjualan" class="form-control">
                            <option value="">Oldest outstanding first</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pay_amount">Amount to Pay</label>
                        <input type="number" name="amount" id="pay_amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="pay_payment_method">Payment Method</label>
                        <select name="payment_method" id="pay_payment_method" class="form-control" required>
                            <option value="Cash">Cash</option>
                            <option value="Mpesa">M-Pesa</option>
                            <option value="Card">Card</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pay_reference">Reference (optional)</label>
                        <input type="text" name="reference" id="pay_reference" class="form-control" maxlength="120" placeholder="M-Pesa code or bank slip">
                    </div>
                    <div class="form-group">
                        <label for="pay_notes">Notes (optional)</label>
                        <textarea name="notes" id="pay_notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-flat" id="btn-modal-record-payment">
                        <i class="fa fa-save"></i> Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    if (window.customerPayModalReady) {
        return;
    }
    window.customerPayModalReady = true;

    function payModalError(message) {
        $('#pay_modal_alert').text(message || 'Unable to record payment.').show();
    }

    function resetPayModalButton() {
        $('#btn-modal-record-payment').prop('disabled', false).html('<i class="fa fa-save"></i> Record Payment').data('submitting', false);
    }

    window.openRecordPaymentModal = function (customerId, saleId) {
        var $modal = $('#modal-record-payment');
        $('#pay_modal_alert').hide().text('');
        $('#pay_customer_name').val('Loading...');
        $('#pay_outstanding_label').val('');
        $('#pay_amount').val('');
        $('#pay_reference').val('');
        $('#pay_notes').val('');
        $('#pay_payment_method').val('Cash');
        $('#pay_id_penjualan').html('<option value="">Oldest outstanding first</option>');
        resetPayModalButton();
        $modal.modal('show');

        $.get('{{ url('/customers') }}/' + customerId + '/pay', { ajax: 1, sale_id: saleId || '' }, null, 'json')
            .done(function (data) {
                $('#modal-record-payment-form').attr('action', data.store_url);
                $('#pay_idempotency_key').val(data.idempotency_key);
                $('#pay_customer_name').val(data.customer.nama);
                $('#pay_outstanding_label').val('Ksh ' + data.outstanding_formatted);
                $('#pay_amount').attr('max', data.outstanding).data('max-total', data.outstanding).val('');
                var $sale = $('#pay_id_penjualan');
                $sale.html('<option value="">Oldest outstanding first</option>');
                (data.open_sales || []).forEach(function (sale) {
                    var $opt = $('<option></option>').val(sale.id).text(sale.label).attr('data-outstanding', sale.outstanding);
                    if (String(saleId || data.sale_id || '') === String(sale.id)) {
                        $opt.prop('selected', true);
                    }
                    $sale.append($opt);
                });
                if (parseFloat(data.outstanding) <= 0.009) {
                    payModalError('This customer has no outstanding balance.');
                    $('#btn-modal-record-payment').prop('disabled', true);
                    return;
                }
                setTimeout(function () {
                    $('#pay_amount').focus();
                }, 300);
            })
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Unable to load customer payment details.';
                payModalError(msg);
            });
    };

    $(document).on('click', '.js-record-payment', function (e) {
        e.preventDefault();
        window.openRecordPaymentModal($(this).data('customer-id'), $(this).data('sale-id'));
    });

    $(document).on('change', '#pay_id_penjualan', function () {
        var saleMax = $(this).find('option:selected').attr('data-outstanding');
        var totalMax = $('#pay_amount').data('max-total');
        $('#pay_amount').attr('max', saleMax || totalMax);
    });

    $(document).on('submit', '#modal-record-payment-form', function (e) {
        e.preventDefault();
        var $btn = $('#btn-modal-record-payment');
        if ($btn.data('submitting')) {
            return false;
        }
        $btn.data('submitting', true).prop('disabled', true).text('Recording...');
        $('#pay_modal_alert').hide();

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).done(function (res) {
            $('#modal-record-payment').modal('hide');
            alert(res.message || 'Payment recorded.');
            window.location.reload();
        }).fail(function (xhr) {
            var msg = 'Unable to record payment.';
            if (xhr.responseJSON) {
                if (xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON.errors) {
                    var key = Object.keys(xhr.responseJSON.errors)[0];
                    msg = xhr.responseJSON.errors[key][0];
                }
            }
            payModalError(msg);
            resetPayModalButton();
        });
    });
})();
</script>
@endpush
