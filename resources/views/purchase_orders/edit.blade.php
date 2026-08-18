@extends('layouts.master')

@section('title')
    Edit Purchase Order
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('purchase-orders.index') }}">Purchase Orders</a></li>
    <li class="active">Edit {{ $batch->po_number }}</li>
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
    .table-po-items th, .table-po-items td { vertical-align: middle !important; }
    .po-total-input { background-color: #f9f9f9; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Edit Purchase Order</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-default btn-flat">
                        <i class="fa fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
            <form action="{{ route('purchase-orders.update', $batch) }}" method="POST" id="po-form">
                @csrf
                @method('PUT')
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="order_date">Order Date</label>
                                <input type="date" class="form-control" name="order_date" id="order_date"
                                    value="{{ $batch->order_date?->format('Y-m-d') ?? now()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Purchase Order Number</label>
                                <input type="text" class="form-control" value="{{ $batch->po_number }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <p class="form-control-static"><span class="label label-warning">{{ $batch->status_label }}</span></p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2">{{ $batch->notes }}</textarea>
                    </div>

                    <hr>
                    <div class="form-group">
                        <div class="clearfix m-b-10">
                            <h4 class="pull-left">Items / Products</h4>
                            <button type="button" class="btn btn-primary btn-flat pull-right" id="btn-add-item">
                                <i class="fa fa-plus"></i> Add Item
                            </button>
                        </div>
                        <div class="table-responsive" id="po-items-wrapper">
                            <table class="table table-bordered table-striped table-po-items">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Manufacturer</th>
                                        <th>Supplier</th>
                                        <th>Quantity</th>
                                        <th>Unit Price (KES)</th>
                                        <th>Total Amount (KES)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="po-items-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="box-footer text-right">
                    <button type="submit" class="btn btn-success btn-flat" id="po-submit-btn">
                        <i class="fa fa-save"></i> Update Purchase Order
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const productOptions = @json($productOptions);
    const suppliers = @json($suppliers);
    const existingItems = @json($existingItems);
    const updateUrl = '{{ route('purchase-orders.update', $batch) }}';
    const purchaseOrdersIndexUrl = '{{ route('purchase-orders.index') }}';

    let itemIndex = 0;
    const itemsWrapper = $('#po-items-wrapper');

    function manufacturerForProductId(id) {
        const p = productOptions.find(x => String(x.id) === String(id));
        return p && p.manufacturer ? String(p.manufacturer) : '—';
    }

    function buildRow(index, preset) {
        const productOptionsHtml = productOptions.map(product => {
            const label = `${product.name} (Stock: ${product.stock})`;
            const sel = preset && String(preset.product_id) === String(product.id) ? ' selected' : '';
            return `<option value="${product.id}" data-price="${product.price}" data-supplier-id="${product.supplier_id || ''}"${sel}>${label}</option>`;
        }).join('');
        const supplierOptionsHtml = suppliers.map(supplier => {
            const sel = preset && String(preset.supplier_id) === String(supplier.id_supplier) ? ' selected' : '';
            return `<option value="${supplier.id_supplier}"${sel}>${supplier.nama}</option>`;
        }).join('');
        const qty = preset ? preset.quantity : 1;
        const unit = preset ? parseFloat(preset.unit_price || 0).toFixed(2) : '0.00';
        const total = preset ? (qty * parseFloat(preset.unit_price || 0)).toFixed(2) : '0.00';
        const mfr = preset ? manufacturerForProductId(preset.product_id) : '—';

        return `
            <tr data-index="${index}">
                <td>
                    <select name="items[${index}][product_id]" class="form-control product-select" required>
                        <option value="">Select Item</option>
                        ${productOptionsHtml}
                    </select>
                </td>
                <td><span class="manufacturer-label text-muted">${mfr}</span></td>
                <td>
                    <select name="items[${index}][supplier_id]" class="form-control supplier-select" required>
                        <option value="">Select Supplier</option>
                        ${supplierOptionsHtml}
                    </select>
                </td>
                <td><input type="number" min="1" class="form-control qty-input" name="items[${index}][quantity]" value="${qty}" required></td>
                <td><input type="number" min="0" step="0.01" class="form-control unit-price-input" name="items[${index}][unit_price]" value="${unit}"></td>
                <td><input type="text" class="form-control po-total-input total-price-input" value="${total}" readonly></td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-flat btn-remove-item"><i class="fa fa-trash"></i></button>
                </td>
            </tr>`;
    }

    function initSelects($row) {
        $row.find('.product-select').select2({ placeholder: 'Search product', width: '100%', dropdownParent: itemsWrapper });
        $row.find('.supplier-select').select2({ placeholder: 'Select Supplier', width: '100%', dropdownParent: itemsWrapper });
    }

    function addItemRow(preset) {
        const row = $(buildRow(itemIndex++, preset));
        $('#po-items-body').append(row);
        initSelects(row);
    }

    function updateRowTotals(row) {
        const qty = parseFloat(row.find('.qty-input').val()) || 0;
        const unitPrice = parseFloat(row.find('.unit-price-input').val()) || 0;
        row.find('.total-price-input').val((qty * unitPrice).toFixed(2));
    }

    $(function () {
        if (existingItems.length) {
            existingItems.forEach(item => addItemRow(item));
        } else {
            addItemRow();
        }

        $('#btn-add-item').on('click', () => addItemRow());

        $(document).on('change', '.product-select', function () {
            const selected = $(this).find('option:selected');
            const row = $(this).closest('tr');
            row.find('.unit-price-input').val((parseFloat(selected.data('price')) || 0).toFixed(2));
            const sid = selected.data('supplier-id');
            if (sid) row.find('.supplier-select').val(sid).trigger('change');
            row.find('.manufacturer-label').text(manufacturerForProductId($(this).val()));
            updateRowTotals(row);
        });

        $(document).on('input', '.qty-input, .unit-price-input', function () {
            updateRowTotals($(this).closest('tr'));
        });

        $(document).on('click', '.btn-remove-item', function () {
            if ($('#po-items-body tr').length === 1) return;
            $(this).closest('tr').remove();
        });

        $('#po-form').on('submit', function (e) {
            e.preventDefault();
            const data = { _token: $('[name=_token]').val(), _method: 'PUT', order_date: $('#order_date').val(), notes: $('#notes').val() };
            let i = 0;
            $('#po-items-body tr').each(function () {
                const pid = $(this).find('.product-select').val();
                const sid = $(this).find('.supplier-select').val();
                const qty = parseInt($(this).find('.qty-input').val(), 10);
                const unit = $(this).find('.unit-price-input').val();
                if (!pid || !sid || qty < 1) return;
                data[`items[${i}][product_id]`] = pid;
                data[`items[${i}][supplier_id]`] = sid;
                data[`items[${i}][quantity]`] = qty;
                data[`items[${i}][unit_price]`] = unit;
                i++;
            });
            if (i < 1) { alert('Add at least one item.'); return; }
            $('#po-submit-btn').prop('disabled', true);
            $.ajax({ url: updateUrl, method: 'POST', data, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .done(res => { alert(res.message || 'Updated.'); window.location.href = purchaseOrdersIndexUrl; })
                .fail(xhr => {
                    let msg = xhr.responseJSON?.message || 'Could not update.';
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
