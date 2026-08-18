@extends('layouts.master')

@section('title')
    Returns & Refunds
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Returns & Refunds</li>
@endsection

@push('css')
<style>
    .mrt-wrap { max-width: 1200px; margin: 0 auto; }
    .mrt-hero {
        display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between;
        gap: 16px; margin-bottom: 22px;
    }
    .mrt-hero h2 { margin: 0 0 6px 0; font-size: 26px; font-weight: 700; color: #0f172a; }
    .mrt-hero p { margin: 0; color: #64748b; font-size: 14px; }
    .mrt-btn-log {
        background: #0a1f57; color: #fff !important; border: none; border-radius: 10px;
        padding: 10px 20px; font-weight: 600; font-size: 14px;
        box-shadow: 0 4px 14px rgba(10, 31, 87, 0.25);
    }
    .mrt-btn-log:hover { background: #0f2f78; color: #fff !important; }
    .mrt-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .mrt-card {
        background: #fff; border-radius: 12px; padding: 16px 18px;
        border: 1px solid #e8ecf4; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        display: flex; align-items: center; gap: 14px;
    }
    .mrt-card-icon {
        width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 18px; flex-shrink: 0;
    }
    .mrt-card-icon.mrt-c1 { background: #eff6ff; color: #2563eb; }
    .mrt-card-icon.mrt-c2 { background: #fffbeb; color: #d97706; }
    .mrt-card-icon.mrt-c3 { background: #fef2f2; color: #dc2626; }
    .mrt-card-icon.mrt-c4 { background: #ecfdf5; color: #059669; }
    .mrt-card-val { font-size: 22px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .mrt-card-lbl { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: .04em; margin-top: 2px; }
    .mrt-panel {
        background: #fff; border-radius: 12px; border: 1px solid #e8ecf4;
        padding: 16px 18px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .mrt-search { max-width: 320px; position: relative; }
    .mrt-search .fa { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .mrt-search input {
        width: 100%; padding: 9px 12px 9px 36px; border: 1px solid #e2e8f0; border-radius: 10px;
        font-size: 14px;
    }
    .mrt-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; align-items: center; }
    .mrt-chip {
        display: inline-block; padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 600;
        border: 1px solid #e2e8f0; color: #475569; background: #f8fafc;
    }
    .mrt-chip:hover { background: #f1f5f9; color: #334155; text-decoration: none; }
    .mrt-chip.active { background: #0a1f57; border-color: #0a1f57; color: #fff !important; }
    .mrt-chip.mrt-chip-warn.active { background: #ea580c; border-color: #ea580c; }
    .mrt-table-wrap { background: #fff; border-radius: 12px; border: 1px solid #e8ecf4; overflow: hidden; }
    .mrt-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .mrt-table thead th {
        text-align: left; padding: 12px 14px; background: #f8fafc; color: #64748b;
        font-weight: 700; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; border-bottom: 1px solid #e8ecf4;
    }
    .mrt-table tbody td { padding: 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .mrt-table tbody tr:last-child td { border-bottom: none; }
    .mrt-product-title { font-weight: 600; color: #0f172a; }
    .mrt-product-note { font-size: 12px; color: #64748b; margin-top: 4px; max-width: 280px; line-height: 1.35; }
    .mrt-pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .mrt-pill-jumia { background: #fff7ed; color: #c2410c; }
    .mrt-pill-kilimall { background: #eef2ff; color: #4338ca; }
    .mrt-pill-direct { background: #f1f5f9; color: #475569; }
    .mrt-pill-pending { background: #e0f2fe; color: #0369a1; }
    .mrt-pill-approved { background: #dcfce7; color: #166534; }
    .mrt-pill-rejected { background: #fee2e2; color: #b91c1c; }
    .mrt-pill-refunded { background: #dbeafe; color: #1d4ed8; }
    .mrt-actions .btn { margin-right: 4px; margin-bottom: 4px; padding: 4px 10px; font-size: 12px; border-radius: 8px; }
    .mrt-btn-view-return { font-weight: 600; }
    #mrt-review-modal .table-review th { width: 36%; color: #64748b; font-weight: 600; }
    #mrt-review-modal .table-review td { color: #0f172a; }
    .mrt-modal .modal-content { border-radius: 14px; border: none; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18); }
    .mrt-modal .modal-header { border-bottom: 1px solid #f1f5f9; padding: 16px 20px; }
    .mrt-modal .modal-title { font-weight: 700; font-size: 18px; color: #0f172a; }
    .mrt-modal .modal-body { padding: 20px; }
    .mrt-modal .form-control { border-radius: 10px; border-color: #e2e8f0; }
    .mrt-modal .form-control:focus { border-color: #0a1f57; box-shadow: 0 0 0 2px rgba(10, 31, 87, 0.12); }
    .mrt-modal label { font-weight: 600; color: #334155; font-size: 13px; }
    .mrt-submit {
        width: 100%; background: #0a1f57; color: #fff !important; border: none; border-radius: 10px;
        padding: 12px; font-weight: 700; margin-top: 8px;
    }
    .mrt-submit:hover { background: #0f2f78; color: #fff !important; }
    .mrt-chip-row-label { font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-right: 8px; }
</style>
@endpush

@section('content')
@php
    $f = $filters;
    $queryBase = array_filter(['q' => $f['q'] ?: null, 'platform' => $f['platform'] ?: null, 'status' => $f['status'] ?: null]);
    $platformLabels = [
        'direct_sale' => 'Direct Sale',
        'jumia' => 'Jumia',
        'kilimall' => 'Kilimall',
    ];
    $reasonLabels = [
        'damaged_item' => 'Damaged Item',
        'wrong_item' => 'Wrong Item',
        'not_as_described' => 'Not as Described',
        'customer_changed_mind' => 'Customer Changed Mind',
        'other' => 'Other',
    ];
@endphp

<div class="mrt-wrap">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
    @endif
    @if(!empty($migrationMissing))
        <div class="alert alert-warning">Run <code>php artisan migrate</code> to enable marketplace returns.</div>
    @endif

    @if(empty($migrationMissing))
        <div class="alert alert-info alert-dismissible" style="border-radius: 12px; border: 1px solid #bae6fd; background: #f0f9ff; color: #0c4a6e;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            <strong>Log Return:</strong> enter your <strong>receipt number</strong> or <strong>marketplace reference</strong> to load the sale lines, choose quantities and reasons.
            <strong>Restock</strong> (not as described / customer changed mind / wrong item / other) adds stock back and reduces the sale line by the returned value once approved.
            <strong>No restock</strong> (damaged item only) reduces the sale line but does not add stock back.
            <strong>Approval:</strong> only an <strong>administrator</strong> can approve or reject; cashiers can log returns only.
            @if(auth()->user() && (auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin()))
                See <a href="{{ route('penjualan.index') }}" class="alert-link" style="font-weight: 700;">Sales history</a>.
            @else
                See <a href="{{ route('penjualan.my-sales-today') }}" class="alert-link" style="font-weight: 700;">My sales today</a>.
            @endif
        </div>
    @endif

    <div class="mrt-hero">
        <div>
            <h2>Returns & Refunds</h2>
            <p>Log and process returns and refunds. For new POS marketplace orders, use <a href="{{ route('marketplace-sales.index') }}">Jumia &amp; Kilimall sales</a>.</p>
        </div>
        @if(empty($migrationMissing))
            <button type="button" class="btn mrt-btn-log" data-toggle="modal" data-target="#mrt-log-modal">
                <i class="fa fa-plus"></i> Log Return
            </button>
        @endif
    </div>

    <div class="mrt-cards">
        <div class="mrt-card">
            <div class="mrt-card-icon mrt-c1"><i class="fa fa-undo"></i></div>
            <div>
                <div class="mrt-card-val">{{ $stats['total'] }}</div>
                <div class="mrt-card-lbl">Total Returns</div>
            </div>
        </div>
        <div class="mrt-card">
            <div class="mrt-card-icon mrt-c2"><i class="fa fa-exclamation-triangle"></i></div>
            <div>
                <div class="mrt-card-val">{{ $stats['pending'] }}</div>
                <div class="mrt-card-lbl">Pending</div>
            </div>
        </div>
        <div class="mrt-card">
            <div class="mrt-card-icon mrt-c3"><i class="fa fa-times-circle"></i></div>
            <div>
                <div class="mrt-card-val">{{ $stats['damaged'] }}</div>
                <div class="mrt-card-lbl">Damaged Items</div>
            </div>
        </div>
        <div class="mrt-card">
            <div class="mrt-card-icon mrt-c4"><i class="fa fa-check-circle"></i></div>
            <div>
                <div class="mrt-card-val">KSh {{ format_uang($stats['total_refunded'] ?? 0) }}</div>
                <div class="mrt-card-lbl">Total Refunded</div>
            </div>
        </div>
    </div>

    <form method="get" action="{{ route('marketplace-returns.index') }}" class="mrt-panel">
        <div class="mrt-search">
            <i class="fa fa-search"></i>
            <input type="text" name="q" value="{{ $f['q'] }}" placeholder="Search returns..." autocomplete="off">
        </div>
        @if($f['platform'] !== '')<input type="hidden" name="platform" value="{{ $f['platform'] }}">@endif
        @if($f['status'] !== '')<input type="hidden" name="status" value="{{ $f['status'] }}">@endif
        <div class="mrt-chips">
            <span class="mrt-chip-row-label">Platform</span>
            @php $pb = $queryBase; unset($pb['platform']); @endphp
            <a href="{{ route('marketplace-returns.index', $pb) }}" class="mrt-chip {{ $f['platform'] === '' ? 'active' : '' }}">All</a>
            @foreach(['direct_sale', 'jumia', 'kilimall'] as $pf)
                @php
                    $pb = array_merge($queryBase, ['platform' => $pf]);
                    $platChip = in_array($pf, ['jumia', 'kilimall'], true) ? 'mrt-chip-warn' : '';
                @endphp
                <a href="{{ route('marketplace-returns.index', array_filter($pb)) }}" class="mrt-chip {{ $platChip }} {{ $f['platform'] === $pf ? 'active' : '' }}">{{ $platformLabels[$pf] }}</a>
            @endforeach
        </div>
        <div class="mrt-chips">
            <span class="mrt-chip-row-label">Status</span>
            @php $sb = $queryBase; unset($sb['status']); @endphp
            <a href="{{ route('marketplace-returns.index', $sb) }}" class="mrt-chip {{ $f['status'] === '' ? 'active' : '' }}">All Status</a>
            @foreach(['pending', 'approved', 'rejected', 'refunded'] as $st)
                @php $sb = array_merge($queryBase, ['status' => $st]); @endphp
                <a href="{{ route('marketplace-returns.index', array_filter($sb)) }}" class="mrt-chip {{ $f['status'] === $st ? 'active' : '' }}">{{ ucfirst($st) }}</a>
            @endforeach
        </div>
        <div style="margin-top: 12px;">
            <button type="submit" class="btn btn-default btn-sm">Apply search</button>
        </div>
    </form>

    <div class="mrt-table-wrap">
        <table class="mrt-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Platform</th>
                    <th>Reason</th>
                    <th>Qty</th>
                    <th>Refund</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returns as $r)
                    @php
                        $pp = $r->platform;
                        $pillClass = 'mrt-pill-direct';
                        if ($pp === 'jumia') { $pillClass = 'mrt-pill-jumia'; }
                        elseif ($pp === 'kilimall') { $pillClass = 'mrt-pill-kilimall'; }
                        $spill = 'mrt-pill-pending';
                        if ($r->status === 'approved') { $spill = 'mrt-pill-approved'; }
                        elseif ($r->status === 'rejected') { $spill = 'mrt-pill-rejected'; }
                        elseif ($r->status === 'refunded') { $spill = 'mrt-pill-refunded'; }
                    @endphp
                    <tr>
                        <td>{{ $r->created_at ? $r->created_at->format('Y-m-d') : '—' }}</td>
                        <td>
                            <div class="mrt-product-title">{{ $r->product_name }}</div>
                            @if($r->notes)
                                <div class="mrt-product-note">{{ \Illuminate\Support\Str::limit($r->notes, 90) }}</div>
                            @endif
                        </td>
                        <td><span class="mrt-pill {{ $pillClass }}">{{ $platformLabels[$r->platform] ?? $r->platform }}</span></td>
                        <td>{{ $reasonLabels[$r->reason] ?? str_replace('_', ' ', $r->reason) }}</td>
                        <td>{{ rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.') }}</td>
                        <td>KSh {{ format_uang($r->resolvedRefundAmount()) }}</td>
                        <td><span class="mrt-pill {{ $spill }}">{{ ucfirst($r->status) }}</span></td>
                        <td class="mrt-actions">
                            @php
                                $reviewPayload = [
                                    'date' => $r->created_at ? $r->created_at->format('Y-m-d H:i') : '—',
                                    'product' => $r->product_name,
                                    'notes' => $r->notes ? (string) $r->notes : '',
                                    'platform' => $platformLabels[$r->platform] ?? $r->platform,
                                    'reason' => $reasonLabels[$r->reason] ?? str_replace('_', ' ', (string) $r->reason),
                                    'qty' => rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.'),
                                    'refund' => 'KSh ' . format_uang($r->resolvedRefundAmount()),
                                    'status' => ucfirst((string) $r->status),
                                ];
                                $mrtPayloadB64 = base64_encode(json_encode($reviewPayload, JSON_UNESCAPED_UNICODE));
                            @endphp
                            <button type="button"
                                class="btn btn-primary btn-sm mrt-btn-view-return"
                                data-payload-b64="{{ e($mrtPayloadB64) }}"
                                data-can-process="{{ $canProcess ? '1' : '0' }}"
                                data-row-status="{{ $r->status }}"
                                data-approve-url="{{ $canProcess && $r->status === 'pending' ? route('marketplace-returns.approve', $r->id) : '' }}"
                                data-reject-url="{{ $canProcess && $r->status === 'pending' ? route('marketplace-returns.reject', $r->id) : '' }}"
                                data-refunded-url="{{ $canProcess && $r->status === 'approved' ? route('marketplace-returns.refunded', $r->id) : '' }}"
                            >
                                <i class="fa fa-eye"></i> View
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding: 36px;">No returns match your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($returns, 'links'))
        <div style="margin-top: 16px; text-align: center;">{{ $returns->links() }}</div>
    @endif
</div>

@if(empty($migrationMissing))
<div class="modal fade mrt-modal" id="mrt-review-modal" tabindex="-1" role="dialog" aria-labelledby="mrt-review-modal-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="mrt-review-modal-title">Return details</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="margin-top: 0;">Review this return before approving, rejecting, or marking as refunded.</p>
                <table class="table table-bordered table-review" style="margin-bottom: 0;">
                    <tbody>
                        <tr><th>Date</th><td id="mrt-rv-date"></td></tr>
                        <tr><th>Product</th><td id="mrt-rv-product"></td></tr>
                        <tr id="mrt-rv-notes-row" style="display: none;"><th>Notes</th><td id="mrt-rv-notes" style="white-space: pre-wrap;"></td></tr>
                        <tr><th>Platform</th><td id="mrt-rv-platform"></td></tr>
                        <tr><th>Reason</th><td id="mrt-rv-reason"></td></tr>
                        <tr><th>Quantity</th><td id="mrt-rv-qty"></td></tr>
                        <tr><th>Refund</th><td id="mrt-rv-refund"></td></tr>
                        <tr><th>Status</th><td id="mrt-rv-status"></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="mrt-rv-reject" style="display: none;"><i class="fa fa-times"></i> Reject</button>
                <button type="button" class="btn btn-success" id="mrt-rv-approve" style="display: none;"><i class="fa fa-check"></i> Approve</button>
                <button type="button" class="btn btn-primary" id="mrt-rv-refunded" style="display: none;"><i class="fa fa-money"></i> Mark refunded</button>
            </div>
        </div>
    </div>
</div>
@endif

@if(empty($migrationMissing))
<div class="modal fade mrt-modal" id="mrt-log-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('marketplace-returns.from-pos-sale') }}" id="mrt-pos-return-form">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Log a Product Return</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Receipt number or reference number</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="mrt-lookup-q" placeholder="e.g. receipt no or Jumia/Kilimall order ref" autocomplete="off">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="mrt-btn-lookup"><i class="fa fa-search"></i> Find sale</button>
                            </span>
                        </div>
                        <p class="help-block text-muted" id="mrt-lookup-msg" style="margin-top:8px;"></p>
                    </div>
                    <div id="mrt-sale-summary" class="alert alert-success hide" style="border-radius:10px;"></div>
                    <input type="hidden" name="id_penjualan" id="mrt-pos-sale-id" value="">
                    <div id="mrt-items-wrap" class="hide">
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Returnable</th>
                                        <th style="width:110px;">Return qty</th>
                                        <th style="min-width:180px;">Reason</th>
                                    </tr>
                                </thead>
                                <tbody id="mrt-items-body"></tbody>
                            </table>
                        </div>
                        <div class="form-group">
                            <label>Notes (optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional note for this return batch"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn mrt-submit hide" id="mrt-submit-pos-return">Submit return</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    $(function () {
        var reasonOptions = [
            { v: 'not_as_described', t: 'Not as described (restock)' },
            { v: 'customer_changed_mind', t: 'Customer changed mind (restock)' },
            { v: 'other', t: 'Other (restock)' },
            { v: 'damaged_item', t: 'Damaged item (loss, no restock)' },
            { v: 'wrong_item', t: 'Wrong item (restock)' }
        ];

        function buildReasonSelect(name) {
            var s = '<select name="' + name + '" class="form-control input-sm" required>';
            reasonOptions.forEach(function (o) {
                s += '<option value="' + o.v + '">' + o.t + '</option>';
            });
            s += '</select>';
            return s;
        }

        function mrtPostReturnAction(url) {
            if (!url) {
                return;
            }
            var token = $('meta[name="csrf-token"]').attr('content') || '';
            var form = $('<form>', { method: 'POST', action: url, css: { display: 'none' } });
            form.append($('<input>', { type: 'hidden', name: '_token', value: token }));
            $('body').append(form);
            form.submit();
        }

        $(document).on('click', '.mrt-btn-view-return', function () {
            var b64 = $(this).attr('data-payload-b64');
            var payload;
            try {
                payload = JSON.parse(atob(b64));
            } catch (e) {
                alert('Unable to load return details.');
                return;
            }
            $('#mrt-rv-date').text(payload.date || '—');
            $('#mrt-rv-product').text(payload.product || '—');
            if (payload.notes && String(payload.notes).trim() !== '') {
                $('#mrt-rv-notes').text(payload.notes);
                $('#mrt-rv-notes-row').show();
            } else {
                $('#mrt-rv-notes-row').hide();
            }
            $('#mrt-rv-platform').text(payload.platform || '—');
            $('#mrt-rv-reason').text(payload.reason || '—');
            $('#mrt-rv-qty').text(payload.qty !== undefined && payload.qty !== null ? String(payload.qty) : '—');
            $('#mrt-rv-refund').text(payload.refund || '—');
            $('#mrt-rv-status').text(payload.status || '—');

            var canProcess = $(this).attr('data-can-process') === '1';
            var rowStatus = $(this).attr('data-row-status');
            var approveUrl = $(this).attr('data-approve-url') || '';
            var rejectUrl = $(this).attr('data-reject-url') || '';
            var refundedUrl = $(this).attr('data-refunded-url') || '';

            $('#mrt-rv-approve').hide().attr('data-mrt-action-url', approveUrl || '');
            $('#mrt-rv-reject').hide().attr('data-mrt-action-url', rejectUrl || '');
            $('#mrt-rv-refunded').hide().attr('data-mrt-action-url', refundedUrl || '');

            if (canProcess && rowStatus === 'pending') {
                $('#mrt-rv-approve').show();
                $('#mrt-rv-reject').show();
            } else if (canProcess && rowStatus === 'approved') {
                $('#mrt-rv-refunded').show();
            }

            $('#mrt-review-modal').modal('show');
        });

        $('#mrt-rv-approve').on('click', function () {
            var url = $(this).attr('data-mrt-action-url');
            if (!url) {
                return;
            }
            if (!confirm('Approve this return?')) {
                return;
            }
            mrtPostReturnAction(url);
        });

        $('#mrt-rv-reject').on('click', function () {
            var url = $(this).attr('data-mrt-action-url');
            if (!url) {
                return;
            }
            if (!confirm('Reject this return?')) {
                return;
            }
            mrtPostReturnAction(url);
        });

        $('#mrt-rv-refunded').on('click', function () {
            var url = $(this).attr('data-mrt-action-url');
            if (!url) {
                return;
            }
            if (!confirm('Mark this return as refunded?')) {
                return;
            }
            mrtPostReturnAction(url);
        });

        $('#mrt-btn-lookup').on('click', function () {
            var q = ($('#mrt-lookup-q').val() || '').trim();
            $('#mrt-lookup-msg').removeClass('text-danger').text('');
            if (q.length < 2) {
                $('#mrt-lookup-msg').addClass('text-danger').text('Enter at least 2 characters.');
                return;
            }
            $('#mrt-btn-lookup').prop('disabled', true);
            $.get('{{ route('marketplace-returns.lookup-sale') }}', { q: q })
                .done(function (data) {
                    $('#mrt-pos-sale-id').val(data.sale.id_penjualan || '');
                    $('#mrt-sale-summary').removeClass('hide').html(
                        '<strong>Receipt:</strong> ' + (data.sale.receiptno || '—') +
                        ' &nbsp; <strong>Platform:</strong> ' + (data.sale.platform || '—')
                    );
                    var rows = '';
                    var idx = 0;
                    (data.items || []).forEach(function (item) {
                        rows += '<tr>' +
                            '<td>' + $('<div>').text(item.product_name).html() + '</td>' +
                            '<td>' + item.returnable_qty + '</td>' +
                            '<td><input type="number" class="form-control input-sm mrt-qty" name="items[' + idx + '][qty]" min="0" step="0.001" max="' + item.returnable_qty + '" value="0" data-max="' + item.returnable_qty + '"></td>' +
                            '<td><input type="hidden" name="items[' + idx + '][id_penjualan_detail]" value="' + (item.id_penjualan_detail || '') + '">' +
                            '<input type="hidden" name="items[' + idx + '][marketplace_sale_item_id]" value="' + (item.marketplace_sale_item_id || '') + '">' +
                            buildReasonSelect('items[' + idx + '][reason]') + '</td>' +
                            '</tr>';
                        idx++;
                    });
                    $('#mrt-items-body').html(rows || '<tr><td colspan="4" class="text-center text-muted">No lines on this sale.</td></tr>');
                    $('#mrt-items-wrap').removeClass('hide');
                    $('#mrt-submit-pos-return').removeClass('hide');
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lookup failed.';
                    $('#mrt-lookup-msg').addClass('text-danger').text(msg);
                    $('#mrt-items-wrap').addClass('hide');
                    $('#mrt-submit-pos-return').addClass('hide');
                    $('#mrt-sale-summary').addClass('hide');
                })
                .always(function () {
                    $('#mrt-btn-lookup').prop('disabled', false);
                });
        });

        $('#mrt-pos-return-form').on('submit', function (e) {
            var hasQty = false;
            $('.mrt-qty').each(function () {
                if (parseFloat($(this).val() || '0') > 0) {
                    hasQty = true;
                }
            });
            if (!hasQty) {
                e.preventDefault();
                alert('Enter a return quantity for at least one line.');
                return false;
            }
            return true;
        });

        $('#mrt-log-modal').on('hidden.bs.modal', function () {
            $('#mrt-lookup-q').val('');
            $('#mrt-lookup-msg').text('');
            $('#mrt-pos-sale-id').val('');
            $('#mrt-items-body').empty();
            $('#mrt-items-wrap').addClass('hide');
            $('#mrt-submit-pos-return').addClass('hide');
            $('#mrt-sale-summary').addClass('hide');
        });
    });
</script>
@endpush
