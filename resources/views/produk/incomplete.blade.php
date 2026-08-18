@extends('layouts.master')

@section('title')
    Incomplete Products
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Incomplete Products</li>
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
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-warning text-warning"></i> Incomplete Products</h3>
                <div class="btn-group pull-right">
                    <button onclick="addForm('{{ route('produk.store') }}')" class="btn btn-success btn-flat"><i class="fa fa-plus-circle"></i> Add New Product</button>
                    <button onclick="deleteSelected('{{ route('produk.delete_selected') }}')" class="btn btn-danger btn-flat"><i class="fa fa-trash"></i> Delete</button>
                    <a href="{{ route('produk.index') }}" class="btn btn-info btn-flat"><i class="fa fa-list"></i> View All Products</a>
                </div>
            </div>
            <div class="box-body table-responsive">
                <form action="" method="post" class="form-produk">
                    @csrf
                    <table class="table table-stiped table-bordered table-hover">
                        <thead>
                            <th width="5%">
                                <input type="checkbox" name="select_all" id="select_all">
                            </th>
                            <th width="5%">#</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Shop</th>
                            <th>Supplier</th>
                            <th>Purchase Price</th>
                            <th>Selling Price</th>
                            <th>Re-Order Level</th>
                            <th>Stock</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </thead>
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>

@includeIf('produk.form')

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
        table = $('.table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('produk.incomplete.data') }}',
            },
            columns: [
                {data: 'select_all', searchable: false, sortable: false},
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'item_code'},
                {data: 'nama_produk'},
                {data: 'shop_name'},
                {data: 'supplier_name'},
                {data: 'harga_beli'},
                {data: 'harga_jual'},
                {data: 'reorder_level'},
                {data: 'stok'},
                {data: 'aksi', searchable: false, sortable: false},
            ],
            rowCallback: function(row, data) {
                if (parseFloat(data.stok_raw) <= 0) {
                    $(row).addClass('out-of-stock-row');
                }
            }
        });

        $('#modal-form').validator().on('submit', function (e) {
            if (! e.preventDefault()) {
                $.post($('#modal-form form').attr('action'), $('#modal-form form').serialize())
                    .done((response) => {
                        table.ajax.reload();
                        updateIncompleteCount();
                        if (typeof updateIncompleteProductsCount === 'function') {
                            updateIncompleteProductsCount();
                        }

                        if (isAddProductMode()) {
                            var successMessage = (response && response.message) ? response.message : 'Product saved. Add another below.';
                            resetAddProductForm();
                            showProductSaveSuccess(successMessage);
                        } else {
                            $('#modal-form').modal('hide');
                        }
                    })
                    .fail((errors) => {
                        alert('Unable to save data');
                        return;
                    });
            }
        });

        $('[name=select_all]').on('click', function () {
            $(':checkbox').prop('checked', this.checked);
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
        
        $('#modal-form [name=nama_produk]').focus();

        $.get(url)
            .done((response) => {
                $('#modal-form [name=nama_produk]').val(response.nama_produk);
                $('#item_code_display').show();
                $('#modal-form [name=item_code]').val(response.item_code);
                $('#modal-form [name=generic_name]').val(response.generic_name);
                $('#modal-form [name=id_kategori]').val(response.id_kategori);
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
                $('#modal-form [name=shop_id]').val(response.shop_id);
                $('#modal-form [name=id_supplier]').val(response.id_supplier);
                $('#modal-form [name=mop]').val(response.mop);
                $('#modal-form [name=harga_beli]').val(response.harga_beli);
                $('#modal-form [name=reorder]').val(response.reorder);
                $('#modal-form [name=stok]').val(response.stok);
                $('#modal-form [name=date_in]').val(response.date_in);
                $('#modal-form [name=is_incomplete]').val(response.is_incomplete);
                setTimeout(function () {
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

    function deleteErrorMessage(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        if (typeof xhr.responseJSON === 'string') {
            return xhr.responseJSON;
        }
        return 'Unable to delete data';
    }

    function confirmForceDelete() {
        return confirm(
            'Force delete will permanently remove this product and any linked purchase records (purchases, PO lines, receipts).\n\nContinue?'
        );
    }

    function deleteData(url) {
        if (!confirm('Are you sure you want to delete this product?')) {
            return;
        }
        if (!confirmForceDelete()) {
            return;
        }
            $.post(url, {
                    '_token': $('[name=csrf-token]').attr('content'),
                    '_method': 'delete',
                    force: 1
                })
                .done((response) => {
                    table.ajax.reload();
                    updateIncompleteCount();
                    if (typeof updateIncompleteProductsCount === 'function') {
                        updateIncompleteProductsCount();
                    }
                    if (response && response.message) {
                        alert(response.message);
                    }
                })
                .fail((xhr) => {
                    alert(deleteErrorMessage(xhr));
                });
    }

    function deleteSelected(url) {
        const checked = $('.form-produk input[name="id_produk[]"]:checked');
        if (checked.length < 1) {
            alert('Select the data to delete');
            return;
        }

        if (!confirm('Are you sure you want to delete the selected product(s)?')) {
            return;
        }
        if (!confirmForceDelete()) {
            return;
        }
            $.post(url, $('.form-produk').serialize() + '&force=1')
                .done((response) => {
                    table.ajax.reload();
                    updateIncompleteCount();
                    if (typeof updateIncompleteProductsCount === 'function') {
                        updateIncompleteProductsCount();
                    }
                    alert((response && response.message) ? response.message : 'Deleted successfully.');
                })
                .fail((xhr) => {
                    alert(deleteErrorMessage(xhr));
                });
    }

    function cetakBarcode(url) {
        if ($('input:checked').length < 1) {
            alert('Select the data to print');
            return;
        } else if ($('input:checked').length < 3) {
            alert('Select at least 3 data to print');
            return;
        }

        $('.form-produk')
            .attr('target', '_blank')
            .attr('action', url)
            .submit();
    }
</script>
@endpush
