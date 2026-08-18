@extends('layouts.master')

@section('title')
    Trace stock (store & shop)
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('warehouse.index') }}">Store</a></li>
    <li class="active">Trace</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-search"></i> Where is this item?</h3>
                <div class="box-tools">
                    <a href="{{ route('warehouse.index') }}" class="btn btn-default btn-flat"><i class="fa fa-arrow-left"></i> Store stock</a>
                </div>
            </div>
            <div class="box-body">
                <p class="text-muted">Search by item code, internal SKU, or product name. You will see the <strong>store</strong> and <strong>shop</strong> (and any other locations) that hold that line, with stock and history.</p>
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-sm-6">
                        <div class="input-group">
                            <input type="text" id="trace-q" class="form-control" placeholder="e.g. P42 or product name" autocomplete="off">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary btn-flat" id="btn-trace-search"><i class="fa fa-search"></i> Search</button>
                            </span>
                        </div>
                    </div>
                </div>
                <h4>Stock by location</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="table-locations">
                        <thead>
                            <tr>
                                <th>Location</th>
                                <th>Item code</th>
                                <th>Product</th>
                                <th class="text-right">Stock</th>
                                <th>Line history</th>
                                <th>All movements (SKU)</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-locations">
                            <tr><td colspan="6" class="text-center text-muted">Run a search.</td></tr>
                        </tbody>
                    </table>
                </div>

                <h4 style="margin-top: 25px;">Movements for exact item code / SKU</h4>
                <p class="text-muted small">Enter the exact <strong>item code</strong> (or internal SKU if no item code) to load history across <strong>store and shop</strong> for that catalogue key.</p>
                <div class="row" style="margin-bottom: 10px;">
                    <div class="col-sm-4">
                        <input type="text" id="trace-item-code" class="form-control" placeholder="Exact item code or kode_produk">
                    </div>
                    <div class="col-sm-2">
                        <button type="button" class="btn btn-default btn-flat" id="btn-load-movements"><i class="fa fa-history"></i> Load movements</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-movements" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>When</th>
                                <th>Location</th>
                                <th>Product</th>
                                <th>Type</th>
                                <th>Change</th>
                                <th>Prev</th>
                                <th>Current</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let movementsTable = null;

    function renderLocations(rows) {
        const $tb = $('#tbody-locations');
        $tb.empty();
        if (!rows || !rows.length) {
            $tb.append('<tr><td colspan="6" class="text-center text-muted">No rows.</td></tr>');
            return;
        }
        rows.forEach(function (r) {
            const key = r.trace_key || r.item_code || r.kode_produk || '';
            const $tr = $('<tr>');
            $tr.append($('<td>').text(r.shop_name || '—'));
            $tr.append($('<td>').text(r.item_code || r.kode_produk || '—'));
            $tr.append($('<td>').text(r.nama_produk || ''));
            $tr.append($('<td class="text-right">').text(r.stok != null ? r.stok : ''));
            const $hist = $('<a class="btn btn-xs btn-default" target="_blank"><i class="fa fa-history"></i></a>').attr('href', r.history_url);
            $tr.append($('<td>').append($hist));
            const $btn = $('<button type="button" class="btn btn-xs btn-info">').text('Load').data('key', key);
            $btn.addClass('btn-trace-key');
            $tr.append($('<td>').append($btn));
            $tb.append($tr);
        });
    }

    function runSearch() {
        const q = $('#trace-q').val().trim();
        if (q.length < 1) {
            alert('Type a search term.');
            return;
        }
        $.get('{{ route('warehouse.trace.locations') }}', { q: q })
            .done(function (res) {
                renderLocations(res.data || []);
            })
            .fail(function () {
                alert('Search failed.');
            });
    }

    function loadMovementsTable(key) {
        if (!key) {
            return;
        }
        $('#trace-item-code').val(key);
        if (movementsTable) {
            movementsTable.destroy();
            movementsTable = null;
        }
        $.get('{{ route('warehouse.trace.movements_json') }}', { item_code: key })
            .done(function (rows) {
                movementsTable = $('.table-movements').DataTable({
                    data: rows || [],
                    ordering: false,
                    pageLength: 25,
                    destroy: true,
                    columns: [
                        {
                            data: null,
                            orderable: false,
                            render: function (data, type, row, meta) {
                                return meta.row + 1;
                            }
                        },
                        {data: 'when'},
                        {data: 'location'},
                        {data: 'product'},
                        {data: 'type'},
                        {data: 'change'},
                        {data: 'previous_stock'},
                        {data: 'current_stock'},
                        {data: 'notes'}
                    ]
                });
            })
            .fail(function () {
                alert('Could not load movements.');
            });
    }

    $(function () {
        $('#btn-trace-search').on('click', runSearch);
        $('#trace-q').on('keypress', function (e) {
            if (e.which === 13) {
                runSearch();
            }
        });
        $(document).on('click', '.btn-trace-key', function () {
            loadMovementsTable($(this).data('key') || '');
        });
        $('#btn-load-movements').on('click', function () {
            loadMovementsTable($('#trace-item-code').val().trim());
        });
    });
</script>
@endpush
