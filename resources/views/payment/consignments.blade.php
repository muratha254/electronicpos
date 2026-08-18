@extends('layouts.master')

@section('title')
    All Purchases
@endsection

@section('breadcrumb')
    @parent
    <li class="active">All Purchases</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">All Purchases</h3>
                <div class="box-tools">
                    <button id="btn-print-purchases" class="btn btn-default btn-sm"><i class="fa fa-print"></i> Print</button>
                    <button id="btn-export-purchases" class="btn btn-success btn-sm"><i class="fa fa-file-excel-o"></i> Export Excel</button>
                </div>
            </div>
            <div class="box-body">
                <div class="row" id="purchase-filter-row" style="margin-bottom: 15px;">
                    <div class="col-md-3">
                        <label>Status</label>
                        <select id="statusFilter" class="form-control input-sm">
                            <option value="">All</option>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="supplierFilter">Supplier</label>
                        <select id="supplierFilter" class="form-control">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id_supplier }}">{{ $supplier->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>From Date</label>
                        <input type="date" id="startDateFilter" class="form-control input-sm">
                    </div>
                    <div class="col-md-2">
                        <label>To Date</label>
                        <input type="date" id="endDateFilter" class="form-control input-sm">
                    </div>
                    <div class="col-md-2" style="margin-top: 24px;">
                        <button id="applyFilters" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Apply</button>
                        <button id="resetFilters" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i></button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="purchasesTable" class="table table-striped table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Supplier</th>
                                <th>Phone</th>
                                <th>Product</th>
                                <th>Invoice</th>
                                <th>Shop</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
            <div class="box-footer">
                <div class="row">
                    <div class="col-md-4"><strong>Total Amount:</strong> <span id="totalAmount">Ksh 0.00</span></div>
                    <div class="col-md-4"><strong>Total Paid:</strong> <span id="totalPaid">Ksh 0.00</span></div>
                    <div class="col-md-4"><strong>Total Balance:</strong> <span id="totalBalance">Ksh 0.00</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

@includeIf('supplier.consignment')
@endsection

@push('scripts')
<script>
    let purchasesTable;

        $(function () {
        purchasesTable = $('#purchasesTable').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('payment.consignments.data') }}',
                data: function (d) {
                    d.status = $('#statusFilter').val();
                    d.supplier_id = $('#supplierFilter').val();
                    d.start_date = $('#startDateFilter').val();
                    d.end_date = $('#endDateFilter').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'supplier_name' },
                { data: 'supplier_phone', searchable: false },
                { data: 'product_name' },
                { data: 'invoice_number' },
                { data: 'shop_name' },
                { data: 'quantity', className: 'text-center', searchable: false },
                { data: 'total_amount', searchable: false },
                { data: 'amount_paid', searchable: false },
                { data: 'outstanding_balance', searchable: false },
                { data: 'status', searchable: false, sortable: false },
                { data: 'aksi', searchable: false, sortable: false }
            ]
        });

        $('#applyFilters').on('click', function () {
            purchasesTable.ajax.reload();
        });

        $('#resetFilters').on('click', function () {
            $('#statusFilter').val('');
            $('#supplierFilter').val('');
            $('#startDateFilter').val('');
            $('#endDateFilter').val('');
            purchasesTable.ajax.reload();
        });

        $('#purchasesTable').on('xhr.dt', function (e, settings, json) {
            const totals = json && json.totals ? json.totals : { total_amount: 0, total_paid: 0, total_balance: 0 };
            $('#totalAmount').text(formatCurrency(totals.total_amount));
            $('#totalPaid').text(formatCurrency(totals.total_paid));
            $('#totalBalance').text(formatCurrency(totals.total_balance));
        });

        $('#btn-print-purchases').on('click', function () {
            window.open(buildExportUrl('{{ route('payment.consignments.export-pdf') }}'), '_blank');
        });

        $('#btn-export-purchases').on('click', function () {
            window.location.href = buildExportUrl('{{ route('payment.consignments.export-excel') }}');
        });
    });

    function viewPurchase(supplierId, purchaseDetailId = null, pendingOnly = false) {
        $('#modal-consignment').modal('show');
        
        $('#consignment-loading').show();
        $('#consignment-content').hide();
        $('#paid-items-loading').show();
        $('#paid-items-table-wrapper').hide();
        $('#paid-items-empty').hide();
        $('#btn-export-pdf').hide();
        $('#btn-export-excel').hide();
        resetSelectedPurchase();

        // Always load ALL items without date filters
        let url = '{{ url("/supplier") }}/' + supplierId + '/consignment';
        const params = [];
        if (purchaseDetailId) {
            params.push('invoice_item_id=' + purchaseDetailId); // Keep parameter name for backward compatibility
        }
        if (pendingOnly) {
            params.push('pending_only=1');
        }
        // Do not add date filters - show all items
        if (params.length) {
            url += '?' + params.join('&');
        }

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                $('#consignment-loading').hide();
                
                if (response && response.supplier && response.consignment) {
                    $('#consignment-supplier-name').text(response.supplier.nama || 'N/A');
                    $('#consignment-supplier-phone').text(response.supplier.telepon || 'N/A');
                    $('#consignment-supplier-address').text(response.supplier.alamat || 'N/A');
                    
                    $('#consignment-total').text('Ksh ' + parseFloat(response.consignment.total || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-paid').text('Ksh ' + parseFloat(response.consignment.paid || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-pending').text('Ksh ' + parseFloat(response.consignment.pending || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    
                    let status = 'Not paid';
                    let statusClass = 'default';
                    if (response.consignment.paid > 0) {
                        if (response.consignment.pending <= 0) {
                            status = 'Paid';
                            statusClass = 'success';
                        } else {
                            status = 'Partially paid';
                            statusClass = 'warning';
                        }
                    }
                    $('#consignment-status-badge').text(status).removeClass('label-default label-success label-warning').addClass('label-' + statusClass);
                    
                    renderSelectedPurchase(response.selected_item || null);

                    // Get ALL items - use all_items if available, otherwise combine paid and pending
                    let allItems = [];
                    if (response.all_items && response.all_items.length > 0) {
                        // Use the new all_items array which contains everything
                        allItems = response.all_items;
                    } else {
                        // Fallback: combine paid and pending items (backward compatibility)
                        if (response.paid_items && response.paid_items.length > 0) {
                            allItems = allItems.concat(response.paid_items);
                        }
                        if (response.pending_items && response.pending_items.length > 0) {
                            // Remove duplicates based on id
                            let existingIds = new Set(allItems.map(item => item.id));
                            response.pending_items.forEach(function(item) {
                                if (!existingIds.has(item.id)) {
                                    allItems.push(item);
                                }
                            });
                        }
                    }
                    
                    if (allItems && allItems.length > 0) {
                        loadPaidItems(allItems, supplierId);
                    } else {
                        $('#paid-items-loading').hide();
                        $('#paid-items-empty').show();
                        $('#paid-items-table-wrapper').hide();
                        $('#btn-export-pdf').hide();
                        $('#btn-export-excel').hide();
                    }
                    
                    $('#consignment-content').show();
                } else {
                    alert('Invalid response format. Please try again.');
                    $('#consignment-loading').hide();
                    $('#consignment-content').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading consignment:', xhr, status, error);
                $('#consignment-loading').hide();
                
                let errorMsg = 'Unable to load consignment data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg += ': ' + xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg += ': Supplier not found';
                } else if (xhr.status === 500) {
                    errorMsg += ': Server error';
                }
                
                alert(errorMsg);
                $('#consignment-content').show();
            }
        });
    }

    function loadPaidItems(items, supplierId) {
        $('#paid-items-loading').hide();
        $('#paid-items-empty').hide();
        $('#paid-items-tbody').empty();
        
        // Sort items by date (most recent first)
        items.sort(function(a, b) {
            let dateA = new Date(a.created_at || a.payment_date || '1900-01-01');
            let dateB = new Date(b.created_at || b.payment_date || '1900-01-01');
            return dateB - dateA;
        });
        
        let totalAmount = 0;
        
        items.forEach(function(item, index) {
            totalAmount += parseFloat(item.total_amount || 0);
            
            // Format date for display
            let displayDate = item.created_at || item.payment_date || 'N/A';
            if (displayDate !== 'N/A' && displayDate) {
                let dateObj = new Date(displayDate);
                if (!isNaN(dateObj.getTime())) {
                    displayDate = dateObj.toLocaleDateString('en-GB'); // dd/mm/yyyy format
                }
            }
            
            // Calculate buying price (unit price)
            let buyingPrice = parseFloat(item.unit_price || 0);
            if (buyingPrice === 0 && item.quantity > 0) {
                buyingPrice = parseFloat(item.total_amount || 0) / parseFloat(item.quantity || 1);
            }
            
            let row = '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td>' + (item.invoice_number || 'N/A') + '</td>' +
                '<td>' + displayDate + '</td>' +
                '<td>' + (item.product_name || 'N/A') + (item.product_code ? ' (' + item.product_code + ')' : '') + '</td>' +
                '<td>' + (item.quantity || 0) + '</td>' +
                '<td>Ksh ' + buyingPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td>Ksh ' + parseFloat(item.total_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '</tr>';
            
            $('#paid-items-tbody').append(row);
        });
        
        $('#paid-items-total').text('Ksh ' + totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#paid-items-table-wrapper').show();
        $('#btn-export-pdf').attr('data-supplier-id', supplierId).show();
        $('#btn-export-excel').attr('data-supplier-id', supplierId).show();
    }

    $(document).on('click', '#btn-export-pdf', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            window.open('{{ url("/supplier") }}/' + supplierId + '/consignment/export-pdf', '_blank');
        }
    });

    $(document).on('click', '#btn-export-excel', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            window.location.href = '{{ url("/supplier") }}/' + supplierId + '/consignment/export-excel';
        }
    });

    function buildExportUrl(baseUrl) {
        const params = [];
        const status = $('#statusFilter').val();
        const supplier = $('#supplierFilter').val();
        const startDate = $('#startDateFilter').val();
        const endDate = $('#endDateFilter').val();

        if (status) params.push('status=' + encodeURIComponent(status));
        if (supplier) params.push('supplier_id=' + encodeURIComponent(supplier));
        if (startDate) params.push('start_date=' + encodeURIComponent(startDate));
        if (endDate) params.push('end_date=' + encodeURIComponent(endDate));

        if (params.length) {
            return baseUrl + '?' + params.join('&');
        }
        return baseUrl;
    }

    function formatCurrency(value) {
        const amount = parseFloat(value || 0);
        return 'Ksh ' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function resetSelectedPurchase() {
        $('#selected-consignment-box').hide();
        $('#selected-consignment-product').text('-');
        $('#selected-consignment-invoice').text('-');
        $('#selected-consignment-quantity').text('-');
        $('#selected-consignment-total').text('-');
        $('#selected-consignment-paid').text('-');
        $('#selected-consignment-balance').text('-');
        $('#selected-consignment-status').text('-').removeClass('label-success label-warning label-danger').addClass('label-default');
    }

    function renderSelectedPurchase(item) {
        if (!item) {
            resetSelectedPurchase();
            return;
        }

        $('#selected-consignment-box').show();
        $('#selected-consignment-product').text((item.product_name || 'N/A') + (item.product_code ? ' (' + item.product_code + ')' : ''));
        $('#selected-consignment-invoice').text(item.invoice_number || 'N/A');
        $('#selected-consignment-quantity').text(item.quantity || 0);
        $('#selected-consignment-total').text('Ksh ' + parseFloat(item.total_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#selected-consignment-paid').text('Ksh ' + parseFloat(item.amount_paid || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#selected-consignment-balance').text('Ksh ' + parseFloat(item.balance || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

        const statusBadge = $('#selected-consignment-status');
        statusBadge.removeClass('label-success label-warning label-danger label-default');
        let statusClass = 'label-danger';
        const statusText = (item.status || 'Not paid').toString();
        if (statusText.toLowerCase() === 'paid') {
            statusClass = 'label-success';
        } else if (statusText.toLowerCase() === 'partially paid') {
            statusClass = 'label-warning';
        }
        statusBadge.addClass(statusClass).text(statusText);
    }
</script>
@endpush

