@extends('layouts.master')

@section('title')
    Move stock (store & shop)
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('warehouse.index') }}">Store</a></li>
    <li class="active">Move stock</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-10">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-exchange"></i> Move stock — {{ $warehouse->shop_name }} (store)</h3>
                <div class="box-tools">
                    <a href="{{ route('warehouse.index') }}" class="btn btn-default btn-flat"><i class="fa fa-arrow-left"></i> Back</a>
                </div>
            </div>
            <form id="form-warehouse-transfer" class="form-horizontal">
                @csrf
                <div class="box-body">
                    <div class="form-group">
                        <label class="col-sm-3 control-label">Direction</label>
                        <div class="col-sm-8">
                            <label class="radio-inline">
                                <input type="radio" name="direction" value="to_shop" checked> Store → shop
                            </label>
                            <label class="radio-inline">
                                <input type="radio" name="direction" value="to_store"> Shop → store
                            </label>
                        </div>
                    </div>
                    <div class="form-group" id="wrap-target-shop">
                        <label class="col-sm-3 control-label">To shop</label>
                        <div class="col-sm-8">
                            <select name="target_shop_id" id="target_shop_id" class="form-control">
                                <option value="">Select shop</option>
                                @foreach($retailShops as $s)
                                    <option value="{{ $s->id }}">{{ $s->shop_name }} ({{ $s->shop_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group hide" id="wrap-source-shop">
                        <label class="col-sm-3 control-label">From shop</label>
                        <div class="col-sm-8">
                            <select name="source_shop_id" id="source_shop_id" class="form-control">
                                <option value="">Select shop</option>
                                @foreach($retailShops as $s)
                                    <option value="{{ $s->id }}">{{ $s->shop_name }} ({{ $s->shop_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-3 control-label">Product</label>
                        <div class="col-sm-8">
                            <select id="transfer_product" class="form-control" style="width: 100%;"></select>
                            <input type="hidden" name="id_produk" id="id_produk" value="">
                            <p class="help-block text-muted" id="product-stock-hint"></p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-3 control-label">Quantity</label>
                        <div class="col-sm-4">
                            <input type="number" name="quantity" id="quantity" class="form-control" step="0.0001" min="0.0001" required value="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-3 control-label">Notes</label>
                        <div class="col-sm-8">
                            <input type="text" name="notes" id="notes" class="form-control" maxlength="500" placeholder="Optional reference">
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-check"></i> Complete move</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const warehouseProductSearch = '{{ route('warehouse.products.search') }}';
    const retailProductSearch = '{{ route('warehouse.retail_products.search') }}';
    const prefillId = @json($prefillId ? (int) $prefillId : null);

    function currentDirection() {
        return $('input[name=direction]:checked').val();
    }

    function toggleDirectionUi() {
        const d = currentDirection();
        if (d === 'to_shop') {
            $('#wrap-target-shop').removeClass('hide');
            $('#wrap-source-shop').addClass('hide');
        } else {
            $('#wrap-target-shop').addClass('hide');
            $('#wrap-source-shop').removeClass('hide');
        }
        $('#transfer_product').val(null).trigger('change');
        $('#id_produk').val('');
        $('#product-stock-hint').text('');
    }

    function initProductSelect() {
        const $sel = $('#transfer_product');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.select2('destroy');
        }
        $sel.select2({
            placeholder: 'Search product…',
            allowClear: true,
            width: '100%',
            minimumInputLength: 1,
            ajax: {
                delay: 250,
                transport: function (params, success, failure) {
                    const d = currentDirection();
                    let url = warehouseProductSearch;
                    let data = { q: params.data.term };
                    if (d === 'to_store') {
                        const sid = $('#source_shop_id').val();
                        if (!sid) {
                            failure();
                            return;
                        }
                        url = retailProductSearch;
                        data.shop_id = sid;
                    }
                    $.get(url, data).done(success).fail(failure);
                },
                processResults: function (data) {
                    const rows = (data || []).map(function (p) {
                        const code = p.item_code || p.kode_produk || '';
                        return {
                            id: p.id_produk,
                            text: (code ? code + ' — ' : '') + p.nama_produk + ' (stock: ' + p.stok + ')',
                            stok: p.stok
                        };
                    });
                    return { results: rows };
                }
            }
        });
    }

    $(function () {
        $('input[name=direction]').on('change', function () {
            toggleDirectionUi();
            initProductSelect();
        });
        $('#source_shop_id').on('change', function () {
            $('#transfer_product').val(null).trigger('change');
            $('#id_produk').val('');
            $('#product-stock-hint').text('');
        });
        toggleDirectionUi();
        initProductSelect();

        if (prefillId) {
            $.get('{{ url('/produk') }}/' + prefillId)
                .done(function (p) {
                    if (!p || !p.id_produk) {
                        return;
                    }
                    $('#id_produk').val(prefillId);
                    const code = p.item_code || p.kode_produk || '';
                    const text = (code ? code + ' — ' : '') + p.nama_produk + ' (stock: ' + (p.stok != null ? p.stok : '') + ')';
                    const opt = new Option(text, String(prefillId), true, true);
                    $('#transfer_product').append(opt).trigger('change');
                });
        }

        $('#transfer_product').on('select2:select', function (e) {
            const d = e.params.data;
            $('#id_produk').val(d.id);
            $('#product-stock-hint').text('Available at source: ' + (d.stok != null ? d.stok : '—'));
        });
        $('#transfer_product').on('select2:clear', function () {
            $('#id_produk').val('');
            $('#product-stock-hint').text('');
        });

        $('#form-warehouse-transfer').on('submit', function (e) {
            e.preventDefault();
            const idProduk = $('#id_produk').val();
            if (!idProduk) {
                alert('Choose a product.');
                return;
            }
            const payload = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                direction: currentDirection(),
                id_produk: idProduk,
                quantity: $('#quantity').val(),
                notes: $('#notes').val()
            };
            if (payload.direction === 'to_shop') {
                payload.target_shop_id = $('#target_shop_id').val();
                if (!payload.target_shop_id) {
                    alert('Choose the shop that will receive the stock.');
                    return;
                }
            } else {
                payload.source_shop_id = $('#source_shop_id').val();
                if (!payload.source_shop_id) {
                    alert('Choose the shop you are moving stock from.');
                    return;
                }
            }
            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
            $.post('{{ route('warehouse.transfer.store') }}', payload)
                .done(function (res) {
                    const msg = (res && res.message) ? res.message : 'Move completed.';
                    alert(msg);
                    window.location.href = '{{ route('warehouse.index') }}';
                })
                .fail(function (xhr) {
                    let msg = 'Move failed.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                });
        });
    });
</script>
@endpush
