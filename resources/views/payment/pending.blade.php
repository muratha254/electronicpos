@extends('layouts.master')

@section('title')
    Pending Payments
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Pending Payments</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Pending Supplier Payments</h3>
                <div class="box-tools">
                    <button id="btn-export-pending-pdf" class="btn btn-danger btn-sm"><i class="fa fa-file-pdf-o"></i> Export PDF</button>
                    <button id="btn-print-pending" class="btn btn-default btn-sm"><i class="fa fa-print"></i> Print</button>
                </div>
            </div>
            <div class="box-body">
                <div class="row" id="pending-filter-row" style="margin-bottom: 15px;">
                    <div class="col-md-3">
                        <label>From Date</label>
                        <input type="date" id="startDateFilter" class="form-control input-sm">
                    </div>
                    <div class="col-md-3">
                        <label>To Date</label>
                        <input type="date" id="endDateFilter" class="form-control input-sm">
                    </div>
                    <div class="col-md-2" style="margin-top: 24px;">
                        <button id="applyFilters" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Apply Filters</button>
                        <button id="resetFilters" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> Reset</button>
                    </div>
                </div>
            </div>
            <div class="box-body table-responsive">
                <table id="pendingTable" class="table table-stiped table-bordered table-hover">
                    <thead>
                        <th width="3%"><input type="checkbox" id="selectAllRows"></th>
                        <th width="5%">#</th>
                        <th>Supplier Name</th>
                        <th>Phone</th>
                        <th>Total Pending</th>
                        <th>Items</th>
                        <th width="15%"><i class="fa fa-cog"></i></th>
                    </thead>
                    <tfoot>
                        <tr>
                            <th></th>
                            <th colspan="3">Total Pending</th>
                            <th id="totalPending"></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('supplier.consignment')
@endsection

@push('scripts')
<script>
    let table;

    $(function () {
        table = $('#pendingTable').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('payment.pending.data') }}',
                data: function (d) {
                    d.start_date = $('#startDateFilter').val();
                    d.end_date = $('#endDateFilter').val();
                }
            },
            columns: [
                { data: 'checkbox', searchable: false, sortable: false, orderable: false },
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'supplier_name' },
                { data: 'supplier_phone' },
                { data: 'total_pending', searchable: false },
                { data: 'item_count', searchable: false },
                { data: 'aksi', searchable: false, sortable: false },
            ],
            footerCallback: function (row, data, start, end, display) {
                var api = this.api(), data;
                var intVal = function (i) {
                    return typeof i === 'string' ?
                        i.replace(/[^\d.-]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                totalPending = api.column(4).data().reduce(function (a, b) {
                    var numA = intVal(a);
                    var numB = intVal(b);
                    return numA + numB;
                }, 0);

                $('#totalPending').html('ksh ' + totalPending.toLocaleString('en-US'));
            },
        });
        
        $('#applyFilters').on('click', function () {
            table.ajax.reload();
        });

        $('#resetFilters').on('click', function () {
            $('#startDateFilter').val('');
            $('#endDateFilter').val('');
            table.ajax.reload();
        });

        // Select all rows checkbox
        $('#selectAllRows').on('change', function() {
            $('.row-checkbox').prop('checked', $(this).prop('checked'));
        });

        // Handle individual checkbox changes
        $(document).on('change', '.row-checkbox', function() {
            // Update select all checkbox state
            const totalCheckboxes = $('.row-checkbox').length;
            const checkedCheckboxes = $('.row-checkbox:checked').length;
            $('#selectAllRows').prop('checked', totalCheckboxes === checkedCheckboxes);
        });

        $('#btn-export-pending-pdf').on('click', function () {
            const selectedIds = $('.row-checkbox:checked').map(function() {
                return $(this).data('supplier-id');
            }).get();
            const url = buildPendingExportUrl('{{ route('payment.pending.export-pdf') }}', selectedIds);
            window.location.href = url;
        });

        $('#btn-print-pending').on('click', function () {
            const selectedIds = $('.row-checkbox:checked').map(function() {
                return $(this).data('supplier-id');
            }).get();
            window.open(buildPendingExportUrl('{{ route('payment.pending.export-pdf') }}', selectedIds), '_blank');
        });
    });
    
    function buildPendingExportUrl(baseUrl, supplierIds) {
        const params = [];
        const startDate = $('#startDateFilter').val();
        const endDate = $('#endDateFilter').val();

        // Add selected supplier IDs
        if (supplierIds && supplierIds.length > 0) {
            supplierIds.forEach(function(id) {
                params.push('supplier_ids[]=' + encodeURIComponent(id));
            });
        }
        if (startDate) params.push('start_date=' + encodeURIComponent(startDate));
        if (endDate) params.push('end_date=' + encodeURIComponent(endDate));

        if (params.length) {
            return baseUrl + '?' + params.join('&');
        }
        return baseUrl;
    }

    function viewPurchase(supplierId, purchaseDetailId = null, pendingOnly = false) {
        $('#modal-consignment').modal('show');
        
        // Reset modal content
        $('#consignment-loading').show();
        $('#consignment-content').hide();
        
        // Reset purchase items section - show loading initially
        $('#paid-items-loading').show().css('display', 'block');
        $('#paid-items-table-wrapper').hide();
        $('#paid-items-empty').hide();
        $('#paid-items-tbody').empty();
        $('#btn-export-pdf').hide();
        $('#btn-export-excel').hide();
        
        resetSelectedPurchase();
        
        // Load supplier purchase data - Always load ALL items without date filters
        let url = '{{ url("/supplier") }}/' + supplierId + '/consignment';
        const params = [];
        if (purchaseDetailId) {
            params.push('invoice_item_id=' + purchaseDetailId); // Keep parameter name for backward compatibility
        }
        // Do not add pending_only filter - we want ALL items to be shown
        // Do not add date filters - show all items
        if (params.length) {
            url += '?' + params.join('&');
        }

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('=== AJAX SUCCESS RESPONSE ===');
                console.log('Response received:', response);
                console.log('Response type:', typeof response);
                console.log('Response is array:', Array.isArray(response));
                console.log('Response has supplier:', !!response.supplier);
                console.log('Response has consignment:', !!response.consignment);
                console.log('Response all_items:', response.all_items);
                console.log('Response all_items count:', response.all_items ? response.all_items.length : 0);
                console.log('Response pending_items:', response.pending_items);
                console.log('Response pending_items count:', response.pending_items ? response.pending_items.length : 0);
                
                // Always hide loading and show content area
                $('#consignment-loading').hide();
                var $content = $('#consignment-content');
                $content.removeAttr('style').css('display', 'block').show();
                
                // Set a timeout to force hide loading spinner if it gets stuck
                setTimeout(function() {
                    var $loading = $('#paid-items-loading');
                    if ($loading.is(':visible')) {
                        console.warn('Loading spinner still visible after 3 seconds, forcing hide...');
                        $loading.hide().css('display', 'none');
                        if ($('#paid-items-tbody tr').length === 0) {
                            $('#paid-items-empty').show();
                        }
                    }
                }, 3000);
                
                if (response && response.supplier && response.consignment) {
                    console.log('Response is valid, populating modal...');
                    console.log('Supplier name:', response.supplier.nama);
                    console.log('Consignment total:', response.consignment.total);
                    console.log('Consignment pending:', response.consignment.pending);
                    // Populate supplier information
                    $('#consignment-supplier-name').text(response.supplier.nama || 'N/A');
                    $('#consignment-supplier-phone').text(response.supplier.telepon || 'N/A');
                    $('#consignment-supplier-address').text(response.supplier.alamat || 'N/A');
                    
                    // Hide total and paid rows (only show pending and status)
                    $('#consignment-total-row').hide();
                    $('#consignment-paid-row').hide();
                    
                    // Populate consignment summary (only pending and status are visible)
                    $('#consignment-total').text('Ksh ' + parseFloat(response.consignment.total || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-paid').text('Ksh ' + parseFloat(response.consignment.paid || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-pending').text('Ksh ' + parseFloat(response.consignment.pending || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    
                    // Update status badge - use status from server response
                    let status = response.consignment.status || 'Not paid';
                    let statusClass = 'default';
                    
                    // Map status to appropriate badge class
                    if (status.toLowerCase() === 'paid') {
                        statusClass = 'success';
                    } else if (status.toLowerCase() === 'partially paid') {
                        statusClass = 'warning';
                    } else {
                        // Not paid or any other status
                        statusClass = 'default';
                    }
                    
                    $('#consignment-status-badge').text(status).removeClass('label-default label-success label-warning label-danger').addClass('label-' + statusClass);
                    
                    console.log('=== RENDERING SELECTED PURCHASE ===');
                    console.log('response.selected_item:', response.selected_item);
                    renderSelectedPurchase(response.selected_item || null);

                    // Get items to display - use all_items to show ALL purchase items
                    let itemsToDisplay = [];
                    
                    console.log('=== CHECKING RESPONSE FOR ITEMS ===');
                    console.log('Full response:', response);
                    console.log('response.pending_items:', response.pending_items);
                    console.log('response.pending_items type:', typeof response.pending_items);
                    console.log('response.pending_items isArray:', Array.isArray(response.pending_items));
                    if (response.pending_items) {
                        if (Array.isArray(response.pending_items)) {
                            console.log('response.pending_items length:', response.pending_items.length);
                        } else {
                            console.log('response.pending_items keys:', Object.keys(response.pending_items));
                        }
                    }
                    
                    console.log('response.all_items:', response.all_items);
                    console.log('response.all_items type:', typeof response.all_items);
                    console.log('response.all_items isArray:', Array.isArray(response.all_items));
                    if (response.all_items) {
                        if (Array.isArray(response.all_items)) {
                            console.log('response.all_items length:', response.all_items.length);
                        } else {
                            console.log('response.all_items keys:', Object.keys(response.all_items));
                        }
                    }
                    
                    // For pending payments page, show ALL items (not just pending) so user can see all purchases
                    // The controller returns all_items as an array
                    if (response.all_items) {
                        if (Array.isArray(response.all_items)) {
                            itemsToDisplay = response.all_items;
                            console.log('✓ Using all_items (array):', itemsToDisplay.length);
                        } else if (typeof response.all_items === 'object' && response.all_items !== null) {
                            // Convert object/collection to array
                            itemsToDisplay = Object.values(response.all_items);
                            console.log('✓ Using all_items (converted from object):', itemsToDisplay.length);
                        }
                    }
                    
                    // Fallback to pending_items if all_items is empty
                    if (itemsToDisplay.length === 0 && response.pending_items) {
                        if (Array.isArray(response.pending_items)) {
                            itemsToDisplay = response.pending_items;
                            console.log('✓ Using pending_items (array):', itemsToDisplay.length);
                        } else if (typeof response.pending_items === 'object' && response.pending_items !== null) {
                            itemsToDisplay = Object.values(response.pending_items);
                            console.log('✓ Using pending_items (converted from object):', itemsToDisplay.length);
                        }
                    }
                    
                    if (itemsToDisplay.length === 0) {
                        console.log('✗ No items found in response');
                        console.log('Response keys:', Object.keys(response));
                    }
                    
                    console.log('Items to display:', itemsToDisplay.length);
                    console.log('First item sample:', itemsToDisplay.length > 0 ? itemsToDisplay[0] : 'No items');
                    
                    // Always hide loading immediately - force it
                    var $loading = $('#paid-items-loading');
                    $loading.hide();
                    $loading.css('display', 'none');
                    console.log('Loading element hidden, display:', $loading.css('display'), 'visible:', $loading.is(':visible'));
                    
                    if (itemsToDisplay && itemsToDisplay.length > 0) {
                        console.log('✓ Loading items into table...');
                        try {
                            loadPurchaseItems(itemsToDisplay, supplierId);
                        } catch (error) {
                            console.error('✗ Error in loadPurchaseItems:', error);
                            console.error('Error stack:', error.stack);
                            $loading.hide().css('display', 'none');
                            $('#paid-items-empty').show().html('<p class="text-danger">Error loading items: ' + error.message + '</p>');
                            $('#paid-items-table-wrapper').hide();
                        }
                    } else {
                        console.log('✗ No items to display, showing empty message');
                        $loading.hide().css('display', 'none');
                        $('#paid-items-empty').show().css('display', 'block');
                        $('#paid-items-table-wrapper').hide();
                        $('#btn-export-pdf').hide();
                        $('#btn-export-excel').hide();
                    }
                    
                    console.log('About to show content');
                    // Content should already be shown above, but ensure it's visible
                    $content.css('display', 'block').show();
                    
                    console.log('Content manipulation complete');
                    console.log('Loading hidden:', !$('#consignment-loading').is(':visible'));
                    console.log('Content visible:', $content.is(':visible'));
                    console.log('Content display style:', $content.css('display'));
                    console.log('Content height:', $content.height());
                    console.log('Content innerHTML length:', $content[0] ? $content[0].innerHTML.length : 0);
                    
                    // Verify content has data
                    var supplierName = $('#consignment-supplier-name').text();
                    var pendingAmount = $('#consignment-pending').text();
                    console.log('Supplier name in DOM:', supplierName);
                    console.log('Pending amount in DOM:', pendingAmount);
                    
                    // Check if modal is actually visible
                    var $modal = $('#modal-consignment');
                    console.log('Modal visible:', $modal.is(':visible'));
                    console.log('Modal has class "in":', $modal.hasClass('in'));
                    console.log('Modal display:', $modal.css('display'));
                    
                    // Force show content one more time after modal is fully shown
                    $modal.on('shown.bs.modal', function() {
                        console.log('Modal fully shown event fired');
                        $content.css('display', 'block');
                        $content.show();
                        console.log('Content forced to show after modal shown');
                    });
                    
                    // If still not visible, try one more time after a brief delay
                    setTimeout(function() {
                        if (!$content.is(':visible') || $content.height() === 0) {
                            console.warn('Content still not properly visible, applying force display');
                            $content.css({
                                'display': 'block',
                                'visibility': 'visible'
                            });
                            // Also try to trigger modal shown event manually
                            $modal.trigger('shown.bs.modal');
                        }
                    }, 200);
                } else {
                    console.error('Invalid response format:', response);
                    console.error('Response keys:', response ? Object.keys(response) : 'null');
                    
                    // Show content even if response is invalid, with error message
                    $content.css('display', 'block').show();
                    
                    // Populate with error message or default values
                    $('#consignment-supplier-name').text('Error loading data');
                    $('#consignment-supplier-phone').text('-');
                    $('#consignment-supplier-address').text('-');
                    $('#consignment-pending').text('Ksh 0.00');
                    $('#consignment-status-badge').text('Error').removeClass().addClass('label label-danger');
                    
                    $('#paid-items-loading').hide();
                    $('#paid-items-empty').show().html('<p class="text-danger">Unable to load purchase data. Please check console for details.</p>');
                    $('#paid-items-table-wrapper').hide();
                    
                    let errorMsg = 'Invalid response format. ';
                    if (response && response.error) {
                        errorMsg += response.error;
                    } else if (response && response.message) {
                        errorMsg += response.message;
                    } else {
                        errorMsg += 'Missing supplier or consignment data.';
                    }
                    console.error('Error details:', errorMsg);
                    // Don't show alert, just log to console
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading purchase data:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    error: error,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON
                });
                
                // Hide loading and show content with error message
                $('#consignment-loading').hide();
                var $content = $('#consignment-content');
                $content.removeAttr('style').css('display', 'block').show();
                
                // Populate with error information
                $('#consignment-supplier-name').text('Error loading supplier data');
                $('#consignment-supplier-phone').text('-');
                $('#consignment-supplier-address').text('-');
                $('#consignment-pending').text('Ksh 0.00');
                $('#consignment-status-badge').text('Error').removeClass().addClass('label label-danger');
                
                $('#paid-items-loading').hide();
                $('#paid-items-empty').show().html('<p class="text-danger">Unable to load purchase data. Status: ' + xhr.status + ' - ' + error + '</p>');
                $('#paid-items-table-wrapper').hide();
                
                let errorMsg = 'Unable to load purchase data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg += ': ' + xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg += ': Supplier not found';
                } else if (xhr.status === 500) {
                    errorMsg += ': Server error - Check Laravel logs';
                } else {
                    errorMsg += ': ' + error;
                }
                
                console.error('Full error message:', errorMsg);
                // Don't show alert, just log to console
            }
        });
    }
    
    function loadPurchaseItems(items, supplierId) {
        console.log('=== loadPurchaseItems FUNCTION CALLED ===');
        console.log('Items parameter:', items);
        console.log('Items length:', items ? items.length : 'null/undefined');
        console.log('Items is array:', Array.isArray(items));
        console.log('First item sample:', items && items.length > 0 ? items[0] : 'No items');
        
        // Get references to elements
        var $loading = $('#paid-items-loading');
        var $empty = $('#paid-items-empty');
        var $tableWrapper = $('#paid-items-table-wrapper');
        var $tbody = $('#paid-items-tbody');
        
        // Hide loading immediately - use multiple methods to ensure it's hidden
        $loading.hide();
        $loading.css('display', 'none');
        console.log('Loading hidden - display:', $loading.css('display'), 'visible:', $loading.is(':visible'));
        
        $empty.hide();
        $tbody.empty();
        
        if (!items || !Array.isArray(items) || items.length === 0) {
            console.log('✗ No items to display - showing empty message');
            $loading.hide().css('display', 'none');
            $empty.show().css('display', 'block');
            $tableWrapper.hide();
            console.log('=== loadPurchaseItems END (no items) ===');
            return;
        }
        
        console.log('✓ Processing', items.length, 'items...');
        
        // Sort items by date (most recent first)
        items.sort(function(a, b) {
            let dateA = new Date(a.date_in || a.created_at || a.payment_date || '1900-01-01');
            let dateB = new Date(b.date_in || b.created_at || b.payment_date || '1900-01-01');
            return dateB - dateA;
        });
        
        let totalAmount = 0;
        let rowCount = 0;
        
        console.log('Starting forEach loop with', items.length, 'items');
        console.log('First item sample:', items[0]);
        
        items.forEach(function(item, index) {
            console.log('Processing item', index + 1, ':', item);
            
            // Use total_amount from controller response (which is the subtotal)
            let itemTotal = parseFloat(item.total_amount || item.subtotal || 0);
            totalAmount += itemTotal;
            
            // Format date for display - controller returns created_at as Y-m-d string
            let displayDate = item.created_at || item.date_in || item.payment_date || 'N/A';
            if (displayDate !== 'N/A' && displayDate) {
                let dateObj = new Date(displayDate);
                if (!isNaN(dateObj.getTime())) {
                    displayDate = dateObj.toLocaleDateString('en-GB'); // dd/mm/yyyy format
                }
            }
            
            // Get purchase number - controller returns invoice_number which is the purchase number
            let purchaseNumber = item.invoice_number || item.purchaseNumber || item.purchase_number || 'PUR-N/A';
            
            // Get product name - controller returns product_name
            let productName = item.product_name || 'N/A';
            if (item.product_code && productName !== 'N/A') {
                productName += ' (' + item.product_code + ')';
            }
            
            // Get quantity - controller returns quantity
            let quantity = parseFloat(item.quantity || item.jumlah || 0);
            
            // Get buying price - controller returns unit_price (which is harga_beli)
            let buyingPrice = parseFloat(item.unit_price || item.harga_beli || 0);
            if (buyingPrice === 0 && quantity > 0) {
                buyingPrice = itemTotal / quantity;
            }
            
            console.log('Item', index + 1, 'processed:', {
                purchaseNumber: purchaseNumber,
                productName: productName,
                quantity: quantity,
                buyingPrice: buyingPrice,
                itemTotal: itemTotal
            });
            
            let row = '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td>' + purchaseNumber + '</td>' +
                '<td>' + displayDate + '</td>' +
                '<td>' + productName + '</td>' +
                '<td>' + quantity.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0}) + '</td>' +
                '<td>Ksh ' + buyingPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td>Ksh ' + itemTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '</tr>';
            
            $('#paid-items-tbody').append(row);
            rowCount++;
            console.log('Row', rowCount, 'appended. Table body now has', $('#paid-items-tbody tr').length, 'rows');
        });
        
        console.log('forEach loop completed. Total rows:', rowCount, 'Total amount:', totalAmount);
        
        console.log('Total amount calculated:', totalAmount);
        console.log('Rows added to table:', items.length);
        
        // Update total
        $('#paid-items-total').text('Ksh ' + totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        
        // Hide loading and show table - use multiple methods to ensure visibility
        var $loading = $('#paid-items-loading');
        $loading.hide();
        $loading.css('display', 'none');
        console.log('Loading hidden, display:', $loading.css('display'));
        
        $('#paid-items-empty').hide();
        
        var $tableWrapper = $('#paid-items-table-wrapper');
        $tableWrapper.css('display', 'block');
        $tableWrapper.show();
        console.log('Table wrapper shown, display:', $tableWrapper.css('display'), 'visible:', $tableWrapper.is(':visible'));
        
        $('#btn-export-pdf').attr('data-supplier-id', supplierId).show();
        $('#btn-export-excel').attr('data-supplier-id', supplierId).show();
        
        // Force show after a small delay if still not visible
        setTimeout(function() {
            if ($loading.is(':visible')) {
                console.warn('Loading still visible after timeout, forcing hide...');
                $loading.hide().css('display', 'none');
            }
            if (!$tableWrapper.is(':visible')) {
                console.warn('Table still not visible, forcing display...');
                $tableWrapper.css({
                    'display': 'block',
                    'visibility': 'visible'
                }).show();
            }
        }, 100);
    }
    
    // Handle PDF export - export only pending items (what's shown in the view)
    $(document).on('click', '#btn-export-pdf', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            // Export only pending items by passing pending_only=1 parameter
            window.open('{{ url("/supplier") }}/' + supplierId + '/consignment/export-pdf?pending_only=1', '_blank');
        }
    });
    
    // Handle Excel export - export only pending items (what's shown in the view)
    $(document).on('click', '#btn-export-excel', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            // Export only pending items by passing pending_only=1 parameter
            window.location.href = '{{ url("/supplier") }}/' + supplierId + '/consignment/export-excel?pending_only=1';
        }
    });

    function resetSelectedPurchase() {
        $('#selected-consignment-box').hide();
        $('#selected-consignment-supplier-name').text('-');
        $('#selected-consignment-shop').text('-');
        $('#selected-consignment-date').text('-');
        $('#selected-consignment-product').text('-');
        $('#selected-consignment-invoice').text('-');
        $('#selected-consignment-quantity').text('-');
        $('#selected-consignment-buying-price').text('-');
        $('#selected-consignment-total').text('-');
        $('#selected-consignment-paid').text('-');
        $('#selected-consignment-balance').text('-');
        $('#selected-consignment-status').text('-').removeClass('label-success label-warning label-danger').addClass('label-default');
    }

    function renderSelectedPurchase(item) {
        console.log('=== renderSelectedPurchase CALLED ===');
        console.log('Item parameter:', item);
        
        if (!item) {
            console.log('No item provided, resetting...');
            resetSelectedPurchase();
            return;
        }

        console.log('Item data:', {
            supplier_name: item.supplier_name,
            shop_name: item.shop_name,
            date: item.date,
            created_at: item.created_at,
            buying_price: item.buying_price,
            unit_price: item.unit_price
        });

        $('#selected-consignment-box').show();
        
        // Populate supplier name
        let supplierName = item.supplier_name || 'N/A';
        $('#selected-consignment-supplier-name').text(supplierName);
        console.log('Set supplier name to:', supplierName, 'Element found:', $('#selected-consignment-supplier-name').length > 0);
        
        // Populate shop name
        let shopName = item.shop_name || 'N/A';
        $('#selected-consignment-shop').text(shopName);
        console.log('Set shop name to:', shopName, 'Element found:', $('#selected-consignment-shop').length > 0);
        
        // Populate date - format the date if available
        let displayDate = item.date || item.created_at || 'N/A';
        if (displayDate !== 'N/A' && displayDate) {
            let dateObj = new Date(displayDate);
            if (!isNaN(dateObj.getTime())) {
                displayDate = dateObj.toLocaleDateString('en-GB'); // dd/mm/yyyy format
            }
        }
        $('#selected-consignment-date').text(displayDate);
        console.log('Set date to:', displayDate, 'Element found:', $('#selected-consignment-date').length > 0);
        
        // Populate product name
        $('#selected-consignment-product').text((item.product_name || 'N/A') + (item.product_code ? ' (' + item.product_code + ')' : ''));
        
        // Populate receipt number
        $('#selected-consignment-invoice').text(item.invoice_number || 'N/A');
        
        // Populate quantity
        $('#selected-consignment-quantity').text(item.quantity || 0);
        
        // Populate buying price
        let buyingPrice = parseFloat(item.buying_price || item.unit_price || 0);
        $('#selected-consignment-buying-price').text(buyingPrice > 0 ? 'Ksh ' + buyingPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '-');
        
        // Populate total
        $('#selected-consignment-total').text('Ksh ' + parseFloat(item.total_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        
        // Populate paid and balance (if these fields exist in the modal)
        if ($('#selected-consignment-paid').length) {
            $('#selected-consignment-paid').text('Ksh ' + parseFloat(item.amount_paid || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }
        if ($('#selected-consignment-balance').length) {
            $('#selected-consignment-balance').text('Ksh ' + parseFloat(item.balance || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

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

