@extends('layouts.master')

@section('title')
    Create Purchase Order
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('purchase-orders.index') }}">Purchase Orders</a></li>
    <li class="active">Create</li>
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
    .po-create-wrap { max-width: 960px; margin: 0 auto; }
    .po-back-link { color: #666; font-size: 14px; display: inline-block; margin-bottom: 12px; }
    .po-back-link:hover { color: #333; text-decoration: none; }
    .po-page-title { font-size: 28px; font-weight: 700; margin: 0 0 6px; color: #222; }
    .po-page-subtitle { color: #888; font-size: 14px; margin: 0 0 24px; }
    .po-panel {
        background: #fff;
        border: 1px solid #e8e8e8;
        border-radius: 10px;
        padding: 20px 24px;
        margin-bottom: 20px;
    }
    .po-panel-title { font-size: 15px; font-weight: 600; color: #444; margin: 0 0 16px; }
    .po-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }
    .po-panel-header .po-panel-title { margin: 0; }
    .po-form-label { font-weight: 600; color: #555; font-size: 13px; margin-bottom: 6px; display: block; }
    .po-form-control {
        border: 1px solid #ddd;
        border-radius: 8px;
        height: 42px;
        box-shadow: none;
    }
    .po-form-control:focus { border-color: #e67e22; box-shadow: 0 0 0 2px rgba(230, 126, 34, 0.15); }
    .po-form-control[readonly] { background: #f5f5f5; color: #666; }
    .po-supplier-row { display: flex; gap: 8px; align-items: stretch; }
    .po-supplier-row .select2-container { flex: 1; }
    .po-supplier-row .select2-container .select2-selection--single {
        height: 42px; border-radius: 8px; border: 1px solid #ddd;
    }
    .po-supplier-row .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px; padding-left: 12px;
    }
    .po-supplier-row .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
    }
    .btn-po-outline {
        border: 1px solid #ddd;
        background: #fff;
        color: #444;
        border-radius: 8px;
        padding: 8px 14px;
        font-weight: 500;
    }
    .btn-po-outline:hover { background: #f9f9f9; border-color: #ccc; }
    .btn-po-primary {
        background: #e67e22;
        border: 1px solid #d35400;
        color: #fff;
        border-radius: 8px;
        padding: 10px 22px;
        font-weight: 600;
    }
    .btn-po-primary:hover, .btn-po-primary:focus { background: #d35400; color: #fff; }
    .btn-po-add-supplier {
        white-space: nowrap;
        height: 42px;
        border-radius: 8px;
        border: 1px solid #ddd;
        background: #fafafa;
        color: #555;
        font-size: 13px;
        padding: 0 12px;
    }
    .btn-po-add-supplier:hover { background: #f0f0f0; }
    .po-items-table { margin-bottom: 0; }
    .po-items-table thead th {
        border: none;
        background: transparent;
        color: #888;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 8px 10px;
    }
    .po-items-table tbody td { border-top: 1px solid #f0f0f0; padding: 10px; vertical-align: middle; }
    .po-items-table .form-control { border-radius: 8px; height: 38px; }
    .po-subtotal-cell { color: #666; font-size: 14px; white-space: nowrap; padding-top: 14px !important; }
    .po-row-delete {
        border: none;
        background: transparent;
        color: #e74c3c;
        padding: 8px;
        font-size: 16px;
    }
    .po-row-delete:hover { color: #c0392b; }
    .po-items-total {
        text-align: right;
        font-size: 16px;
        font-weight: 700;
        padding-top: 14px;
        color: #222;
    }
    .po-notes-textarea {
        border-radius: 8px;
        border: 1px solid #ddd;
        resize: vertical;
        min-height: 100px;
    }
    .po-notes-textarea:focus { border-color: #e67e22; box-shadow: 0 0 0 2px rgba(230, 126, 34, 0.15); }
    .po-footer-actions { text-align: right; padding: 8px 0 24px; }
    .po-footer-actions .btn { margin-left: 10px; min-width: 120px; }
    #po-header-total { font-weight: 600; color: #666; }
</style>
@endpush

@section('content')
<div class="po-create-wrap">
    <a href="{{ route('purchase-orders.index') }}" class="po-back-link">
        <i class="fa fa-arrow-left"></i> Back
    </a>

    <h1 class="po-page-title">Create Purchase Order</h1>
    <p class="po-page-subtitle">New orders are automatically set to On Transit.</p>

    <form id="po-form" method="POST" action="{{ route('purchase-orders.store-multi') }}">
        @csrf

        <div class="po-panel">
            <h2 class="po-panel-title">General Information</h2>
            <div class="row">
                <div class="col-sm-6">
                    <label class="po-form-label" for="po_number">Purchase Order Number</label>
                    <input type="text" class="form-control po-form-control" name="po_number" id="po_number"
                        placeholder="e.g. PO-2026-0001" required autocomplete="off">
                </div>
                <div class="col-sm-6">
                    <label class="po-form-label" for="supplier_id">Supplier</label>
                    <div class="po-supplier-row">
                        <select name="supplier_id" id="supplier_id" class="form-control" required data-placeholder="Select or type supplier">
                            <option value=""></option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id_supplier }}">{{ $supplier->nama }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-po-add-supplier" id="btn-add-supplier" title="Add new supplier">
                            <i class="fa fa-plus"></i> Add Supplier
                        </button>
                    </div>
                </div>
            </div>
            <div class="row" style="margin-top: 16px;">
                <div class="col-sm-6">
                    <label class="po-form-label" for="order_date">Order Date</label>
                    <input type="date" class="form-control po-form-control" name="order_date" id="order_date"
                        value="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="col-sm-6">
                    <label class="po-form-label">Total Amount</label>
                    <input type="text" class="form-control po-form-control" id="po-header-total" value="KSh 0.00" readonly>
                </div>
            </div>
        </div>

        <div class="po-panel">
            <div class="po-panel-header">
                <h2 class="po-panel-title">Items / Products</h2>
                <button type="button" class="btn btn-po-outline" id="btn-add-item">
                    <i class="fa fa-plus"></i> Add Item
                </button>
            </div>
            <table class="table po-items-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Product</th>
                        <th style="width: 14%;">Quantity</th>
                        <th style="width: 18%;">Unit Price</th>
                        <th style="width: 18%;">Subtotal</th>
                        <th style="width: 10%;"></th>
                    </tr>
                </thead>
                <tbody id="po-items-body"></tbody>
            </table>
            <div class="po-items-total">
                Total: <span id="po-items-total">KSh 0.00</span>
            </div>
        </div>

        <div class="po-panel">
            <h2 class="po-panel-title">Notes</h2>
            <textarea name="notes" id="notes" class="form-control po-notes-textarea"
                placeholder="Optional notes about this purchase order..."></textarea>
        </div>

        <div class="po-footer-actions">
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-po-outline btn-flat">Cancel</a>
            <button type="submit" class="btn btn-po-primary btn-flat" id="po-submit-btn">
                <i class="fa fa-save"></i> Save Order
            </button>
        </div>
    </form>
</div>

@include('purchase_orders.partials.quick_add_supplier')

<div class="modal fade" id="po-saved-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Purchase order saved</h4>
            </div>
            <div class="modal-body">
                <p class="text-success"><i class="fa fa-check-circle"></i> <span id="po-saved-message">Saved.</span></p>
            </div>
            <div class="modal-footer">
                <a href="{{ route('purchase-orders.index') }}" class="btn btn-default btn-flat">Go to list</a>
                <button type="button" class="btn btn-po-primary btn-flat" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const storeMultiUrl = '{{ route('purchase-orders.store-multi') }}';
    const purchaseOrdersIndexUrl = '{{ route('purchase-orders.index') }}';
    const supplierStoreUrl = '{{ route('supplier.store') }}';
    const prefillProductName = @json($prefillProductName ?? null);
    let itemIndex = 0;

    function formatKes(amount) {
        return 'KSh ' + (parseFloat(amount) || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeAttr(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function buildRow(index, preset) {
        const name = preset && preset.product_name ? preset.product_name : '';
        const qty = preset && preset.quantity ? preset.quantity : 1;
        const unit = preset && preset.unit_price !== undefined ? parseFloat(preset.unit_price) : 0;
        const sub = (qty * unit).toFixed(2);
        return `
            <tr data-index="${index}">
                <td>
                    <input type="text" class="form-control product-name-input" name="items[${index}][product_name]"
                        placeholder="Item name" value="${escapeAttr(name)}" required autocomplete="off">
                </td>
                <td>
                    <input type="number" min="1" class="form-control qty-input text-center" name="items[${index}][quantity]" value="${qty}" required>
                </td>
                <td>
                    <input type="number" min="0" step="0.01" class="form-control unit-price-input" name="items[${index}][unit_price]" value="${unit.toFixed(2)}">
                </td>
                <td class="po-subtotal-cell line-subtotal">${formatKes(sub)}</td>
                <td class="text-center">
                    <button type="button" class="po-row-delete btn-remove-item" title="Remove"><i class="fa fa-trash"></i></button>
                </td>
            </tr>`;
    }

    function updateGrandTotal() {
        let total = 0;
        $('#po-items-body tr').each(function () {
            const qty = parseFloat($(this).find('.qty-input').val()) || 0;
            const unit = parseFloat($(this).find('.unit-price-input').val()) || 0;
            const line = qty * unit;
            total += line;
            $(this).find('.line-subtotal').text(formatKes(line));
        });
        $('#po-items-total').text(formatKes(total));
        $('#po-header-total').val(formatKes(total));
    }

    function addItemRow(preset) {
        $('#po-items-body').append(buildRow(itemIndex++, preset));
        updateGrandTotal();
    }

    $(function () {
        $('#supplier_id').select2({
            placeholder: 'Select or type supplier',
            allowClear: true,
            width: '100%',
        });

        addItemRow(prefillProductName ? { product_name: prefillProductName, quantity: 1, unit_price: 0 } : null);

        $('#btn-add-item').on('click', () => addItemRow());

        $(document).on('input', '.qty-input, .unit-price-input', updateGrandTotal);

        $(document).on('click', '.btn-remove-item', function () {
            if ($('#po-items-body tr').length <= 1) {
                const row = $('#po-items-body tr').first();
                row.find('.product-name-input').val('');
                row.find('.qty-input').val(1);
                row.find('.unit-price-input').val('0');
                updateGrandTotal();
                return;
            }
            $(this).closest('tr').remove();
            updateGrandTotal();
        });

        $('#btn-add-supplier').on('click', () => $('#quick-add-supplier-modal').modal('show'));

        $('#quick-add-supplier-form').on('submit', function (e) {
            e.preventDefault();
            const data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nama: $('#quick_supplier_name').val().trim(),
                telepon: $('#quick_supplier_telephone').val().trim(),
                email: $('#quick_supplier_email').val().trim(),
                alamat: $('#quick_supplier_address').val().trim(),
            };
            if (!data.nama || !data.telepon) {
                alert('Please fill in supplier name and telephone.');
                return;
            }
            $.post(supplierStoreUrl, data)
                .done(function (res) {
                    const id = res.supplier?.id_supplier;
                    const name = res.supplier?.nama || data.nama;
                    if (id && !$('#supplier_id option[value="' + id + '"]').length) {
                        $('#supplier_id').append(new Option(name, id, true, true));
                    } else if (id) {
                        $('#supplier_id').val(id);
                    }
                    $('#supplier_id').trigger('change');
                    $('#quick-add-supplier-modal').modal('hide');
                    $('#quick-add-supplier-form')[0].reset();
                })
                .fail(function (xhr) {
                    alert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Could not save supplier.');
                });
        });

        $('#po-form').on('submit', function (e) {
            e.preventDefault();
            if (!$('#po_number').val().trim()) {
                alert('Please enter a purchase order number.');
                $('#po_number').focus();
                return;
            }
            if (!$('#supplier_id').val()) {
                alert('Please select a supplier.');
                return;
            }
            const data = {
                _token: $('[name=_token]').val(),
                order_date: $('#order_date').val(),
                po_number: $('#po_number').val(),
                supplier_id: $('#supplier_id').val(),
                notes: $('#notes').val(),
            };
            let i = 0;
            let hasItem = false;
            $('#po-items-body tr').each(function () {
                const name = $(this).find('.product-name-input').val().trim();
                const qty = parseInt($(this).find('.qty-input').val(), 10);
                const unit = $(this).find('.unit-price-input').val();
                if (!name || qty < 1) return;
                hasItem = true;
                data['items[' + i + '][product_name]'] = name;
                data['items[' + i + '][quantity]'] = qty;
                data['items[' + i + '][unit_price]'] = unit;
                i++;
            });
            if (!hasItem) {
                alert('Add at least one item with a product name and quantity.');
                return;
            }
            $('#po-submit-btn').prop('disabled', true);
            $.ajax({
                url: storeMultiUrl,
                method: 'POST',
                data,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .done(function (res) {
                    $('#po-saved-message').text(res.message || 'Purchase order saved.');
                    $('#po-saved-modal').modal('show');
                    setTimeout(() => { window.location.href = purchaseOrdersIndexUrl; }, 1200);
                })
                .fail(function (xhr) {
                    let msg = xhr.responseJSON?.message || 'Could not save purchase order.';
                    if (xhr.responseJSON?.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    }
                    alert(msg);
                })
                .always(() => $('#po-submit-btn').prop('disabled', false));
        });
    });
</script>
@endpush
