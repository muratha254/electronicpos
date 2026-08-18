@extends('layouts.master')

@section('title')
    Product Catalog
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Product Catalog</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Products — stock levels @if(!empty($catalogBranchName ?? null))<span class="text-muted">({{ $catalogBranchName }})</span>@else<span class="text-muted">(your branch session)</span>@endif</h3>
                @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasRole('admin')))
                    <div class="box-tools pull-right">
                        <label for="catalog-filter-shop" class="control-label" style="margin-right:8px;">Branch</label>
                        <select id="catalog-filter-shop" class="form-control input-sm" style="display:inline-block; width:auto; min-width:220px;">
                            <option value="">Session branch</option>
                            @foreach(\App\Models\Shop::orderBy('shop_name')->get() as $s)
                                <option value="{{ $s->id }}" {{ (string) session('current_shop_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->shop_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <p class="text-muted" style="clear:both; padding-top:8px;">Item name, stock, default selling price, and allowed min/max range where configured (read-only).</p>
            </div>
            <div class="box-body">
                <div class="form-inline" style="margin-bottom: 15px;">
                    <div class="input-group" style="max-width: 520px; width: 100%;">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" id="catalog-search" class="form-control" placeholder="Search by product name or SKU..." autocomplete="off">
                        <span class="input-group-btn">
                            <button type="button" id="catalog-search-btn" class="btn btn-primary btn-flat">
                                <i class="fa fa-search"></i> Search
                            </button>
                            <button type="button" id="catalog-search-clear" class="btn btn-default btn-flat" title="Clear search">
                                Clear
                            </button>
                        </span>
                    </div>
                </div>
            </div>
            <div class="box-body table-responsive" style="padding-top: 0; border-top: none;">
                <table class="table table-bordered table-striped" id="product-catalog-table" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Image</th>
                            <th>Item name</th>
                            <th>Current stock</th>
                            <th>Selling price</th>
                            @if(!empty($catalogHasMinPrice ?? false))
                            <th>Min price</th>
                            @endif
                            @if(!empty($catalogHasMaxPrice ?? false))
                            <th>Max price</th>
                            @endif
                            @if(!empty($canUpdateProductImage ?? false))
                            <th width="10%">Photo</th>
                            @endif
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('produk.image_modal')

<div class="modal fade" id="modal-product-image-preview" tabindex="-1" role="dialog" aria-labelledby="modal-product-image-preview-label">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modal-product-image-preview-label">Product image preview</h4>
            </div>
            <div class="modal-body text-center">
                <img id="product-image-preview-large" src="" alt="Product image" style="max-width: 100%; max-height: 70vh; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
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

        var catalogTable = $('#product-catalog-table').DataTable({
            processing: true,
            serverSide: true,
            deferRender: true,
            dom: 'lrtip',
            ajax: {
                url: '{{ route('produk.catalog.data') }}',
                data: function (d) {
                    @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasRole('admin')))
                    d.shop_id = $('#catalog-filter-shop').val();
                    @endif
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'product_image_thumb', name: 'product_image_thumb', orderable: false, searchable: false },
                { data: 'nama_produk', name: 'produk.nama_produk' },
                { data: 'stok_display', name: 'produk.stok', searchable: false, orderable: true },
                { data: 'selling_price', name: 'selling_price', searchable: false, orderable: false },
                @if(!empty($catalogHasMinPrice ?? false))
                { data: 'min_price_display', name: 'produk.min_selling_price', searchable: false, orderable: true },
                @endif
                @if(!empty($catalogHasMaxPrice ?? false))
                { data: 'max_price_display', name: 'produk.max_selling_price', searchable: false, orderable: true },
                @endif
                @if(!empty($canUpdateProductImage ?? false))
                { data: 'catalog_actions', name: 'catalog_actions', searchable: false, orderable: false },
                @endif
            ],
            order: [[2, 'asc']],
            pageLength: 25,
        });

        if (typeof setProductImageEditReload === 'function') {
            setProductImageEditReload(function () {
                catalogTable.ajax.reload(null, false);
            });
        }

        function runCatalogSearch() {
            catalogTable.search($('#catalog-search').val().trim()).draw();
        }

        $('#catalog-search-btn').on('click', runCatalogSearch);
        $('#catalog-search').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                runCatalogSearch();
            }
        });
        $('#catalog-search-clear').on('click', function () {
            $('#catalog-search').val('');
            catalogTable.search('').draw();
        });

        @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasRole('admin')))
        $('#catalog-filter-shop').on('change', function () {
            catalogTable.ajax.reload();
        });
        @endif
    });
</script>
@endpush
