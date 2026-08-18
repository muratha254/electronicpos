@extends('layouts.master')

@section('title')
    Purchase Orders
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Purchase Orders</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">All Purchase Orders</h3>
                <div class="box-tools pull-right">
                    @if(!empty($isAdminLike) && $isAdminLike && $branches->count())
                        <div class="form-inline" style="display:inline-block; margin-right:10px;">
                            <label for="filter-branch" class="control-label" style="margin-right:5px;">Branch:</label>
                            <select id="filter-branch" class="form-control input-sm">
                                <option value="">All</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->shop_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if(!empty($isAdminLike) && $isAdminLike)
                    <button type="button" class="btn btn-warning btn-flat" id="btn-combined-supplier" title="Merge selected POs into one supplier list">
                        <i class="fa fa-compress"></i> Combined supplier list
                    </button>
                    @endif
                    <a href="{{ route('purchase-orders.receive-page') }}" class="btn btn-success btn-flat">
                        <i class="fa fa-truck"></i> Receive Orders
                    </a>
                    @if(!empty($isAdminLike) && $isAdminLike)
                    <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary btn-flat">
                        <i class="fa fa-plus"></i> Create Purchase Order
                    </a>
                    @endif
                    <button class="btn btn-default btn-flat" id="btn-refresh-batches">
                        <i class="fa fa-refresh"></i> Refresh
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form id="po-filters" class="form-inline m-b-15">
                    <div class="form-group m-r-10 m-b-5">
                        <label for="filter-supplier" class="sr-only">Supplier</label>
                        <select id="filter-supplier" class="form-control input-sm">
                            <option value="">All suppliers</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id_supplier }}">{{ $supplier->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group m-r-10 m-b-5">
                        <input type="text" id="filter-po-number" class="form-control input-sm" placeholder="PO number">
                    </div>
                    <div class="form-group m-r-10 m-b-5">
                        <select id="filter-status" class="form-control input-sm">
                            <option value="">All statuses</option>
                            <option value="on_transit">On Transit</option>
                            <option value="received">Received</option>
                        </select>
                    </div>
                    <div class="form-group m-r-10 m-b-5">
                        <input type="date" id="filter-date-from" class="form-control input-sm" placeholder="From">
                    </div>
                    <div class="form-group m-r-10 m-b-5">
                        <input type="date" id="filter-date-to" class="form-control input-sm" placeholder="To">
                    </div>
                    <button type="button" class="btn btn-default btn-sm btn-flat m-b-5" id="btn-apply-filters">
                        <i class="fa fa-filter"></i> Filter
                    </button>
                    <button type="button" class="btn btn-link btn-sm m-b-5" id="btn-clear-filters">Clear</button>
                    <button type="button" class="btn btn-danger btn-sm btn-flat m-b-5" id="btn-export-pdf" title="Export filtered list to PDF">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </button>
                </form>
            </div>
            <div class="box-body table-responsive" style="padding-top:0;">
                <table class="table table-bordered table-striped" id="purchase-order-batches-table">
                    <thead>
                        <tr>
                            <th style="display:none;width:0;padding:0;border:0;" aria-hidden="true"></th>
                            <th>#</th>
                            @if(!empty($isAdminLike) && $isAdminLike)
                            <th style="width:40px;text-align:center;" title="Combine for supplier">
                                <input type="checkbox" id="po-select-all-batches" title="Select all on this page" aria-label="Select all purchase orders on this page">
                            </th>
                            @endif
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Products</th>
                            <th>Date Created</th>
                            <th>Order Date</th>
                            @if(!empty($isAdminLike) && $isAdminLike)
                            <th>Branch</th>
                            @endif
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th width="14%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="batch-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width:96%; max-width:1200px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Purchase Order Details</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-4">
                        <h5>PO Number</h5>
                        <p id="batch-po-number" class="text-bold">-</p>
                    </div>
                    <div class="col-sm-4">
                        <h5>Supplier</h5>
                        <p id="batch-supplier">-</p>
                    </div>
                    <div class="col-sm-4">
                        <h5>Status</h5>
                        <p id="batch-status">-</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <h5>Order Date</h5>
                        <p id="batch-order-date">-</p>
                    </div>
                    <div class="col-sm-4">
                        <h5>Reference</h5>
                        <p id="batch-reference">-</p>
                    </div>
                    <div class="col-sm-4">
                        <h5>Notes</h5>
                        <p id="batch-notes">-</p>
                    </div>
                </div>

                <h5>Items</h5>
                <div class="table-responsive">
                    <table class="table table-condensed table-striped" id="batch-items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Supplier</th>
                                <th>Requested</th>
                                <th>Approved</th>
                                <th>Received</th>
                                <th>Remaining</th>
                                <th>Line status</th>
                                @if(!empty($isAdminLike) && $isAdminLike)
                                <th class="text-center" style="min-width:200px;">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="{{ !empty($isAdminLike) && $isAdminLike ? 9 : 8 }}" class="text-center text-muted">No items</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @if(!empty($isAdminLike) && $isAdminLike)
                <p class="text-muted help-block" style="margin-top:8px;">
                    <i class="fa fa-info-circle"></i> Approve, edit quantity, or reject <strong>each line</strong> separately. When every line is decided, the PO status updates automatically.
                </p>
                @endif
            </div>
            <div class="modal-footer clearfix">
                <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">Close</button>
                @if(!empty($isAdminLike) && $isAdminLike)
                    <button type="button" class="btn btn-danger btn-flat pull-left" style="margin-left:8px;" id="batch-reject-btn" title="Reject all lines at once">
                        <i class="fa fa-ban"></i> Reject entire PO
                    </button>
                @endif
                <div class="pull-right">
                    @if(!empty($isAdminLike) && $isAdminLike)
                    <button type="button" class="btn btn-warning btn-flat" id="batch-send-supplier-btn" style="display:none;">
                        <i class="fa fa-paper-plane"></i> Send order to supplier
                    </button>
                    @endif
                    <a href="#" class="btn btn-success btn-flat" id="batch-receive-btn">
                        <i class="fa fa-truck"></i> Receive
                    </a>
                    <button type="button" class="btn btn-primary btn-flat" id="batch-print-btn">
                        <i class="fa fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Single line: approve partial quantity --}}
<div class="modal fade" id="line-qty-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Approve quantity (this line)</h4>
            </div>
            <div class="modal-body">
                <p><strong id="line-qty-product">—</strong></p>
                <p class="text-muted">Requested: <span id="line-qty-requested">—</span></p>
                <div class="form-group">
                    <label for="line-qty-input">Units to approve</label>
                    <input type="number" class="form-control" id="line-qty-input" min="0" value="0">
                    <span class="help-block">Use <strong>0</strong> to reject this line. You may enter more than the requested quantity if needed.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning btn-flat" id="line-qty-submit">
                    <i class="fa fa-check"></i> Save
                </button>
            </div>
        </div>
    </div>
</div>

@if(!empty($isAdminLike) && $isAdminLike)
<div class="modal fade" id="supplier-share-modal" tabindex="-1" role="dialog" aria-labelledby="supplier-share-modal-label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="supplier-share-modal-label">Purchase order saved</h4>
            </div>
            <div class="modal-body">
                <p class="text-success"><i class="fa fa-check-circle"></i> <span id="supplier-share-message">Saved.</span></p>
                <p>Share a <strong>supplier-neutral</strong> list (product name, manufacturer, quantity only — no supplier names or prices). Use this PDF or the buttons below for WhatsApp / email.</p>
                <p class="m-b-10">
                    <a href="#" class="btn btn-primary btn-flat" id="supplier-download-pdf" target="_blank" rel="noopener">
                        <i class="fa fa-file-pdf-o"></i> Download PDF
                    </a>
                    <button type="button" class="btn btn-success btn-flat" id="supplier-whatsapp-btn">
                        <i class="fa fa-comment"></i> WhatsApp
                    </button>
                    <button type="button" class="btn btn-info btn-flat" id="supplier-email-btn">
                        <i class="fa fa-envelope"></i> Email
                    </button>
                </p>
                <p class="text-muted small m-b-0">Tip: attach the downloaded PDF in WhatsApp or email if you prefer a file instead of plain text.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="combined-supplier-share-modal" tabindex="-1" role="dialog" aria-labelledby="combined-supplier-share-modal-label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="combined-supplier-share-modal-label">Combined supplier list</h4>
            </div>
            <div class="modal-body">
                <p class="text-success"><i class="fa fa-check-circle"></i> <span id="combined-supplier-share-message">Ready.</span></p>
                <p class="text-muted small" id="combined-supplier-po-summary"></p>
                <p>One list from the POs you selected (any branches). Same product + manufacturer are <strong>merged</strong> into a single total quantity. Share with whichever supplier you want — nothing here names a supplier or price.</p>
                <p class="m-b-10">
                    <button type="button" class="btn btn-primary btn-flat" id="combined-supplier-download-pdf">
                        <i class="fa fa-file-pdf-o"></i> Download PDF
                    </button>
                    <button type="button" class="btn btn-success btn-flat" id="combined-supplier-whatsapp-btn">
                        <i class="fa fa-comment"></i> WhatsApp
                    </button>
                    <button type="button" class="btn btn-info btn-flat" id="combined-supplier-email-btn">
                        <i class="fa fa-envelope"></i> Email
                    </button>
                </p>
                <p class="text-muted small m-b-0">Tip: use <strong>Download PDF</strong> first if you want to attach one file; WhatsApp / email use plain text (you can paste or attach the PDF yourself).</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<form id="combined-supplier-pdf-form" action="{{ route('purchase-orders.combined-supplier-pdf') }}" method="POST" target="_blank" style="display:none;">
    @csrf
</form>
@endif

@endsection

@push('scripts')
<script>
    const isAdminLike = @json(!empty($isAdminLike) && $isAdminLike);
    let poBatchTable;
    let currentBatchDetail = null;
    const batchStatusUrlTemplate = '{{ route('purchase-orders.batches.status', ['batch' => '__batch__']) }}';
    const batchDetailUrlTemplate = '{{ route('purchase-orders.batches.show', ['batch' => '__batch__']) }}';
    const supplierSharePayloadUrlTemplate = '{{ route('purchase-orders.batches.supplier-share-payload', ['batch' => '__batch__']) }}';
    const combinedSupplierShareUrl = '{{ route('purchase-orders.combined-supplier-share') }}';
    const receivePageUrl = '{{ route('purchase-orders.receive-page') }}';
    const exportPdfUrl = '{{ route('purchase-orders.export-pdf') }}';
    const csrfToken = '{{ csrf_token() }}';
    const lineApprovalUrl = (batchId, itemId) => `{{ url('/purchase-orders/batches') }}/${batchId}/items/${itemId}/approval`;

    $(function () {
        $('#btn-refresh-batches, #btn-apply-filters').on('click', function () {
            if (poBatchTable) poBatchTable.ajax.reload(null, false);
        });

        $('#btn-clear-filters').on('click', function () {
            $('#filter-supplier, #filter-po-number, #filter-status, #filter-date-from, #filter-date-to').val('');
            if (poBatchTable) poBatchTable.ajax.reload(null, false);
        });

        $('#btn-export-pdf').on('click', function () {
            const params = new URLSearchParams();
            const branch = $('#filter-branch').val();
            if (branch) params.set('shop_id', branch);
            const supplierId = $('#filter-supplier').val();
            if (supplierId) params.set('supplier_id', supplierId);
            const poNumber = $('#filter-po-number').val();
            if (poNumber) params.set('po_number', poNumber);
            const status = $('#filter-status').val();
            if (status) params.set('status', status);
            const dateFrom = $('#filter-date-from').val();
            if (dateFrom) params.set('date_from', dateFrom);
            const dateTo = $('#filter-date-to').val();
            if (dateTo) params.set('date_to', dateTo);
            const qs = params.toString();
            window.open(exportPdfUrl + (qs ? '?' + qs : ''), '_blank');
        });

        $('#filter-po-number').on('keypress', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                if (poBatchTable) poBatchTable.ajax.reload(null, false);
            }
        });

        poBatchTable = $('#purchase-order-batches-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: {
                url: '{{ route('purchase-orders.batches.data') }}',
                data: function (d) {
                    const branch = $('#filter-branch').val();
                    if (branch) d.shop_id = branch;
                    d.supplier_id = $('#filter-supplier').val();
                    d.po_number = $('#filter-po-number').val();
                    d.status = $('#filter-status').val();
                    d.date_from = $('#filter-date-from').val();
                    d.date_to = $('#filter-date-to').val();
                }
            },
            columns: (function () {
                const cols = [
                    {data: 'created_at', name: 'created_at', visible: false, searchable: false},
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                ];
                if (isAdminLike) {
                    cols.push({data: 'batch_select', name: 'batch_select', orderable: false, searchable: false});
                }
                cols.push(
                    {data: 'po_number_display', name: 'po_number'},
                    {data: 'supplier_name', name: 'supplier.nama'},
                    {data: 'product_names', name: 'product_names', orderable: false, searchable: false},
                    {data: 'created_at_display', name: 'created_at'},
                    {data: 'order_date', name: 'order_date'},
                );
                if (isAdminLike) {
                    cols.push({data: 'branch_name', name: 'shop.shop_name', orderable: false, searchable: false});
                }
                cols.push(
                    {data: 'total_amount_display', name: 'total_amount', searchable: false},
                    {data: 'status_badge', name: 'status', orderable: false, searchable: false},
                    {data: 'actions', orderable: false, searchable: false},
                );
                return cols;
            })(),
            order: [[0, 'desc']],
        });
        @if(!empty($isAdminLike) && $isAdminLike)
        poBatchTable.on('draw.dt', function () {
            $('#po-select-all-batches').prop('checked', false);
        });
        $(document).on('change', '#po-select-all-batches', function () {
            const on = $(this).prop('checked');
            $('#purchase-order-batches-table tbody input.po-batch-select').prop('checked', on);
        });
        @endif
        @if(!empty($isAdminLike) && $isAdminLike && $branches->count())
        $('#filter-branch').on('change', function () {
            if (poBatchTable) {
                poBatchTable.ajax.reload();
            }
        });
        @endif
    });
    const batchModal = $('#batch-modal');
    const batchItemsBody = $('#batch-items-table tbody');
    const batchReceiveBtn = $('#batch-receive-btn');
    const batchRejectBtn = $('#batch-reject-btn');
    const batchPrintBtn = $('#batch-print-btn');
    const batchSendSupplierBtn = $('#batch-send-supplier-btn');
    const supplierShareModal = $('#supplier-share-modal');
    let lastSupplierShare = { pdfUrl: '', text: '', subject: '' };
    const lineQtyModal = $('#line-qty-modal');
    let lineQtyContext = { batchId: null, itemId: null, max: 0 };

    $(document).on('click', '.btn-view-batch', function () {
        const batchId = $(this).data('id');
        loadBatchDetail(batchId);
    });

    $(document).on('click', '.btn-delete-batch', function () {
        if (!isAdminLike) return;
        const url = $(this).data('url');
        const poNumber = $(this).data('po') || 'this purchase order';
        if (!confirm('Delete ' + poNumber + '? This cannot be undone.')) return;
        const btn = $(this).prop('disabled', true);
        $.ajax({
            url: url,
            method: 'POST',
            data: { _token: csrfToken, _method: 'DELETE' },
        })
        .done(function (res) {
            alert(res.message || 'Purchase order deleted.');
            if (poBatchTable) poBatchTable.ajax.reload(null, false);
        })
        .fail(function (xhr) {
            alert(xhr.responseJSON?.message || 'Unable to delete purchase order.');
        })
        .always(function () {
            btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-line-approve', function () {
        if (!isAdminLike || !currentBatchDetail) return;
        const itemId = $(this).data('item-id');
        postLineApproval(currentBatchDetail.batch.id, itemId, { action: 'approve' });
    });

    $(document).on('click', '.btn-line-reject', function () {
        if (!isAdminLike || !currentBatchDetail) return;
        const itemId = $(this).data('item-id');
        if (!confirm('Reject this line? Approved quantity will be set to 0.')) return;
        postLineApproval(currentBatchDetail.batch.id, itemId, { action: 'reject' });
    });

    $(document).on('click', '.btn-line-edit-qty', function () {
        if (!isAdminLike || !currentBatchDetail) return;
        const itemId = $(this).data('item-id');
        const item = currentBatchDetail.items.find(i => i.id === itemId);
        if (!item) return;
        const batchId = currentBatchDetail.batch.id;
        const requested = parseInt(item.quantity, 10) || 0;
        const cur = item.approved_quantity !== null && item.approved_quantity !== undefined
            ? parseInt(item.approved_quantity, 10)
            : requested;
        lineQtyContext = { batchId, itemId };
        $('#line-qty-product').text(item.product_name || '');
        $('#line-qty-requested').text(numberFormat(requested));
        const $inp = $('#line-qty-input');
        $inp.removeAttr('max').attr('min', 0);
        $inp.val(Number.isNaN(cur) ? 0 : cur);
        lineQtyModal.modal('show');
    });

    $('#line-qty-submit').on('click', function () {
        if (!isAdminLike || !lineQtyContext.batchId) return;
        let q = parseInt($('#line-qty-input').val(), 10);
        if (Number.isNaN(q) || q < 0) q = 0;
        const btn = $(this).prop('disabled', true);
        postLineApproval(lineQtyContext.batchId, lineQtyContext.itemId, {
            action: 'approve_quantity',
            approved_quantity: q,
        })
        .done(() => lineQtyModal.modal('hide'))
        .always(() => btn.prop('disabled', false));
    });

    batchRejectBtn.on('click', function () {
        if (!isAdminLike) {
            return;
        }
        if (!currentBatchDetail) {
            return;
        }
        const batchId = currentBatchDetail.batch.id;
        const poNumber = currentBatchDetail.batch.po_number;

        if (!confirm(`Reject entire PO ${poNumber}? All lines will be set to 0.`)) {
            return;
        }

        const reason = prompt('Optional: enter a reason for rejection', '') || '';
        const button = $(this).prop('disabled', true);

        $.ajax({
            url: batchStatusUrlTemplate.replace('__batch__', batchId),
            method: 'POST',
            data: {
                _token: csrfToken,
                status: 'rejected',
                reason,
            },
        })
        .done(response => {
            alert(response.message || 'Entire purchase order rejected.');
            batchModal.modal('hide');
            if (poBatchTable) {
                poBatchTable.ajax.reload(null, false);
            }
        })
        .fail(xhr => {
            const message = xhr.responseJSON?.message ?? 'Unable to update purchase order.';
            alert(message);
        })
        .always(() => {
            button.prop('disabled', false);
        });
    });

    batchPrintBtn.on('click', function () {
        if (!currentBatchDetail) {
            return;
        }
        const { batch, items } = currentBatchDetail;
        const rows = items.map((item, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${item.product_name}</td>
                <td>${item.supplier_name || 'N/A'}</td>
                <td>${numberFormat(item.quantity)}</td>
                <td>${item.approved_quantity !== null && item.approved_quantity !== undefined ? numberFormat(item.approved_quantity) : '—'}</td>
                <td>${numberFormat(item.received_quantity)}</td>
                <td>${numberFormat(item.remaining_quantity)}</td>
                <td><small>${escapeHtml(item.line_approval_label || '')}</small></td>
            </tr>
        `).join('');

        const printable = `
            <html>
                <head>
                    <title>${batch.po_number} - Purchase Order</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
                        th { background: #f5f5f5; }
                        h2 { margin-bottom: 5px; }
                    </style>
                </head>
                <body>
                    <h2>Purchase Order ${batch.po_number}</h2>
                    <p><strong>Supplier:</strong> ${batch.supplier}</p>
                    <p><strong>Date:</strong> ${batch.order_date || '-'}</p>
                    <p><strong>Reference:</strong> ${batch.reference_number || '-'}</p>
                    <p><strong>Status:</strong> ${formatStatus(batch.status)}</p>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Supplier</th>
                                <th>Requested</th>
                                <th>Approved</th>
                                <th>Received</th>
                                <th>Remaining</th>
                                <th>Line status</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rows || '<tr><td colspan="8">No items</td></tr>'}
                        </tbody>
                    </table>
                    <p><strong>Notes:</strong> ${batch.notes || '-'}</p>
                </body>
            </html>
        `;

        const printWindow = window.open('', '_blank', 'width=900,height=700');
        printWindow.document.write(printable);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    });

    if (isAdminLike && batchSendSupplierBtn.length) {
        batchSendSupplierBtn.on('click', function () {
            if (!currentBatchDetail) {
                return;
            }
            const batchId = currentBatchDetail.batch.id;
            const url = supplierSharePayloadUrlTemplate.replace('__batch__', batchId);
            const btn = $(this).prop('disabled', true);
            $.get(url)
                .done(function (res) {
                    lastSupplierShare.pdfUrl = res.pdf_url || '';
                    lastSupplierShare.text = res.share_text || '';
                    lastSupplierShare.subject = res.share_subject || 'Order request';
                    $('#supplier-share-message').text(res.message || 'Saved.');
                    $('#supplier-download-pdf').attr('href', lastSupplierShare.pdfUrl);
                    supplierShareModal.modal('show');
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.message ?? 'Unable to load supplier share options.';
                    alert(msg);
                })
                .always(function () {
                    btn.prop('disabled', false);
                });
        });
    }

    if (isAdminLike && supplierShareModal.length) {
        $('#supplier-whatsapp-btn').on('click', function () {
            const body = encodeURIComponent(lastSupplierShare.text || '');
            window.open('https://wa.me/?text=' + body, '_blank', 'noopener,noreferrer');
        });
        $('#supplier-email-btn').on('click', function () {
            const pdfLine = lastSupplierShare.pdfUrl ? '\n\nPDF (download link): ' + lastSupplierShare.pdfUrl : '';
            const body = encodeURIComponent((lastSupplierShare.text || '') + pdfLine);
            const sub = encodeURIComponent(lastSupplierShare.subject || 'Order request');
            window.location.href = 'mailto:?subject=' + sub + '&body=' + body;
        });
    }

    let lastCombinedShare = { text: '', subject: '' };

    if (isAdminLike && $('#btn-combined-supplier').length) {
        $('#btn-combined-supplier').on('click', function () {
            const ids = $('#purchase-order-batches-table tbody input.po-batch-select:checked').map(function () {
                return $(this).val();
            }).get();
            if (!ids.length) {
                alert('Select at least one purchase order using the checkboxes (approved POs only).');
                return;
            }
            const btn = $(this).prop('disabled', true);
            $.ajax({
                url: combinedSupplierShareUrl,
                method: 'POST',
                data: { _token: csrfToken, batch_ids: ids },
            })
                .done(function (res) {
                    lastCombinedShare.text = res.share_text || '';
                    lastCombinedShare.subject = res.share_subject || 'Combined order request';
                    $('#combined-supplier-share-message').text(res.message || 'Ready.');
                    $('#combined-supplier-po-summary').text(res.po_numbers ? ('POs: ' + res.po_numbers) : '');
                    $('#combined-supplier-share-modal').modal('show');
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.message ?? 'Could not build combined list.';
                    alert(msg);
                })
                .always(function () {
                    btn.prop('disabled', false);
                });
        });

        $('#combined-supplier-download-pdf').on('click', function () {
            const ids = $('#purchase-order-batches-table tbody input.po-batch-select:checked').map(function () {
                return $(this).val();
            }).get();
            if (!ids.length) {
                alert('No POs selected. Close this dialog and select the checkboxes again.');
                return;
            }
            const form = $('#combined-supplier-pdf-form');
            form.find('input[name="batch_ids[]"]').remove();
            ids.forEach(function (id) {
                form.append($('<input>', { type: 'hidden', name: 'batch_ids[]', value: id }));
            });
            form[0].submit();
        });

        $('#combined-supplier-whatsapp-btn').on('click', function () {
            const body = encodeURIComponent(lastCombinedShare.text || '');
            window.open('https://wa.me/?text=' + body, '_blank', 'noopener,noreferrer');
        });

        $('#combined-supplier-email-btn').on('click', function () {
            const body = encodeURIComponent(lastCombinedShare.text || '');
            const sub = encodeURIComponent(lastCombinedShare.subject || 'Combined order request');
            window.location.href = 'mailto:?subject=' + sub + '&body=' + body;
        });
    }

    function loadBatchDetail(batchId) {
        const url = batchDetailUrlTemplate.replace('__batch__', batchId);
        currentBatchDetail = null;
        batchModal.modal('show');
        batchModal.find('.modal-body').css('opacity', 0.5);

        $.get(url)
            .done(response => {
                currentBatchDetail = response;
                renderBatchModal(response);
            })
            .fail(() => {
                alert('Unable to load purchase order details.');
                batchModal.modal('hide');
            })
            .always(() => {
                batchModal.find('.modal-body').css('opacity', 1);
            });
    }

    function renderBatchModal(detail) {
        const { batch, items } = detail;
        const statusClassMap = {
            pending: 'label-warning',
            approved: 'label-success',
            approved_with_edit: 'label-primary',
            partially_received: 'label-info',
            completed: 'label-success',
            cancelled: 'label-default',
            rejected: 'label-danger',
        };
        const statusClass = statusClassMap[batch.status] ?? 'label-default';

        // Check if there are multiple suppliers
        const uniqueSuppliers = [...new Set(items.map(item => item.supplier_name || item.supplier_id).filter(s => s && s !== 'N/A'))];
        const hasMultipleSuppliers = uniqueSuppliers.length > 1;
        
        // Show/hide supplier field based on whether there are multiple suppliers
        const supplierRow = $('#batch-supplier').closest('.col-sm-4');
        if (hasMultipleSuppliers) {
            supplierRow.hide();
        } else {
            supplierRow.show();
            $('#batch-supplier').text(batch.supplier || (items.length > 0 && items[0].supplier_name ? items[0].supplier_name : '-'));
        }

        $('#batch-po-number').text(batch.po_number);
        $('#batch-status').html(`<span class="label ${statusClass}">${formatStatus(batch.status)}</span>`);
        $('#batch-order-date').text(batch.order_date || '-');
        $('#batch-reference').text(batch.reference_number || '-');
        $('#batch-notes').text(batch.notes || '-');

        const colSpan = isAdminLike ? 9 : 8;
        if (!items.length) {
            batchItemsBody.html(`<tr><td colspan="${colSpan}" class="text-center text-muted">No items</td></tr>`);
        } else {
            const rows = items.map((item, index) => {
                const allow = isAdminLike && item.line_actions_allowed;
                const actionsCell = allow
                    ? `<div class="btn-group btn-group-xs" style="white-space:normal;">
                        <button type="button" class="btn btn-success btn-flat btn-line-approve" data-item-id="${item.id}">Approve</button>
                        <button type="button" class="btn btn-warning btn-flat btn-line-edit-qty" data-item-id="${item.id}">Edit qty</button>
                        <button type="button" class="btn btn-danger btn-flat btn-line-reject" data-item-id="${item.id}">Reject</button>
                    </div>`
                    : (isAdminLike ? '<span class="text-muted small">—</span>' : '');
                const main = `
                    <td>${index + 1}</td>
                    <td>${escapeHtml(item.product_name)}</td>
                    <td>${item.supplier_name || 'N/A'}</td>
                    <td>${numberFormat(item.quantity)}</td>
                    <td>${item.approved_quantity !== null && item.approved_quantity !== undefined ? numberFormat(item.approved_quantity) : '<span class="text-muted">—</span>'}</td>
                    <td>${numberFormat(item.received_quantity)}</td>
                    <td>${numberFormat(item.remaining_quantity)}</td>
                    <td><small>${escapeHtml(item.line_approval_label || '')}</small></td>`;
                return `<tr>${main}${isAdminLike ? `<td class="text-center">${actionsCell}</td>` : ''}</tr>`;
            }).join('');
            batchItemsBody.html(rows);
        }

        // Only allow receiving after all lines are decided (approved / approved_with_edit) or partial receiving
        const receivableStatuses = ['on_transit', 'approved', 'approved_with_edit', 'partially_received', 'pending'];
        const canReceive = receivableStatuses.includes(batch.status);
        batchReceiveBtn.toggle(canReceive);
        batchReceiveBtn.attr('href', `${receivePageUrl}?batch=${batch.id}`);
        if (batchRejectBtn.length) {
            batchRejectBtn.toggle(false);
        }
        const canSendToSupplier = isAdminLike && receivableStatuses.concat(['received', 'completed']).includes(batch.status);
        if (batchSendSupplierBtn.length) {
            batchSendSupplierBtn.toggle(!!canSendToSupplier);
        }
    }

    function postLineApproval(batchId, itemId, data) {
        return $.ajax({
            url: lineApprovalUrl(batchId, itemId),
            method: 'POST',
            data: Object.assign({ _token: csrfToken }, data),
        })
        .done(applyLineApprovalResponse)
        .fail(xhr => {
            let msg = xhr.responseJSON?.message ?? 'Unable to update line.';
            if (xhr.responseJSON?.errors) {
                const first = Object.values(xhr.responseJSON.errors)[0];
                msg = Array.isArray(first) ? first[0] : first;
            }
            alert(msg);
        });
    }

    function applyLineApprovalResponse(response) {
        if (response.batch && response.items) {
            currentBatchDetail = { batch: response.batch, items: response.items };
            renderBatchModal(currentBatchDetail);
        }
        if (response.message) {
            alert(response.message);
        }
        if (poBatchTable) {
            poBatchTable.ajax.reload(null, false);
        }
    }

    function numberFormat(value) {
        const number = parseFloat(value ?? 0);
        return Number.isNaN(number) ? '0' : number.toLocaleString();
    }

    function formatStatus(status) {
        const labels = {
            on_transit: 'On Transit',
            received: 'Received',
            pending: 'On Transit',
            approved: 'On Transit',
            approved_with_edit: 'On Transit',
            partially_received: 'On Transit',
            completed: 'Received',
            rejected: 'Rejected',
            cancelled: 'Cancelled',
        };
        if (!status) return 'On Transit';
        return labels[status] || status.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

</script>
@endpush

