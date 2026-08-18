@extends('layouts.master')

@section('title')
    Store stock
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Store</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-archive"></i> {{ $warehouse->shop_name }}
                    <small class="text-muted">({{ $warehouse->shop_code }}) — your store (central stock)</small>
                </h3>
                <div class="box-tools">
                    <a href="{{ route('warehouse.add_products') }}" class="btn btn-success btn-flat" title="Switch to the store and open Products so new items are added here">
                        <i class="fa fa-plus-circle"></i> Add products to store
                    </a>
                    <a href="{{ route('warehouse.work_here') }}" class="btn btn-default btn-flat" title="Same as Add products — sets your active location to the store">
                        <i class="fa fa-thumb-tack"></i> Work in store
                    </a>
                    <a href="{{ route('shop.products', $warehouse) }}" class="btn btn-default btn-flat">
                        <i class="fa fa-list"></i> All lines at this location
                    </a>
                    <a href="{{ route('warehouse.transfer') }}" class="btn btn-primary btn-flat">
                        <i class="fa fa-exchange"></i> Move stock
                    </a>
                    <a href="{{ route('warehouse.trace') }}" class="btn btn-info btn-flat">
                        <i class="fa fa-search"></i> Trace in store & shop
                    </a>
                </div>
            </div>
            <div class="box-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                <p class="text-muted">
                    <strong>Step 1 — Add items:</strong> click <strong>Add products to store</strong> (opens Products with the store selected). Use <strong>Add Product</strong> there; stock is recorded at the store.<br>
                    <strong>Step 2 — New stock arrives:</strong> use the green <strong><i class="fa fa-plus-circle"></i></strong> button on a row to <strong>add quantity</strong> (records history and purchase line like the Products screen).<br>
                    <strong>Step 3 — Transfer:</strong> use <strong>Move stock</strong> to send quantities from the store to your shop (or bring returns back).<br>
                    <strong>Bin card:</strong> use the blue <i class="fa fa-clipboard"></i> button for movements and batch-style detail for that store line.
                </p>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-warehouse-stock">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Item code</th>
                                <th>SKU</th>
                                <th>Product</th>
                                <th>Stock</th>
                                <th>Cost (buying)</th>
                                <th>Selling (list / min / max)</th>
                                <th width="20%">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add stock when new delivery arrives (same API as Products list) -->
<div class="modal fade" id="modal-restock" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Update stock (new quantity)</h4>
            </div>
            <form id="restock-form">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="id_produk" id="restock-id-produk">
                    <div class="form-group">
                        <label>Product</label>
                        <input type="text" id="restock-product-name" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="restock-qty">Additional quantity <span class="text-danger">*</span></label>
                        <input type="number" min="1" step="1" name="additional_stock" id="restock-qty" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="restock-date">Date <span class="text-danger">*</span></label>
                        <input type="date" name="date_in" id="restock-date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-flat" id="restock-submit-btn">
                        <i class="fa fa-save"></i> Update stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@includeIf('produk.form')
@endsection

@push('scripts')
<script>
    var warehouseStockTable;

    function showRestockForm(productId, productName) {
        $('#restock-form')[0].reset();
        $('#restock-id-produk').val(productId);
        $('#restock-product-name').val(productName || 'Product');
        $('#restock-date').val('{{ date('Y-m-d') }}');
        $('#modal-restock').modal('show');
        setTimeout(function () {
            $('#restock-qty').focus();
        }, 200);
    }

    function warehouseEditForm(url) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Update product (store)');

        $('#modal-form form')[0].reset();
        $('#modal-form form').attr('action', url);
        $('#modal-form [name=_method]').val('put');

        $('#item_code_display').show();
        $('#item_code').prop('readonly', true);

        $('#invoice_number_group').hide();
        $('#modal-form [name=invoice_number]').val('');
        $('#modal-form [name=nama_produk]').focus();

        $.get(url)
            .done(function (response) {
                $('#modal-form [name=shop_id]').val(response.shop_id);
                $('#modal-form [name=id_supplier]').val(response.id_supplier);
                $('#modal-form [name=mop]').val(response.mop);
                $('#modal-form [name=item_code]').val(response.item_code);
                $('#modal-form [name=nama_produk]').val(response.nama_produk);
                $('#modal-form [name=generic_name]').val(response.generic_name);
                var $catSel = $('#modal-form [name=id_kategori]');
                var kid = response.id_kategori;
                if (kid && $catSel.find('option[value="' + kid + '"]').length === 0) {
                    var klabel = (response.kategori && response.kategori.nama_kategori) ? response.kategori.nama_kategori : ('Category #' + kid);
                    $catSel.append($('<option></option>').attr('value', kid).text(klabel));
                }
                $catSel.val(kid);
                $('#modal-form [name=dosage_strength]').val(response.dosage_strength);
                $('#modal-form [name=units_per_pack]').val(response.units_per_pack);
                $('#modal-form [name=allow_loose_sale]').prop('checked', response.allow_loose_sale == 1 || response.allow_loose_sale === true);
                $('#modal-form [name=price_per_unit]').val(response.price_per_unit);
                $('#modal-form [name=price_per_pack]').val(response.price_per_pack);
                $('#modal-form [name=min_selling_price]').val(response.min_selling_price != null ? response.min_selling_price : '');
                $('#modal-form [name=max_selling_price]').val(response.max_selling_price != null ? response.max_selling_price : '');
                $('#modal-form [name=manufacturer_name]').val(response.manufacturer_name);
                $('#modal-form [name=batch_number]').val(response.batch_number);
                $('#modal-form [name=expiry_date]').val(response.expiry_date);
                $('#modal-form [name=status]').val(response.status || 'active');
                $('#modal-form [name=merk]').val(response.merk);
                $('#modal-form [name=harga_beli]').val(response.harga_beli);
                $('#modal-form [name=diskon]').val(response.diskon);
                $('#modal-form [name=stok]').val(response.stok);
                $('#modal-form [name=reorder]').val(response.reorder);
                $('#modal-form [name=date_in]').val(response.date_in);
                setTimeout(function () {
                    if (typeof calculatePricePerUnit === 'function') {
                        calculatePricePerUnit();
                    }
                    if (typeof calculateStockInfo === 'function') {
                        calculateStockInfo();
                    }
                    if (typeof calculatePurchasePricePerUnit === 'function') {
                        calculatePurchasePricePerUnit();
                    }
                }, 100);
            })
            .fail(function () {
                alert('Unable to load product for editing.');
            });
    }

    function showQuickAddCategory() {
        $('#quick-add-category-modal').modal('show');
        $('#quick_category_name').val('').focus();
    }

    function showQuickAddSupplier() {
        $('#quick-add-supplier-modal').modal('show');
        $('#quick_supplier_name').val('').focus();
        $('#quick_supplier_telephone').val('');
        $('#quick_supplier_email').val('');
        $('#quick_supplier_address').val('');
        $('#quick_supplier_opening_balance').val('0');
    }

    $(function () {
        $(document).on('click', '.btn-warehouse-edit', function (e) {
            e.preventDefault();
            var url = $(this).attr('data-edit-url');
            if (url) {
                warehouseEditForm(url);
            }
        });

        $(document).on('click', '.btn-warehouse-restock', function (e) {
            e.preventDefault();
            var id = parseInt($(this).attr('data-product-id'), 10);
            var name = $(this).attr('data-product-name') || '';
            if (id) {
                showRestockForm(id, name);
            }
        });

        warehouseStockTable = $('.table-warehouse-stock').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('warehouse.stock.data') }}' },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false},
                {data: 'item_code', name: 'item_code'},
                {data: 'kode_produk', name: 'kode_produk'},
                {data: 'nama_produk', name: 'nama_produk'},
                {data: 'stok', name: 'stok', searchable: false},
                {data: 'cost_price', name: 'cost_price', searchable: false, orderable: false},
                {data: 'selling_prices', name: 'selling_prices', searchable: false, orderable: false},
                {data: 'aksi', name: 'aksi', searchable: false, orderable: false}
            ]
        });

        $('#modal-form').validator();
        $('#modal-form').off('submit.warehouse').on('submit.warehouse', 'form', function (e) {
            if (e.isDefaultPrevented()) {
                return;
            }
            e.preventDefault();
            var $submitButton = $('#modal-form-submit');
            $submitButton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            $.ajax({
                url: $('#modal-form form').attr('action'),
                type: 'POST',
                data: $('#modal-form form').serialize(),
                success: function (response) {
                    $('#modal-form').modal('hide');
                    $submitButton.prop('disabled', false).html('<i class="fa fa-save"></i> Save');
                    if (response && typeof response === 'object' && response.redirect_url) {
                        window.location.href = response.redirect_url;
                        return;
                    }
                    warehouseStockTable.ajax.reload();
                    if (typeof updateIncompleteProductsCount === 'function') {
                        updateIncompleteProductsCount();
                    }
                    if (typeof updateLowStockProductsCount === 'function') {
                        updateLowStockProductsCount();
                    }
                    if (typeof updateOutOfStockProductsCount === 'function') {
                        updateOutOfStockProductsCount();
                    }
                },
                error: function (xhr) {
                    $submitButton.prop('disabled', false).html('<i class="fa fa-save"></i> Save');
                    var errorMessage = 'Unable to save product.';
                    if (xhr.responseJSON) {
                        if (typeof xhr.responseJSON === 'string') {
                            errorMessage = xhr.responseJSON;
                        } else if (xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.responseJSON.errors) {
                            var errors = [];
                            for (var field in xhr.responseJSON.errors) {
                                errors = errors.concat(xhr.responseJSON.errors[field]);
                            }
                            errorMessage = errors.join(' ');
                        }
                    }
                    alert(errorMessage);
                }
            });
        });

        $('#restock-form').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#restock-submit-btn');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            $.ajax({
                url: '{{ route('produk.restock') }}',
                type: 'POST',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            })
                .done(function (response) {
                    alert(typeof response === 'string' ? response : 'Stock updated successfully');
                    $('#modal-restock').modal('hide');
                    warehouseStockTable.ajax.reload();
                    if (typeof updateLowStockProductsCount === 'function') {
                        updateLowStockProductsCount();
                    }
                    if (typeof updateOutOfStockProductsCount === 'function') {
                        updateOutOfStockProductsCount();
                    }
                })
                .fail(function (xhr) {
                    var message = 'Unable to update stock.';
                    if (xhr.responseJSON) {
                        if (typeof xhr.responseJSON === 'string') {
                            message = xhr.responseJSON;
                        } else if (xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        } else if (xhr.responseJSON.errors) {
                            var errs = [];
                            for (var k in xhr.responseJSON.errors) {
                                errs = errs.concat(xhr.responseJSON.errors[k]);
                            }
                            if (errs.length) {
                                message = errs.join(' ');
                            }
                        }
                    }
                    alert(message);
                })
                .always(function () {
                    $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Update stock');
                });
        });

        $('#quick-add-category-form').on('submit', function (e) {
            e.preventDefault();
            var categoryName = $('#quick_category_name').val().trim();
            if (!categoryName) {
                alert('Please enter a category name');
                return;
            }
            $.ajax({
                url: '{{ route('category-pack-type.category.store') }}',
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    nama_kategori: categoryName,
                    for_main_store: 1
                },
                success: function (response) {
                    if (response && response.category) {
                        var newCategory = response.category;
                        var select = $('#id_kategori');
                        var exists = false;
                        select.find('option').each(function () {
                            if ($(this).val() == newCategory.id_kategori) {
                                exists = true;
                                return false;
                            }
                        });
                        if (!exists) {
                            select.append($('<option></option>').attr('value', newCategory.id_kategori).text(newCategory.nama_kategori));
                        }
                        select.val(newCategory.id_kategori);
                    }
                    $('#quick-add-category-modal').modal('hide');
                    $('#quick_category_name').val('');
                },
                error: function (xhr) {
                    var errorMsg = 'Unable to add category. ';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg += xhr.responseJSON.message;
                    }
                    alert(errorMsg);
                }
            });
        });

        $('#quick-add-supplier-form').on('submit', function (e) {
            e.preventDefault();
            var supplierData = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nama: $('#quick_supplier_name').val().trim(),
                telepon: $('#quick_supplier_telephone').val().trim(),
                email: $('#quick_supplier_email').val().trim(),
                alamat: $('#quick_supplier_address').val().trim(),
                opening_balance: $('#quick_supplier_opening_balance').val() || '0'
            };
            if (!supplierData.nama || !supplierData.telepon) {
                alert('Please fill in all required fields (Name and Telephone)');
                return;
            }
            $.ajax({
                url: '{{ route('supplier.store') }}',
                type: 'POST',
                data: supplierData,
                success: function (response) {
                    var newSupplierId = (response && response.supplier) ? response.supplier.id_supplier : null;
                    if (newSupplierId) {
                        $('#id_supplier').val(newSupplierId);
                    }
                    $('#quick-add-supplier-modal').modal('hide');
                    $('#quick_supplier_name').val('');
                    $('#quick_supplier_telephone').val('');
                    $('#quick_supplier_email').val('');
                    $('#quick_supplier_address').val('');
                    $('#quick_supplier_opening_balance').val('0');
                },
                error: function (xhr) {
                    var errorMsg = 'Unable to add supplier. ';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg += xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMsg += xhr.responseJSON.error;
                    }
                    alert(errorMsg);
                }
            });
        });
    });
</script>
@endpush
