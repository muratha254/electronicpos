@extends('layouts.master')

@section('title')
    Product List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Product List</li>
@endsection

@push('css')
<style>
    .out-of-stock-row {
        background-color: #fff5f5 !important;
    }

    .out-of-stock-row td {
        color: #a94442 !important;
    }
</style>
@endpush

@section('content')
@php
    $produkShopId = session('current_shop_id') ?? \App\Models\Shop::defaultInventoryShopId();
@endphp
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="btn-group">
                    <button onclick="addForm('{{ route('produk.store') }}')" class="btn btn-primary btn-flat"><i class="fa fa-plus"></i> Add Product</button>
                    <button onclick="deleteSelected('{{ route('produk.delete_selected') }}')" class="btn btn-danger btn-flat"><i class="fa fa-trash"></i> Delete</button>
                    <button type="button" onclick="openMergeProductModal()" class="btn btn-warning btn-flat" title="Merge duplicate products"><i class="fa fa-code-fork"></i> Merge products</button>
                    <button onclick="cetakBarcode('{{ route('produk.cetak_barcode') }}')" class="btn btn-warning btn-flat"><i class="fa fa-barcode"></i> Print Barcode</button>
                    <button type="button" class="btn btn-success btn-flat" data-toggle="modal" data-target="#modal-import-produk" title="Import products from Excel into your shop"><i class="fa fa-file-excel-o"></i> Import Excel</button>
                    <a href="#" id="btn-export-product-list-pdf" class="btn btn-default btn-flat" title="Export product list PDF (qty in/sold/remaining and min/max prices)"><i class="fa fa-file-pdf-o text-danger"></i> Export product list (PDF)</a>
                    <a href="#" id="btn-export-stocktake-pdf" class="btn btn-default btn-flat" title="Export stock take PDF for your shop"><i class="fa fa-file-pdf-o text-danger"></i> Export stock take (PDF)</a>
                </div>
            </div>
            <div class="box-body table-responsive">
                @if(!empty($lowStockOnly))
                    <div class="alert alert-warning" style="margin-bottom: 15px;">
                        <i class="fa fa-cubes"></i>
                        Showing products where <strong>stock is at or below reorder level</strong> (reorder level must be greater than 0).
                        <a href="{{ route('produk.index') }}" class="alert-link">Show all products</a>
                    </div>
                @endif
                <div class="form-inline" style="margin-bottom: 15px;">
                    <div class="input-group" style="max-width: 520px; width: 100%;">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" id="inventory-search" class="form-control" placeholder="Search by product name or SKU..." autocomplete="off">
                        <span class="input-group-btn">
                            <button type="button" id="inventory-search-btn" class="btn btn-primary btn-flat">
                                <i class="fa fa-search"></i> Search
                            </button>
                            <button type="button" id="inventory-search-clear" class="btn btn-default btn-flat" title="Clear search">
                                Clear
                            </button>
                        </span>
                    </div>
                </div>
                <form action="" method="post" class="form-produk">
                    @csrf
                    <table class="table table-stiped table-bordered table-hover">
                        <thead>
                            <th width="5%">
                                <input type="checkbox" name="select_all" id="select_all">
                            </th>
                            <th width="5%">#</th>
                            <th width="6%">Image</th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            @if(!empty($canViewProductCost))
                            <th>Cost</th>
                            @endif
                            <th>Price</th>
                            <th>Max price</th>
                            <th>Item in</th>
                            <th>Item sold</th>
                            <th>Remaining</th>
                            <th>Status</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </thead>
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>

@includeIf('produk.form')
@includeIf('produk.image_modal')

<!-- Product Image Preview Modal -->
<div class="modal fade" id="modal-product-image-preview" tabindex="-1" role="dialog" aria-labelledby="modal-product-image-preview-label">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modal-product-image-preview-label">Product image preview</h4>
            </div>
            <div class="modal-body text-center">
                <img id="product-image-preview-large" src="" alt="Product image" style="max-width: 100%; max-height: 70vh; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
            </div>
        </div>
    </div>
</div>

<!-- Import products from Excel -->
<div class="modal fade" id="modal-import-produk" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-file-excel-o"></i> Import products from Excel</h4>
            </div>
            <form id="form-import-produk" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        Rows are added to <strong>your shop</strong>. The first row must be column headers (exact names like <code>product_name</code> or friendly labels such as <strong>Product Name</strong> — see <code>config/product_import.php</code>). A product name column is required. Categories and suppliers must already exist (names are matched case-insensitively). By default the <strong>first worksheet</strong> is read; enter a sheet name if your data is on another tab.
                    </div>
                    <div class="form-group">
                        <a href="{{ route('produk.import.template') }}" class="btn btn-default btn-sm btn-flat">
                            <i class="fa fa-download"></i> Download template (.xlsx)
                        </a>
                    </div>
                    <div class="form-group">
                        <label for="import-produk-sheet">Worksheet name <span class="text-muted">(optional)</span></label>
                        <input type="text" name="sheet_name" id="import-produk-sheet" class="form-control" placeholder="Leave empty to use the first sheet">
                        <small class="text-muted">Only for .xlsx / .xls with multiple tabs (e.g. <code>Products</code>).</small>
                    </div>
                    <div class="form-group">
                        <label for="import-produk-file">Spreadsheet file <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="import-produk-file" class="form-control" accept=".xlsx,.xls,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
                        <small class="text-muted">.xlsx, .xls, or .csv — max 10 MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-flat" id="import-produk-submit">
                        <i class="fa fa-upload"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Product History Modal -->
<div class="modal fade" id="modal-history" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Product History</h4>
            </div>
            <div class="modal-body">
                <div id="history-loading" style="text-align: center; padding: 20px;">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Loading history...</p>
                </div>
                <div id="history-content" style="display: none;">
                    <h4 id="history-product-name" style="margin-top: 0; margin-bottom: 15px;"></h4>
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Sale Type</th>
                                <th>Quantity</th>
                                <th>Previous Stock</th>
                                <th>Change</th>
                                <th>Current Stock</th>
                                <th>Remaining Quantity</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody id="history-table-body">
                        </tbody>
                    </table>
                </div>
                <div id="history-error" style="display: none; text-align: center; padding: 20px; color: red;">
                    <p>Unable to load product history.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Restock Modal -->
<div class="modal fade" id="modal-restock" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Update Stock</h4>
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
                        <label for="restock-qty">Additional Quantity <span class="text-danger">*</span></label>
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
                        <i class="fa fa-save"></i> Update Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Merge duplicate products -->
<div class="modal fade" id="modal-merge-produk" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-code-fork"></i> Merge products</h4>
            </div>
            <form id="form-merge-produk">
                @csrf
                <div class="modal-body">
                    <p class="text-muted">
                        Move sales, purchases, and stock from the <strong>duplicate</strong> into the product you want to <strong>keep</strong>, then remove the duplicate.
                    </p>
                    <div class="form-group">
                        <label>Product to remove (duplicate)</label>
                        <input type="hidden" name="source_id" id="merge-source-id">
                        <input type="text" class="form-control" id="merge-source-label" readonly placeholder="Select from product row or search below">
                        <div class="input-group" style="margin-top:8px;">
                            <input type="text" class="form-control" id="merge-source-search" placeholder="Search duplicate by name or SKU...">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="merge-source-search-btn"><i class="fa fa-search"></i></button>
                            </span>
                        </div>
                        <select class="form-control" id="merge-source-results" size="4" style="margin-top:6px; display:none;"></select>
                    </div>
                    <div class="form-group">
                        <label>Product to keep</label>
                        <input type="hidden" name="target_id" id="merge-target-id">
                        <input type="text" class="form-control" id="merge-target-label" readonly placeholder="Search and select the product to keep">
                        <div class="input-group" style="margin-top:8px;">
                            <input type="text" class="form-control" id="merge-target-search" placeholder="Search keep product by name or SKU...">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="merge-target-search-btn"><i class="fa fa-search"></i></button>
                            </span>
                        </div>
                        <select class="form-control" id="merge-target-results" size="4" style="margin-top:6px; display:none;"></select>
                    </div>
                    <div class="alert alert-warning" style="margin-bottom:0;">
                        After merge, past receipts that used the duplicate name will show under the kept product.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-flat" id="merge-submit-btn"><i class="fa fa-code-fork"></i> Merge &amp; remove duplicate</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    let table;

    // Function to update incomplete products count in sidebar
    function updateIncompleteCount() {
        $.get('{{ route('produk.incomplete.count') }}')
            .done(function(response) {
                const count = response.count || 0;
                const container = $('#incomplete-count-container');
                const badge = $('#incomplete-count-badge');
                
                if (count > 0) {
                    if (badge.length) {
                        badge.text(count);
                    } else {
                        container.html('<small class="label label-warning" id="incomplete-count-badge">' + count + '</small>');
                    }
                } else {
                    container.empty();
                }
            })
            .fail(function() {
                // Silently fail - don't disrupt user experience
                console.log('Failed to update incomplete count');
            });
    }

    $(function () {
        $(document).on('click', '.js-product-image-preview', function (e) {
            e.preventDefault();
            var imageUrl = $(this).data('imageUrl') || '';
            var imageName = $(this).data('imageName') || 'Product image';
            if (!imageUrl) {
                return;
            }
            $('#modal-product-image-preview-label').text('Product image - ' + imageName);
            $('#product-image-preview-large').attr('src', imageUrl).attr('alt', imageName);
            $('#modal-product-image-preview').modal('show');
        });

        $('#btn-export-stocktake-pdf').on('click', function (e) {
            e.preventDefault();
            var shop = '{{ $produkShopId ?? '' }}';
            var low = {{ !empty($lowStockOnly) ? 1 : 0 }};
            var url = '{{ route('produk.export.stocktake-pdf') }}'
                + '?shop_id=' + encodeURIComponent(shop)
                + '&low_stock=' + low;
            window.open(url, '_blank');
        });

        $('#btn-export-product-list-pdf').on('click', function (e) {
            e.preventDefault();
            var shop = '{{ $produkShopId ?? '' }}';
            var low = {{ !empty($lowStockOnly) ? 1 : 0 }};
            var url = '{{ route('produk.export.product-list-pdf') }}'
                + '?shop_id=' + encodeURIComponent(shop)
                + '&low_stock=' + low;
            window.open(url, '_blank');
        });

        $('#form-import-produk').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#import-produk-submit');
            var fd = new FormData(this);
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Importing...');
            $.ajax({
                url: '{{ route('produk.import') }}',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function (response) {
                    if (response && response.success) {
                        var msg = response.message || 'Import finished.';
                        if (response.errors && response.errors.length) {
                            msg += '\n\nDetails (first rows):\n' + response.errors.slice(0, 15).join('\n');
                            if (response.errors.length > 15) {
                                msg += '\n...';
                            }
                        }
                        alert(msg);
                        $('#modal-import-produk').modal('hide');
                        $form[0].reset();
                        table.ajax.reload(null, false);
                    } else {
                        alert((response && response.message) ? response.message : 'Import failed.');
                    }
                },
                error: function (xhr) {
                    var msg = 'Import failed.';
                    var j = xhr.responseJSON;
                    if (j) {
                        if (j.message) {
                            msg = j.message;
                        }
                        if (j.errors && j.errors.file && j.errors.file[0]) {
                            msg = j.errors.file[0];
                        }
                    }
                    alert(msg);
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Import');
                }
            });
        });

        table = $('.table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            deferRender: true,
            dom: 'lrtip',
            pageLength: 25,
            autoWidth: false,
            ajax: {
                url: '{{ route('produk.data') }}',
                data: function(d) {
                    d.shop_id = '{{ $produkShopId ?? '' }}';
                    d.low_stock = {{ !empty($lowStockOnly) ? 1 : 0 }};
                }
            },
            columns: [
                {data: 'select_all', searchable: false, sortable: false},
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'product_image_thumb', name: 'product_image_thumb', searchable: false, orderable: false},
                {data: 'nama_produk', name: 'nama_produk'},
                {data: 'item_code', name: 'item_code', searchable: false},
                {data: 'category_name', name: 'category_name', searchable: false},
                @if(!empty($canViewProductCost))
                {data: 'unit_cost', name: 'unit_cost', searchable: false},
                @endif
                {data: 'selling_price', name: 'selling_price', searchable: false},
                {data: 'max_price_display', name: 'max_price_display', searchable: false},
                {data: 'item_in', name: 'item_in', searchable: false, orderable: false},
                {data: 'item_sold', name: 'item_sold', searchable: false, orderable: false},
                {data: 'remaining_stock', name: 'remaining_stock', searchable: false},
                {data: 'status', name: 'status', searchable: false},
                {data: 'aksi', searchable: false, sortable: false},
            ],
            rowCallback: function(row, data) {
                if (parseFloat(data.stok_raw) <= 0) {
                    $(row).addClass('out-of-stock-row');
                } else {
                    var ro = parseFloat(data.reorder_raw);
                    var st = parseFloat(data.stok_raw);
                    if (!isNaN(ro) && ro > 0 && !isNaN(st) && st <= ro) {
                        $(row).css('background-color', '#fffbf0');
                    }
                }
            }
        });

        if (typeof setProductImageEditReload === 'function') {
            setProductImageEditReload(function () {
                table.ajax.reload(null, false);
            });
        }

        $('#modal-form').validator();
        $('#modal-form').off('submit').on('submit', 'form', function (e) {
            if (e.isDefaultPrevented()) {
                return;
            }

            e.preventDefault();

            var $submitButton = $('#modal-form-submit');
            $submitButton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            var formElement = $('#modal-form form')[0];
            var formData = new FormData(formElement);

            $.ajax({
                    url: $('#modal-form form').attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        $submitButton.prop('disabled', false).html('<i class="fa fa-save"></i> Save');

                        if (response && typeof response === 'object' && response.redirect_url) {
                            window.location.href = response.redirect_url;
                            return;
                        }

                        table.ajax.reload();
                        updateIncompleteCount();
                        if (typeof updateIncompleteProductsCount === 'function') {
                            updateIncompleteProductsCount();
                        }
                        if (typeof updateLowStockProductsCount === 'function') {
                            updateLowStockProductsCount();
                        }
                        if (typeof updateOutOfStockProductsCount === 'function') {
                            updateOutOfStockProductsCount();
                        }

                        if (isAddProductMode()) {
                            var successMessage = (response && response.message) ? response.message : 'Product saved. Add another below.';
                            resetAddProductForm();
                            showProductSaveSuccess(successMessage);
                        } else {
                            $('#modal-form').modal('hide');
                        }
                    },
                    error: function(xhr) {
                        $submitButton.prop('disabled', false).html('<i class="fa fa-save"></i> Save');
                        let errorMessage = 'Unable to save product. Please try again.';
                        
                        // Try to get error message from response
                        if (xhr.responseJSON) {
                            // If responseJSON is a string, use it directly
                            if (typeof xhr.responseJSON === 'string') {
                                errorMessage = xhr.responseJSON;
                            } 
                            // If it's an object with message property
                            else if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            // If it's an object with errors array
                            else if (xhr.responseJSON.errors) {
                                let errors = [];
                                for (let field in xhr.responseJSON.errors) {
                                    errors = errors.concat(xhr.responseJSON.errors[field]);
                                }
                                errorMessage = errors.join(' ');
                            }
                            // If responseJSON itself is the message
                            else {
                                errorMessage = JSON.stringify(xhr.responseJSON);
                            }
                        } 
                        // Fallback to responseText if responseJSON is not available
                        else if (xhr.responseText) {
                            try {
                                let parsed = JSON.parse(xhr.responseText);
                                errorMessage = parsed.message || parsed;
                            } catch (e) {
                                // If it's not JSON, check if it's a plain text error message
                                if (xhr.responseText.trim().length > 0 && xhr.responseText.trim().length < 500) {
                                    errorMessage = xhr.responseText.trim();
                                }
                            }
                        }
                        
                        alert(errorMessage);
                        console.error('Error details:', xhr.responseText);
                    }
                });
        });

        $('[name=select_all]').on('click', function () {
            $(':checkbox').prop('checked', this.checked);
        });

        function runInventorySearch() {
            table.search($('#inventory-search').val().trim()).draw();
        }

        $('#inventory-search-btn').on('click', runInventorySearch);
        $('#inventory-search').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                runInventorySearch();
            }
        });
        $('#inventory-search-clear').on('click', function () {
            $('#inventory-search').val('');
            table.search('').draw();
        });
    });

    function addForm(url) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Add Product');
        $('#modal-form form').attr('action', url);
        $('#modal-form [name=_method]').val('post');
        resetAddProductForm();
    }

    function editForm(url) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Edit Product');

        $('#modal-form form')[0].reset();
        $('#modal-form form').attr('action', url);
        $('#modal-form [name=_method]').val('put');
        
        // Show item_code field for editing (read-only)
        $('#item_code_display').show();
        $('#item_code').prop('readonly', true);
        
        $('#invoice_number_group').hide();
        $('#modal-form [name=invoice_number]').val('');
        $('#modal-form [name=nama_produk]').focus();

        $.get(url)
            .done((response) => {
                $('#modal-form [name=shop_id]').val(response.shop_id);
                $('#modal-form [name=id_supplier]').val(response.id_supplier);
                $('#modal-form [name=mop]').val(response.mop);
                $('#item_code_display').show();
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
                $('#modal-form [name=min_selling_price]').data('autofilled', response.min_selling_price == null || response.min_selling_price === '' ? '1' : '0');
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
                var soldQty = parseFloat(response.sold_quantity_for_completion || 0);
                var isIncomplete = !!(response.is_incomplete == 1 || response.is_incomplete === true);
                toggleIncompleteStockNote(isIncomplete, soldQty);
                $('#product_image').val('');
                if (response.image_url) {
                    $('#product_image_preview').attr('src', response.image_url).show();
                    $('#product_image_clear').show();
                } else {
                    $('#product_image_preview').attr('src', '').hide();
                    $('#product_image_clear').hide();
                }
                
                // Trigger auto-calculation after values are set
                setTimeout(function() {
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
            .fail((errors) => {
                alert('Unable to display data');
                return;
            });
    }

    function toggleIncompleteStockNote(show, soldQty) {
        var $note = $('#incomplete-stock-note');
        if (!show) {
            $note.hide();
            return;
        }
        $note.show();
        $('#modal-form').data('completionSoldQty', soldQty);
        updateIncompleteStockNote();
    }

    function updateIncompleteStockNote() {
        var soldQty = parseFloat($('#modal-form').data('completionSoldQty') || 0);
        var enteredQty = parseFloat($('#modal-form [name=stok]').val() || 0);
        if (enteredQty < 0) {
            enteredQty = 0;
        }
        var finalQty = Math.max(0, enteredQty - soldQty);
        $('#incomplete-sold-qty').text(soldQty.toFixed(2));
        $('#incomplete-entered-qty').text(enteredQty.toFixed(2));
        $('#incomplete-final-qty').text(finalQty.toFixed(2));
    }

    function deleteData(url, sourceId, sourceName) {
        if (confirm('Delete this product?\n\nIf it was sold or purchased, those line items for this product will also be removed from history. Prefer Merge if you only want to combine duplicates.')) {
            $.post(url, {
                    '_token': $('[name=csrf-token]').attr('content'),
                    '_method': 'delete'
                })
                .done(() => {
                    table.ajax.reload();
                    updateIncompleteCount();
                })
                .fail((xhr) => {
                    var payload = xhr.responseJSON || {};
                    alert(payload.message || 'Unable to delete data');
                });
        }
    }

    function openMergeProductModal(sourceId, sourceName) {
        $('#merge-source-id').val(sourceId || '');
        $('#merge-source-label').val(sourceName ? (sourceName + (sourceId ? ' (#' + sourceId + ')' : '')) : '');
        $('#merge-target-id').val('');
        $('#merge-target-label').val('');
        $('#merge-source-search').val('');
        $('#merge-target-search').val('');
        $('#merge-source-results, #merge-target-results').hide().empty();
        $('#modal-merge-produk').modal('show');
        if (!sourceId) {
            $('#merge-source-search').focus();
        } else {
            $('#merge-target-search').focus();
        }
    }

    function runMergeSearch(which) {
        var $q = which === 'source' ? $('#merge-source-search') : $('#merge-target-search');
        var $results = which === 'source' ? $('#merge-source-results') : $('#merge-target-results');
        var exclude = which === 'target' ? ($('#merge-source-id').val() || '') : ($('#merge-target-id').val() || '');
        var term = $.trim($q.val() || '');
        if (!term) {
            alert('Type a product name or SKU to search.');
            return;
        }
        $results.prop('disabled', true).show().html('<option>Searching...</option>');
        $.get('{{ route('produk.merge.search') }}', {
            q: term,
            exclude_id: exclude,
            shop_id: '{{ $produkShopId ?? '' }}'
        })
            .done(function (rows) {
                $results.empty();
                if (!rows || !rows.length) {
                    $results.append($('<option></option>').text('No products found'));
                    return;
                }
                rows.forEach(function (row) {
                    var text = row.label + ' | stock ' + row.stok;
                    $results.append(
                        $('<option></option>')
                            .val(row.id_produk)
                            .text(text)
                            .attr('data-label', row.label)
                    );
                });
            })
            .fail(function () {
                $results.empty().append($('<option></option>').text('Search failed'));
            })
            .always(function () {
                $results.prop('disabled', false);
            });
    }

    $('#merge-source-search-btn').on('click', function () { runMergeSearch('source'); });
    $('#merge-target-search-btn').on('click', function () { runMergeSearch('target'); });
    $('#merge-source-search, #merge-target-search').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            runMergeSearch(this.id.indexOf('source') >= 0 ? 'source' : 'target');
        }
    });
    $('#merge-source-results').on('change', function () {
        var opt = $(this).find('option:selected');
        if (!opt.length || !opt.val()) return;
        $('#merge-source-id').val(opt.val());
        $('#merge-source-label').val(opt.data('label') || opt.text());
    });
    $('#merge-target-results').on('change', function () {
        var opt = $(this).find('option:selected');
        if (!opt.length || !opt.val()) return;
        $('#merge-target-id').val(opt.val());
        $('#merge-target-label').val(opt.data('label') || opt.text());
    });

    $('#form-merge-produk').on('submit', function (e) {
        e.preventDefault();
        var sourceId = $('#merge-source-id').val();
        var targetId = $('#merge-target-id').val();
        if (!sourceId || !targetId) {
            alert('Select both the duplicate to remove and the product to keep.');
            return;
        }
        if (String(sourceId) === String(targetId)) {
            alert('Choose two different products.');
            return;
        }
        if (!confirm('Merge the duplicate into the kept product and remove the duplicate? This cannot be undone.')) {
            return;
        }
        var $btn = $('#merge-submit-btn');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Merging...');
        $.post('{{ route('produk.merge') }}', {
            _token: $('meta[name="csrf-token"]').attr('content') || $('[name=csrf-token]').attr('content'),
            source_id: sourceId,
            target_id: targetId
        })
            .done(function (response) {
                $('#modal-merge-produk').modal('hide');
                alert((response && response.message) ? response.message : 'Products merged.');
                table.ajax.reload(null, false);
                if (typeof updateIncompleteCount === 'function') {
                    updateIncompleteCount();
                }
            })
            .fail(function (xhr) {
                var msg = 'Unable to merge products.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                alert(msg);
            })
            .always(function () {
                $btn.prop('disabled', false).html('<i class="fa fa-code-fork"></i> Merge &amp; remove duplicate');
            });
    });

    function deleteSelected(url) {
        if ($('input:checked').length > 1) {
            if (confirm('Are you sure you want to delete the selected data?')) {
                $.post(url, $('.form-produk').serialize())
                    .done(() => {
                        table.ajax.reload();
                    })
                    .fail((xhr) => {
                        alert(xhr.responseJSON?.message || 'Unable to delete data');
                    });
            }
        } else {
            alert('Select the data to delete');
        }
    }

    function cetakBarcode(url) {
        if ($('input:checked').length < 1) {
            alert('Select the data to print');
            return;
        } else if ($('input:checked').length < 3) {
            alert('Select at least 3 data to print');
            return;
        } else {
            $('.form-produk')
                .attr('target', '_blank')
                .attr('action', url)
                .submit();
        }
    }

     $(document).ready(function() {
      $("#datepicker").datepicker({
         dateFormat: "yy-mm-dd",  // Set the desired date format
         defaultDate: new Date(),  // Set the default date to today
         changeMonth: true,
         changeYear: true
      });
    });

    // Auto-calculate Price Per Unit when Price Per Pack or Units Per Pack changes
    function calculatePricePerUnit() {
        var pricePerPack = parseFloat($('#price_per_pack').val()) || 0;
        var unitsPerPack = parseFloat($('#units_per_pack').val()) || 1;
        
        console.log('Calculating price per unit:', { pricePerPack: pricePerPack, unitsPerPack: unitsPerPack });
        
        if (pricePerPack > 0 && unitsPerPack > 0) {
            var pricePerUnit = pricePerPack / unitsPerPack;
            $('#price_per_unit').val(pricePerUnit.toFixed(2));
            console.log('Price per unit calculated:', pricePerUnit.toFixed(2));
        } else {
            $('#price_per_unit').val('');
        }
    }

    function syncMinSellingPriceFromSellingPrice(force) {
        var $minField = $('#min_selling_price');
        var $priceField = $('#price_per_pack');
        if (!$minField.length || !$priceField.length) {
            return;
        }

        var currentMin = ($minField.val() || '').trim();
        var wasAutoFilled = String($minField.data('autofilled')) === '1';
        if (!force && currentMin !== '' && !wasAutoFilled) {
            return;
        }

        var sellingPrice = ($priceField.val() || '').trim();
        $minField.val(sellingPrice);
        $minField.data('autofilled', '1');
    }

    // Calculate stock info (total units)
    function calculateStockInfo() {
        var stockPacks = parseFloat($('#stok').val()) || 0;
        var unitsPerPack = parseFloat($('#units_per_pack').val()) || 1;
        
        if (stockPacks > 0 && unitsPerPack > 0) {
            var totalUnits = stockPacks * unitsPerPack;
            $('#stock-info').text('Total Units: ' + totalUnits.toLocaleString() + ' units (' + stockPacks + ' packs × ' + unitsPerPack + ' units/pack)');
        } else {
            $('#stock-info').text('');
        }
    }

    // Bind events for price calculation - use event delegation
    // This ensures events work even when modal is loaded dynamically
    $(document).on('input change keyup paste blur', '#modal-form #price_per_pack', function() {
        console.log('Price per pack changed:', $(this).val());
        calculatePricePerUnit();
        syncMinSellingPriceFromSellingPrice(false);
    });
    
    $(document).on('input change keyup paste blur', '#modal-form #units_per_pack', function() {
        console.log('Units per pack changed:', $(this).val());
        calculatePricePerUnit();
        calculateStockInfo();
    });
    
    $(document).on('input change keyup paste blur', '#modal-form #stok', function() {
        calculateStockInfo();
        if ($('#incomplete-stock-note').is(':visible')) {
            updateIncompleteStockNote();
        }
    });

    $(document).on('input change keyup paste blur', '#modal-form #min_selling_price', function() {
        var minVal = ($(this).val() || '').trim();
        if (minVal === '') {
            $(this).data('autofilled', '1');
            syncMinSellingPriceFromSellingPrice(true);
            return;
        }
        $(this).data('autofilled', '0');
    });
    
    // Calculate when modal is shown (for both new and edit forms)
    $(document).on('shown.bs.modal', '#modal-form', function() {
        console.log('Modal shown, calculating...');
        // Use longer timeout to ensure all values are set
        setTimeout(function() {
            console.log('Running calculation after modal shown');
            calculatePricePerUnit();
            calculateStockInfo();
            syncMinSellingPriceFromSellingPrice(false);
        }, 500);
    });
    
    // Also calculate when modal is about to be shown
    $(document).on('show.bs.modal', '#modal-form', function() {
        setTimeout(function() {
            calculatePricePerUnit();
            calculateStockInfo();
            syncMinSellingPriceFromSellingPrice(false);
        }, 100);
    });
    
    // Additional trigger: when form inputs are programmatically set (for edit mode)
    // Use a MutationObserver to detect when values change
    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'value') {
                    var target = $(mutation.target);
                    if (target.is('#price_per_pack, #units_per_pack')) {
                        console.log('Value changed via attribute:', target.attr('id'));
                        setTimeout(function() {
                            calculatePricePerUnit();
                        }, 50);
                    }
                }
            });
        });
        
        // Start observing when modal is shown
        $(document).on('shown.bs.modal', '#modal-form', function() {
            setTimeout(function() {
                var pricePerPackInput = document.getElementById('price_per_pack');
                var unitsPerPackInput = document.getElementById('units_per_pack');
                if (pricePerPackInput) {
                    observer.observe(pricePerPackInput, { attributes: true, attributeFilter: ['value'] });
                }
                if (unitsPerPackInput) {
                    observer.observe(unitsPerPackInput, { attributes: true, attributeFilter: ['value'] });
                }
            }, 200);
        });
    }
    
    // Manual trigger button for testing (can be removed later)
    // Add a test button to manually trigger calculation
    console.log('Price calculation script loaded');

    // Quick Add Category function
    function showQuickAddCategory() {
        $('#quick-add-category-modal').modal('show');
        $('#quick_category_name').val('').focus();
    }

    // Quick Add Supplier function
    function showQuickAddSupplier() {
        $('#quick-add-supplier-modal').modal('show');
        $('#quick_supplier_name').val('').focus();
        $('#quick_supplier_telephone').val('');
        $('#quick_supplier_email').val('');
        $('#quick_supplier_address').val('');
        $('#quick_supplier_opening_balance').val('0');
    }

    // Handle Quick Add Category form submission
    $('#quick-add-category-form').on('submit', function(e) {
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
            success: function(response) {
                // Get the newly created category from response
                if (response && response.category) {
                    var newCategory = response.category;
                    var select = $('#id_kategori');
                    
                    // Check if category already exists in dropdown
                    var exists = false;
                    select.find('option').each(function() {
                        if ($(this).val() == newCategory.id_kategori) {
                            exists = true;
                            return false;
                        }
                    });
                    
                    if (!exists) {
                        // Add new option and select it
                        select.append($('<option></option>')
                            .attr('value', newCategory.id_kategori)
                            .text(newCategory.nama_kategori));
                    }
                    select.val(newCategory.id_kategori);
                }
                
                $('#quick-add-category-modal').modal('hide');
                $('#quick_category_name').val('');
            },
            error: function(xhr) {
                var errorMsg = 'Unable to add category. ';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg += xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMsg += xhr.responseText;
                } else {
                    errorMsg += 'Category may already exist.';
                }
                alert(errorMsg);
            }
        });
    });

    // Handle Quick Add Supplier form submission
    $('#quick-add-supplier-form').on('submit', function(e) {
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
            success: function(response) {
                // Update supplier dropdown dynamically
                var select = $('#id_supplier');
                var newSupplierId = null;
                var newSupplierName = null;
                
                // Get supplier data from response
                if (response && response.supplier) {
                    newSupplierId = response.supplier.id_supplier;
                    newSupplierName = response.supplier.nama;
                } else if (response && typeof response === 'object' && response.id_supplier) {
                    // Fallback: if response structure is different
                    newSupplierId = response.id_supplier;
                    newSupplierName = response.nama || supplierData.nama;
                } else {
                    // If response doesn't have supplier data, use the name from form
                    newSupplierName = supplierData.nama;
                }
                
                // Check if supplier already exists in dropdown
                var exists = false;
                select.find('option').each(function() {
                    if ($(this).val() == newSupplierId) {
                        exists = true;
                        return false;
                    }
                });
                
                // Add new supplier option if it doesn't exist
                if (!exists && newSupplierId) {
                    var option = $('<option></option>')
                        .attr('value', newSupplierId)
                        .text(newSupplierName);
                    select.append(option);
                }
                
                // Select the newly added supplier
                if (newSupplierId) {
                    select.val(newSupplierId);
                } else {
                    // If no ID, try to find by name
                    select.find('option').each(function() {
                        if ($(this).text() === newSupplierName) {
                            select.val($(this).val());
                            return false;
                        }
                    });
                }
                
                // Close modal and reset form
                $('#quick-add-supplier-modal').modal('hide');
                $('#quick_supplier_name').val('');
                $('#quick_supplier_telephone').val('');
                $('#quick_supplier_email').val('');
                $('#quick_supplier_address').val('');
                $('#quick_supplier_opening_balance').val('0');
                
                // Show success message briefly
                var successMsg = $('<div class="alert alert-success alert-dismissible" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 250px;"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Success!</strong> Supplier "' + newSupplierName + '" added and selected.</div>');
                $('body').append(successMsg);
                setTimeout(function() {
                    successMsg.fadeOut(function() {
                        $(this).remove();
                    });
                }, 3000);
            },
            error: function(xhr) {
                var errorMsg = 'Unable to add supplier. ';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg += xhr.responseJSON.error;
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg += xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMsg += xhr.responseText;
                } else {
                    errorMsg += 'Please check all fields and try again.';
                }
                alert(errorMsg);
            }
        });
    });

    // View Product History function
    function viewHistory(url) {
        $('#modal-history').modal('show');
        $('#history-loading').show();
        $('#history-content').hide();
        $('#history-error').hide();
        
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                console.log('History response:', response);
                
                var product = response.product || {};
                var unitsPerPack = parseInt(product.units_per_pack || 1);
                
                $('#history-product-name').text(product.name || 'N/A');
                
                // Populate history table
                var tbody = $('#history-table-body');
                tbody.empty();
                
                if (response.history && response.history.length > 0) {
                    response.history.forEach(function(entry) {
                        var changeClass = (entry.change_amount || 0) >= 0 ? 'text-success' : 'text-danger';
                        var changeSign = (entry.change_amount || 0) >= 0 ? '+' : '';
                        var changeAmount = Math.abs(entry.change_amount || 0);
                        
                        // Format stock displays
                        var previousStockPacks = parseFloat(entry.previous_stock || 0);
                        var previousStockUnits = previousStockPacks * unitsPerPack;
                        var previousStockDisplay = previousStockPacks.toLocaleString() + ' packs';
                        if (unitsPerPack > 1) {
                            previousStockDisplay += ' (' + previousStockUnits.toLocaleString() + ' units)';
                        }
                        
                        var currentStockPacks = parseFloat(entry.current_stock || 0);
                        var currentStockUnits = currentStockPacks * unitsPerPack;
                        var currentStockDisplay = currentStockPacks.toLocaleString() + ' packs';
                        if (unitsPerPack > 1) {
                            currentStockDisplay += ' (' + currentStockUnits.toLocaleString() + ' units)';
                        }
                        
                        // Sale type display
                        var saleTypeDisplay = '-';
                        var saleTypeLabel = '';
                        var quantityDisplay = '-';
                        
                        if (entry.type === 'sale') {
                            if (entry.sale_type === 'loose') {
                                saleTypeLabel = '<span class="label label-warning">Loose</span>';
                                quantityDisplay = entry.quantity + ' units';
                            } else {
                                saleTypeLabel = '<span class="label label-success">Pack</span>';
                                quantityDisplay = entry.quantity + ' pack(s)';
                                if (unitsPerPack > 1) {
                                    quantityDisplay += ' (' + (entry.quantity * unitsPerPack) + ' units)';
                                }
                            }
                            saleTypeDisplay = saleTypeLabel;
                        } else {
                            saleTypeDisplay = '<span class="label label-info">Stock Change</span>';
                        }
                        
                        // Change amount display
                        var changeDisplay = changeSign + changeAmount.toLocaleString();
                        if (entry.type === 'sale') {
                            if (entry.sale_type === 'loose') {
                                // For loose sales, show exact fractional packs deducted
                                var packsDeducted = entry.quantity / unitsPerPack; // Use exact fractional packs
                                changeDisplay = '-' + packsDeducted.toFixed(3) + ' packs';
                                if (entry.quantity > 0) {
                                    changeDisplay += ' (' + entry.quantity + ' units)';
                                }
                            } else {
                                changeDisplay = '-' + changeAmount.toLocaleString() + ' pack(s)';
                                if (unitsPerPack > 1 && changeAmount > 0) {
                                    changeDisplay += ' (' + (changeAmount * unitsPerPack) + ' units)';
                                }
                            }
                        } else {
                            changeDisplay = changeSign + changeAmount.toLocaleString() + ' packs';
                            if (unitsPerPack > 1 && changeAmount > 0) {
                                changeDisplay += ' (' + (changeAmount * unitsPerPack) + ' units)';
                            }
                        }
                        
                        var row = '<tr>' +
                            '<td>' + (entry.created_at || '-') + '</td>' +
                            '<td><span class="label label-' + (entry.type === 'sale' ? 'primary' : 'info') + '">' + (entry.change_type || entry.type || '-') + '</span></td>' +
                            '<td>' + saleTypeDisplay + '</td>' +
                            '<td>' + quantityDisplay + '</td>' +
                            '<td>' + previousStockDisplay + '</td>' +
                            '<td class="' + changeClass + '"><strong>' + changeDisplay + '</strong></td>' +
                            '<td><strong>' + currentStockDisplay + '</strong></td>' +
                            '<td>' + currentStockDisplay + '</td>' +
                            '<td>' + (entry.notes || entry.receipt_no || '-') + '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="9" style="text-align: center;">No history available</td></tr>');
                }
                
                $('#history-loading').hide();
                $('#history-content').show();
            },
            error: function(xhr, status, error) {
                console.error('Error loading history:', {xhr: xhr, status: status, error: error});
                console.error('Response:', xhr.responseText);
                $('#history-loading').hide();
                $('#history-error').show();
                $('#history-error p').text('Unable to load product history. Error: ' + (xhr.responseJSON?.error || error || 'Unknown error'));
            }
        });
    }

    function showRestockForm(productId, productName) {
        $('#restock-form')[0].reset();
        $('#restock-id-produk').val(productId);
        $('#restock-product-name').val(productName || 'Product');
        $('#restock-date').val('{{ date('Y-m-d') }}');
        $('#modal-restock').modal('show');
        setTimeout(function() {
            $('#restock-qty').focus();
        }, 200);
    }

    $('#restock-form').on('submit', function(e) {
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
        .done(function(response) {
            alert(typeof response === 'string' ? response : 'Stock updated successfully');
            $('#modal-restock').modal('hide');
            table.ajax.reload();
            if (typeof updateLowStockProductsCount === 'function') {
                updateLowStockProductsCount();
            }
            if (typeof updateOutOfStockProductsCount === 'function') {
                updateOutOfStockProductsCount();
            }
        })
        .fail(function(xhr) {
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
        .always(function() {
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Update Stock');
        });
    });
</script>
@endpush