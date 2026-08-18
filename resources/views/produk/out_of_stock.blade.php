@extends('layouts.master')

@section('title')
    Out of Stock Products
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Out of Stock Products</li>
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
                <h3 class="box-title"><i class="fa fa-exclamation-triangle text-danger"></i> Out of Stock Products</h3>
                <div class="btn-group pull-right">
                    <a href="{{ route('produk.index') }}" class="btn btn-info btn-flat"><i class="fa fa-list"></i> View All Products</a>
                    @php($u = auth()->user())
                    @if($u && ($u->hasRole('admin') || $u->isSuperAdmin()))
                    <a href="{{ route('purchase-orders.create') }}" class="btn btn-success btn-flat"><i class="fa fa-plus"></i> Create Purchase Order</a>
                    @endif
                </div>
            </div>
            <div class="box-body table-responsive">
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <div class="alert alert-danger">
                            <i class="fa fa-info-circle"></i> 
                            <strong>Note:</strong> This page shows all products with stock of 0 or less. Consider creating a purchase order to restock these items.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="pull-right">
                            <label for="filter-shop" style="margin-right: 10px; margin-top: 5px;">Filter by Shop:</label>
                            <select id="filter-shop" class="form-control" style="display: inline-block; width: auto; min-width: 200px;">
                                <option value="">-- All Shops --</option>
                                @foreach(\App\Models\Shop::orderBy('shop_name')->get() as $shop)
                                    <option value="{{ $shop->id }}" {{ session('current_shop_id') == $shop->id ? 'selected' : '' }}>
                                        {{ $shop->shop_name }} ({{ $shop->shop_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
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
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>Shop</th>
                            <th>Category</th>
                            <th>Supplier</th>
                            <th>Price/Pack</th>
                            <th>Purchase Price</th>
                            <th>Stock</th>
                            <th>Re-Order Level</th>
                            <th width="15%"><i class="fa fa-cog"></i></th>
                        </thead>
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>

@includeIf('produk.form')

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
                    <!-- History content will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    let table;

    $(function () {
        table = $('.table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('produk.out_of_stock.data') }}',
                data: function(d) {
                    d.shop_id = $('#filter-shop').val();
                }
            },
            columns: [
                {data: 'select_all', searchable: false, sortable: false},
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'item_code'},
                {data: 'nama_produk'},
                {data: 'shop'},
                {data: 'category_name'},
                {data: 'supplier_name'},
                {data: 'price_per_pack'},
                {data: 'harga_beli'},
                {data: 'stok'},
                {data: 'reorder'},
                {data: 'aksi', searchable: false, sortable: false},
            ],
            rowCallback: function(row, data) {
                if (parseFloat(data.stok_raw) <= 0) {
                    $(row).addClass('out-of-stock-row');
                }
            }
        });

        // Shop filter change handler
        $('#filter-shop').on('change', function() {
            table.ajax.reload();
        });

        $('[name=select_all]').on('click', function () {
            $(':checkbox').prop('checked', this.checked);
        });
    });

    function editForm(url) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Edit Product');

        $('#modal-form form')[0].reset();
        $('#modal-form form').attr('action', url);
        $('#modal-form [name=_method]').val('put');
        
        $('#item_code_display').show();
        $('#item_code').prop('readonly', true);
        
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
                $('#modal-form [name=harga_beli]').val(response.harga_beli);
                $('#modal-form [name=stok]').val(response.stok);
                $('#modal-form [name=reorder]').val(response.reorder);
                $('#modal-form [name=date_in]').val(response.date_in);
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

    function deleteData(url) {
        if (confirm('Are you sure you want to delete selected data?')) {
            $.post(url, {
                    '_token': $('[name=csrf-token]').attr('content'),
                    '_method': 'delete'
                })
                .done(() => {
                    table.ajax.reload();
                })
                .fail(() => {
                    alert('Unable to delete data');
                });
        }
    }

    function viewHistory(url) {
        $('#modal-history').modal('show');
        $('#history-loading').show();
        $('#history-content').hide();
        
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                // Populate history content
                $('#history-content').html('<pre>' + JSON.stringify(response, null, 2) + '</pre>');
                $('#history-loading').hide();
                $('#history-content').show();
            },
            error: function(xhr) {
                $('#history-loading').hide();
                $('#history-content').html('<div class="alert alert-danger">Unable to load product history.</div>').show();
            }
        });
    }

    $('#modal-form').validator().on('submit', function (e) {
        if (! e.preventDefault()) {
            $.ajax({
                url: $('#modal-form form').attr('action'),
                type: 'POST',
                data: $('#modal-form form').serialize(),
                success: function(response) {
                    $('#modal-form').modal('hide');
                    table.ajax.reload();
                    if (typeof updateOutOfStockProductsCount === 'function') {
                        updateOutOfStockProductsCount();
                    }
                    if (typeof updateLowStockProductsCount === 'function') {
                        updateLowStockProductsCount();
                    }
                },
                error: function(xhr) {
                    alert('Unable to save data');
                    return;
                }
            });
        }
    });
</script>
@endpush




