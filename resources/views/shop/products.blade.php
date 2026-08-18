@extends('layouts.master')

@section('title')
    Shop Products
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('shop.index') }}">Shops</a></li>
    <li class="active">Products for {{ $shop->shop_name }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-home"></i> {{ $shop->shop_name }} ({{ $shop->shop_code }})</h3>
                <div class="box-tools">
                    <a href="{{ route('shop.index') }}" class="btn btn-default btn-flat">
                        <i class="fa fa-arrow-left"></i> Back to Shops
                    </a>
                </div>
            </div>
            <div class="box-body table-responsive">
                <table id="products-table" class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Item Code</th>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Stock</th>
                            <th width="20%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="modal-history" tabindex="-1" role="dialog" aria-labelledby="modal-history-label">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modal-history-label">Product History</h4>
            </div>
            <div class="modal-body">
                <div class="clearfix" style="margin-bottom: 15px;">
                    <div class="pull-left">
                        <strong id="history-product-name"></strong>
                    </div>
                    <div class="pull-right">
                        <a id="btn-history-print" href="#" class="btn btn-default btn-flat" target="_blank">
                            <i class="fa fa-print"></i> Print
                        </a>
                        @php($u = auth()->user())
                        @if($u && ($u->hasRole('admin') || $u->isSuperAdmin()))
                        <a id="btn-history-create-po" href="#" class="btn btn-success btn-flat">
                            <i class="fa fa-plus"></i> Create PO
                        </a>
                        @endif
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Previous Stock</th>
                                <th>Change</th>
                                <th>Current Stock</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="history-table-body">
                            <tr>
                                <td colspan="6" class="text-center text-muted">Select a product to view history.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const historyUrlTemplate = "{{ route('shop.products.history', [$shop->id, 'PRODUCT_ID_PLACEHOLDER']) }}";
    const historyPrintUrlTemplate = "{{ route('shop.products.history.print', [$shop->id, 'PRODUCT_ID_PLACEHOLDER']) }}";

    $(function () {
        $('#products-table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('shop.products.data', $shop->id) }}',
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'item_code', name: 'item_code' },
                { data: 'kode_produk', name: 'kode_produk' },
                { data: 'nama_produk', name: 'nama_produk' },
                { data: 'harga_beli', name: 'harga_beli', className: 'text-right' },
                { data: 'harga_jual', name: 'harga_jual', className: 'text-right' },
                { data: 'stok', name: 'stok', className: 'text-right' },
                { data: 'aksi', name: 'aksi', searchable: false, sortable: false },
            ],
        });
    });

    function viewHistory(productId) {
        const url = historyUrlTemplate.replace('PRODUCT_ID_PLACEHOLDER', productId);
        const printUrl = historyPrintUrlTemplate.replace('PRODUCT_ID_PLACEHOLDER', productId);

        $('#history-table-body').html('<tr><td colspan="6" class="text-center text-muted">Loading history...</td></tr>');
        $('#history-product-name').text('Loading...');
        $('#btn-history-print').attr('href', printUrl);
        $('#btn-history-create-po').attr('href', '{{ route('purchase-orders.create') }}?product_id=' + productId);

        $.get(url)
            .done(function(response) {
                console.log('History response:', response);
                
                $('#history-product-name').text(response.product.name || 'Product');

                if (!response.history || response.history.length === 0) {
                    $('#history-table-body').html('<tr><td colspan="6" class="text-center text-muted">No history recorded for this product yet.</td></tr>');
                } else {
                    let rows = '';
                    response.history.forEach(function(entry) {
                        const changeSign = entry.restock_amount >= 0 ? '+' : '';
                        rows += '<tr>' +
                            '<td>' + (entry.created_at || '-') + '</td>' +
                            '<td><span class="label label-info">' + (entry.type || 'Unknown') + '</span></td>' +
                            '<td class="text-right">' + (entry.previous_stock || 0) + '</td>' +
                            '<td class="text-right"><strong>' + changeSign + (entry.restock_amount || 0) + '</strong></td>' +
                            '<td class="text-right"><strong>' + (entry.current_stock || 0) + '</strong></td>' +
                            '<td>' + (entry.notes || '-') + '</td>' +
                            '</tr>';
                    });
                    $('#history-table-body').html(rows);
                }

                $('#modal-history').modal('show');
            })
            .fail(function(xhr, status, error) {
                console.error('History load error:', xhr, status, error);
                let errorMsg = 'Unable to load product history.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Product not found.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Server error. Please try again.';
                }
                alert(errorMsg);
                $('#modal-history').modal('hide');
            });
    }
</script>
@endpush













