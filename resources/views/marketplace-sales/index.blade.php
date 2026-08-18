@extends('layouts.master')

@section('title')
    Jumia & Kilimall sales
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Jumia & Kilimall sales</li>
@endsection

@push('css')
<style>
    .mss-wrap { max-width: 1200px; margin: 0 auto; }
    .mss-hero { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 22px; }
    .mss-hero h2 { margin: 0 0 6px 0; font-size: 26px; font-weight: 700; color: #0f172a; }
    .mss-hero p { margin: 0; color: #64748b; font-size: 14px; }
    .mss-btn { background: #0a1f57; color: #fff !important; border: none; border-radius: 10px; padding: 10px 20px; font-weight: 600; }
    .mss-btn:hover { background: #0f2f78; color: #fff !important; }
    .mss-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .mss-card { background: #fff; border-radius: 12px; padding: 16px 18px; border: 1px solid #e8ecf4; display: flex; align-items: center; gap: 14px; }
    .mss-card-icon { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; }
    .mss-c1 { background: #eff6ff; color: #2563eb; }
    .mss-c2 { background: #fffbeb; color: #d97706; }
    .mss-c3 { background: #ecfdf5; color: #059669; }
    .mss-c4 { background: #fef2f2; color: #dc2626; }
    .mss-val { font-size: 22px; font-weight: 700; color: #0f172a; }
    .mss-lbl { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
    .mss-panel { background: #fff; border-radius: 12px; border: 1px solid #e8ecf4; padding: 16px 18px; margin-bottom: 18px; }
    .mss-search { max-width: 320px; position: relative; }
    .mss-search .fa { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .mss-search input { width: 100%; padding: 9px 12px 9px 36px; border: 1px solid #e2e8f0; border-radius: 10px; }
    .mss-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; align-items: center; }
    .mss-chip { display: inline-block; padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; border: 1px solid #e2e8f0; color: #475569; background: #f8fafc; }
    .mss-chip:hover { background: #f1f5f9; color: #334155; text-decoration: none; }
    .mss-chip.active { background: #0a1f57; border-color: #0a1f57; color: #fff !important; }
    .mss-chip.mss-warn.active { background: #ea580c; border-color: #ea580c; }
    .mss-chip-label { font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-right: 8px; }
    .mss-table-wrap { background: #fff; border-radius: 12px; border: 1px solid #e8ecf4; overflow: hidden; }
    .mss-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .mss-table thead th { text-align: left; padding: 12px 14px; background: #f8fafc; color: #64748b; font-weight: 700; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid #e8ecf4; }
    .mss-table tbody td { padding: 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .mss-pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .mss-pill-jumia { background: #fff7ed; color: #c2410c; }
    .mss-pill-kilimall { background: #eef2ff; color: #4338ca; }
    .mss-pill-pending { background: #fffbeb; color: #b45309; }
    .mss-pill-delivered { background: #dcfce7; color: #166534; }
    .mss-pill-issue { background: #fee2e2; color: #b91c1c; }
    .mss-modal .modal-content { border-radius: 14px; border: none; }
    .mss-modal .modal-header { border-bottom: 1px solid #f1f5f9; }
    .mss-submit { width: 100%; background: #0a1f57; color: #fff !important; border: none; border-radius: 10px; padding: 12px; font-weight: 700; }
</style>
@endpush

@section('content')
@php
    $f = $filters;
    $qb = array_filter(['q' => $f['q'] ?: null, 'platform' => $f['platform'] ?: null]);
    $platformLabels = ['jumia' => 'Jumia', 'kilimall' => 'Kilimall'];
    $issueTypeLabels = [
        'damaged' => 'Damaged',
        'defect' => 'Defect / faulty',
        'not_as_described' => 'Not as described',
        'wrong_item' => 'Wrong item',
        'other' => 'Other',
    ];
@endphp

<div class="mss-wrap">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
    @endif
    @if(!empty($migrationMissing))
        <div class="alert alert-warning">Run <code>php artisan migrate</code> to enable Jumia &amp; Kilimall sale tracking.</div>
    @endif

    <div class="mss-hero">
        <div>
            <h2>Jumia & Kilimall sales</h2>
            <p>Record each sale, track delivery (pending → delivered), then log customer-reported damage or defects.</p>
            @if(empty($migrationMissing))
                <p style="margin-top: 10px; font-size: 13px; color: #0369a1;">
                    <i class="fa fa-info-circle"></i>
                    <strong>POS:</strong> On checkout, set <em>Sales Channel / Payment Mode</em> to <strong>Jumia</strong> or <strong>Kilimall</strong> — line items appear here automatically when the sale completes.
                    Returns and refunds are managed on <a href="{{ route('marketplace-returns.index') }}">Returns &amp; Refunds</a>.
                </p>
            @endif
        </div>
        @if(empty($migrationMissing) && $canModify)
            <button type="button" class="btn mss-btn" data-toggle="modal" data-target="#mss-log-modal"><i class="fa fa-plus"></i> Record sale</button>
        @endif
    </div>

    <div class="mss-cards">
        <div class="mss-card">
            <div class="mss-card-icon mss-c1"><i class="fa fa-shopping-bag"></i></div>
            <div><div class="mss-val">{{ $stats['total'] }}</div><div class="mss-lbl">Items sold</div></div>
        </div>
    </div>

    <form method="get" action="{{ route('marketplace-sales.index') }}" class="mss-panel">
        <div class="mss-search">
            <i class="fa fa-search"></i>
            <input type="text" name="q" value="{{ $f['q'] }}" placeholder="Search product or order ref...">
        </div>
        @foreach(['platform'] as $hiddenKey)
            @if($f[$hiddenKey] !== '')
                <input type="hidden" name="{{ $hiddenKey }}" value="{{ $f[$hiddenKey] }}">
            @endif
        @endforeach
        <div class="mss-chips">
            <span class="mss-chip-label">Platform</span>
            @php $pb = $qb; unset($pb['platform']); @endphp
            <a href="{{ route('marketplace-sales.index', array_filter($pb)) }}" class="mss-chip {{ $f['platform'] === '' ? 'active' : '' }}">All</a>
            @foreach(['jumia', 'kilimall'] as $pf)
                @php $pb = array_merge($qb, ['platform' => $pf]); @endphp
                <a href="{{ route('marketplace-sales.index', array_filter($pb)) }}" class="mss-chip mss-warn {{ $f['platform'] === $pf ? 'active' : '' }}">{{ $platformLabels[$pf] }}</a>
            @endforeach
        </div>
        <div style="margin-top: 12px;"><button type="submit" class="btn btn-default btn-sm">Apply search</button></div>
    </form>

    <div class="mss-table-wrap">
        <table class="mss-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Platform</th>
                    <th>Qty</th>
                    <th>Order ref</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item->created_at ? $item->created_at->format('Y-m-d') : '—' }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            @if($item->notes)
                                <div class="text-muted" style="font-size: 12px; margin-top: 4px;">{{ \Illuminate\Support\Str::limit($item->notes, 80) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="mss-pill {{ $item->platform === 'jumia' ? 'mss-pill-jumia' : 'mss-pill-kilimall' }}">{{ $platformLabels[$item->platform] ?? $item->platform }}</span>
                        </td>
                        <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ $item->order_reference ?: '—' }}</td>
                        <td>
                            @if($canModify)
                                @if($item->delivery_status === 'delivered' && !$item->issue_reported_at)
                                    <button type="button" class="btn btn-warning btn-sm mss-open-issue" data-id="{{ $item->id }}" data-toggle="modal" data-target="#mss-issue-modal">Report issue</button>
                                @endif
                                <a href="{{ route('marketplace-returns.index', ['from_sale' => $item->id]) }}" class="btn btn-default btn-sm">Returns &amp; refunds</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted" style="padding: 36px;">No sales match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($items, 'links'))
        <div style="margin-top: 16px; text-align: center;">{{ $items->links() }}</div>
    @endif
</div>

@if(empty($migrationMissing) && $canModify)
<div class="modal fade mss-modal" id="mss-log-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="{{ route('marketplace-sales.store') }}">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Record marketplace sale</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Product name <span class="text-danger">*</span></label>
                        <select name="id_produk" id="mss-product-id" class="form-control" required>
                            <option value="">Select</option>
                            @foreach(($products ?? collect()) as $p)
                                <option
                                    value="{{ $p->id_produk }}"
                                    data-name="{{ $p->nama_produk }}"
                                    data-stock="{{ (float) ($p->stok ?? 0) }}"
                                    {{ (string) old('id_produk') === (string) $p->id_produk ? 'selected' : '' }}
                                >
                                    {{ $p->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>As listed on Jumia / Kilimall</label>
                        <input
                            type="text"
                            name="product_name"
                            id="mss-product-name"
                            class="form-control"
                            placeholder="As listed on Jumia / Kilimall"
                            value="{{ old('product_name') }}"
                        >
                        <div class="text-muted" style="font-size: 12px; margin-top: 6px;">
                            Optional. If blank, we use the internal catalog name.
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Platform <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control" required>
                                    <option value="">Select</option>
                                    <option value="jumia" {{ old('platform') === 'jumia' ? 'selected' : '' }}>Jumia</option>
                                    <option value="kilimall" {{ old('platform') === 'kilimall' ? 'selected' : '' }}>Kilimall</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="mss-quantity" class="form-control" required min="0.001" step="any" value="{{ old('quantity', '1') }}">
                                <div class="text-muted" style="font-size: 12px; margin-top: 6px;">Packs (same as inventory stock). Recording a sale deducts this from stock.</div>
                                <div class="text-muted" id="mss-stock-help" style="font-size: 12px; margin-top: 4px;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Marketplace order reference</label>
                        <input type="text" name="order_reference" class="form-control" placeholder="Order ID from platform" value="{{ old('order_reference') }}">
                    </div>
                    <div class="form-group">
                        <label>Internal notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional">{{ old('notes') }}</textarea>
                    </div>
                    <p class="text-muted" style="font-size: 12px;">Delivery starts as <strong>Pending</strong>. When the customer receives the item, use <strong>Mark delivered</strong>.</p>
                    <button type="submit" class="btn mss-submit">Save sale</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade mss-modal" id="mss-issue-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="#" id="mss-issue-form">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Customer-reported problem</h4>
                </div>
                <div class="modal-body">
                    @if(session('open_issue_modal') && !$errors->getBag('issue')->isEmpty())
                        <div class="alert alert-danger">{{ $errors->getBag('issue')->first() }}</div>
                    @endif
                    <p class="text-muted" style="font-size: 13px;">Use after the item is <strong>delivered</strong>. This records what the customer said (damaged, defect, etc.). For refunds, continue on <strong>Returns &amp; refunds</strong>.</p>
                    <div class="form-group">
                        <label>Type <span class="text-danger">*</span></label>
                        <select name="issue_type" class="form-control" required>
                            <option value="">Select</option>
                            <option value="damaged" {{ old('issue_type') === 'damaged' ? 'selected' : '' }}>Damaged (shipping / packaging)</option>
                            <option value="defect" {{ old('issue_type') === 'defect' ? 'selected' : '' }}>Defect / faulty product</option>
                            <option value="not_as_described" {{ old('issue_type') === 'not_as_described' ? 'selected' : '' }}>Not as described</option>
                            <option value="wrong_item" {{ old('issue_type') === 'wrong_item' ? 'selected' : '' }}>Wrong item</option>
                            <option value="other" {{ old('issue_type') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Details</label>
                        <textarea name="issue_notes" class="form-control" rows="3" placeholder="What the customer reported...">{{ old('issue_notes') }}</textarea>
                    </div>
                    <button type="submit" class="btn mss-submit">Save issue</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        var base = @json(url('/marketplace-sales'));
        $('#mss-issue-modal').on('show.bs.modal', function (e) {
            var id = $(e.relatedTarget).data('id');
            if (id) {
                $('#mss-issue-form').attr('action', base + '/' + id + '/issue');
            }
        });
        @if($errors->any() && old('_token') && !session('open_issue_modal'))
            $('#mss-log-modal').modal('show');
        @endif
        @if(session('open_issue_modal'))
            $('#mss-issue-form').attr('action', base + '/' + {{ (int) session('open_issue_modal') }} + '/issue');
            $('#mss-issue-modal').modal('show');
        @endif

        // Prefill "As listed..." from the selected internal product (but don't overwrite user edits).
        $('#mss-product-id').on('change', function () {
            var selectedName = $(this).find(':selected').data('name') || '';
            var stock = parseFloat($(this).find(':selected').data('stock') || 0);
            var current = ($('#mss-product-name').val() || '').trim();
            if (current === '' && selectedName !== '') {
                $('#mss-product-name').val(selectedName);
            }
            if (stock > 0) {
                $('#mss-quantity').attr('max', stock.toString());
                $('#mss-stock-help').text('Available shop stock: ' + stock + ' pack(s).');
            } else {
                $('#mss-quantity').removeAttr('max');
                $('#mss-stock-help').text('');
            }
        });

        // When reopening modal, if "As listed..." is empty, fill it.
        $('#mss-log-modal').on('shown.bs.modal', function () {
            var selectedName = $('#mss-product-id').find(':selected').data('name') || '';
            var stock = parseFloat($('#mss-product-id').find(':selected').data('stock') || 0);
            var current = ($('#mss-product-name').val() || '').trim();
            if (current === '' && selectedName !== '') {
                $('#mss-product-name').val(selectedName);
            }
            if (stock > 0) {
                $('#mss-quantity').attr('max', stock.toString());
                $('#mss-stock-help').text('Available shop stock: ' + stock + ' pack(s).');
            } else {
                $('#mss-quantity').removeAttr('max');
                $('#mss-stock-help').text('');
            }
        });
    })();
</script>
@endpush
