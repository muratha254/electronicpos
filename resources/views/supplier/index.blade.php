@extends('layouts.master')

@section('title')
    Suppliers
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Suppliers</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                @php($u = auth()->user())
                @if($u && ($u->hasRole('admin') || $u->can_create))
                <button onclick="addForm('{{ route('supplier.store') }}')" class="btn btn-success btn-flat"><i class="fa fa-plus-circle"></i> Add New Supplier</button>
                @endif
            </div>
            <div class="box-body table-responsive">
                <table id="supplier-table" class="table table-stiped table-bordered table-hover">
                    <thead>
                        <th width="5%">#</th>
                        <th>Name</th>
                        <th>Telephone</th>
                        <th>Address</th>
                         <th>Email</th>
                        <th width="15%"><i class="fa fa-cog"></i></th>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('supplier.form')
@includeIf('supplier.consignment')
@endsection

@push('scripts')
<script>
    let table;

    $(function () {
        // Only initialize DataTable on the main supplier table, not modal tables
        table = $('#supplier-table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('supplier.data') }}',
            },
            columns: [
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'nama'},
                {data: 'telepon'},
                {data: 'alamat'},
                {data: 'email'},
                {data: 'aksi', searchable: false, sortable: false},
            ]
        });

        $('#modal-form').validator().on('submit', function (e) {
            if (! e.preventDefault()) {
                $.post($('#modal-form form').attr('action'), $('#modal-form form').serialize())
                    .done((response) => {
                        $('#modal-form').modal('hide');
                        table.ajax.reload();
                    })
                    .fail((xhr) => {
                        let msg = 'Unable to save supplier.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            } else if (xhr.responseJSON.error) {
                                msg = xhr.responseJSON.error;
                            } else if (xhr.responseJSON.errors) {
                                msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
                            }
                        }
                        alert(msg);
                    });
            }
        });
    });

    function addForm(url) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Add Supplier');

        $('#modal-form form')[0].reset();
        $('#modal-form form').attr('action', url);
        $('#modal-form [name=_method]').val('post');
        $('#modal-form [name=nama]').focus();
    }

    function editForm(showUrl, updateUrl) {
        $('#modal-form').modal('show');
        $('#modal-form .modal-title').text('Edit Supplier');

        $('#modal-form form')[0].reset();
        $('#modal-form form').attr('action', updateUrl || showUrl);
        $('#modal-form [name=_method]').val('put');
        $('#modal-form [name=nama]').focus();

        $.get(showUrl)
            .done((response) => {
                $('#modal-form [name=nama]').val(response.nama);
                $('#modal-form [name=telepon]').val(response.telepon);
                $('#modal-form [name=alamat]').val(response.alamat);
                $('#modal-form [name=email]').val(response.email || '');
                $('#modal-form [name=opening_balance]').val(response.opening_balance || 0);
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
                .done((response) => {
                    table.ajax.reload();
                })
                .fail((errors) => {
                    alert('Unable to delete data');
                    return;
                });
        }
    }

    // Store the current consignment URL for filtering
    var currentConsignmentUrl = '';
    
    function viewConsignment(url) {
        // Store the base URL for filtering
        currentConsignmentUrl = url;
        
        // Prevent DataTables from initializing on modal tables
        // Make sure no DataTable is initialized on modal tables
        if ($.fn.DataTable.isDataTable('#consignment-info-table')) {
            $('#consignment-info-table').DataTable().destroy();
        }
        if ($.fn.DataTable.isDataTable('#consignment-summary-table')) {
            $('#consignment-summary-table').DataTable().destroy();
        }
        
        $('#modal-consignment').modal('show');
        $('#consignment-loading').show();
        $('#consignment-content').hide();
        
        // Reset date filters
        $('#consignment-start-date').val('');
        $('#consignment-end-date').val('');
        
        // Reset content
        $('#consignment-supplier-name').text('-');
        $('#consignment-supplier-phone').text('-');
        $('#consignment-supplier-address').text('-');
        $('#consignment-total').text('Ksh 0.00');
        $('#consignment-paid').text('Ksh 0.00');
        $('#consignment-pending').text('Ksh 0.00');
        resetSelectedConsignment();
        
        loadConsignmentData(url);
    }
    
    function loadConsignmentData(url) {
        // Get date filter values
        var startDate = $('#consignment-start-date').val();
        var endDate = $('#consignment-end-date').val();
        
        // Build URL with date parameters
        var urlWithParams = url;
        var params = [];
        if (startDate) {
            params.push('start_date=' + encodeURIComponent(startDate));
        }
        if (endDate) {
            params.push('end_date=' + encodeURIComponent(endDate));
        }
        if (params.length > 0) {
            urlWithParams += (url.indexOf('?') > -1 ? '&' : '?') + params.join('&');
        }
        
        $.ajax({
            url: urlWithParams,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('Consignment data received:', response);
                
                $('#consignment-loading').hide();
                
                if (response && response.supplier && response.consignment) {
                    // Populate supplier information
                    $('#consignment-supplier-name').text(response.supplier.nama || 'N/A');
                    $('#consignment-supplier-phone').text(response.supplier.telepon || 'N/A');
                    $('#consignment-supplier-address').text(response.supplier.alamat || 'N/A');
                    
                    // Populate consignment information
                    let total = parseFloat(response.consignment.total || 0);
                    let paid = parseFloat(response.consignment.paid || 0);
                    let pending = parseFloat(response.consignment.pending || 0);
                    
                    $('#consignment-total').text('Ksh ' + total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-paid').text('Ksh ' + paid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    $('#consignment-pending').text('Ksh ' + pending.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    
                    // Update badge color based on pending amount
                    let pendingBadge = $('#consignment-pending-badge');
                    if (pending > 0) {
                        pendingBadge.removeClass('label-success').addClass('label-warning');
                    } else {
                        pendingBadge.removeClass('label-warning').addClass('label-success');
                    }

                    // Update overall status badge
                    let statusText = (response.consignment.status || '').toString();
                    let statusBadge = $('#consignment-status-badge');
                    statusBadge.removeClass('label-success label-warning label-danger label-default');
                    if (statusText.toLowerCase() === 'paid') {
                        statusBadge.addClass('label-success');
                    } else if (statusText.toLowerCase() === 'partially paid') {
                        statusBadge.addClass('label-warning');
                    } else {
                        statusBadge.addClass('label-danger');
                        statusText = statusText || 'Not paid';
                    }
                    statusBadge.text(statusText);
                    
                    renderSelectedConsignment(response.selected_item || null);

                    // Load paid items
                    if (response.paid_items && response.paid_items.length > 0) {
                        loadPaidItems(response.paid_items, response.supplier.id);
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
                $('#consignment-content').show(); // Show empty content
            }
        });
    }
    
    // Handle filter button click
    $(document).on('click', '#btn-filter-consignment', function() {
        if (currentConsignmentUrl) {
            $('#consignment-loading').show();
            $('#consignment-content').hide();
            loadConsignmentData(currentConsignmentUrl);
        }
    });
    
    // Handle clear filter button click
    $(document).on('click', '#btn-clear-filter', function() {
        $('#consignment-start-date').val('');
        $('#consignment-end-date').val('');
        if (currentConsignmentUrl) {
            $('#consignment-loading').show();
            $('#consignment-content').hide();
            loadConsignmentData(currentConsignmentUrl);
        }
    });
    
    function loadPaidItems(items, supplierId) {
        $('#paid-items-loading').hide();
        $('#paid-items-empty').hide();
        $('#paid-items-tbody').empty();
        
        let totalPaid = 0;
        
        items.forEach(function(item, index) {
            totalPaid += parseFloat(item.amount_paid || 0);
            
            let row = '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td>' + (item.product_code || 'N/A') + '</td>' +
                '<td>' + (item.product_name || 'N/A') + '</td>' +
                '<td>' + (item.quantity || 0) + '</td>' +
                '<td>Ksh ' + parseFloat(item.unit_price || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td>Ksh ' + parseFloat(item.total_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td>Ksh ' + parseFloat(item.amount_paid || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td>Ksh ' + parseFloat(item.balance || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                '<td><span class="label label-' + (item.balance == 0 ? 'success' : 'warning') + '">' + (item.status || 'N/A') + '</span></td>' +
                '<td>' + (item.payment_date || 'N/A') + '</td>' +
                '</tr>';
            
            $('#paid-items-tbody').append(row);
        });
        
        $('#paid-items-total').text('Ksh ' + totalPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#paid-items-table-wrapper').show();
        $('#btn-export-pdf').attr('data-supplier-id', supplierId).show();
        $('#btn-export-excel').attr('data-supplier-id', supplierId).show();
    }
    
    // Handle PDF export
    $(document).on('click', '#btn-export-pdf', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            // Get current date filter values
            let startDate = $('#consignment-start-date').val();
            let endDate = $('#consignment-end-date').val();
            
            // Build URL with date parameters
            let url = '{{ url("/supplier") }}/' + supplierId + '/consignment/export-pdf';
            let params = [];
            if (startDate) {
                params.push('start_date=' + encodeURIComponent(startDate));
            }
            if (endDate) {
                params.push('end_date=' + encodeURIComponent(endDate));
            }
            if (params.length > 0) {
                url += '?' + params.join('&');
            }
            
            window.open(url, '_blank');
        }
    });
    
    // Handle Excel export
    $(document).on('click', '#btn-export-excel', function() {
        let supplierId = $(this).attr('data-supplier-id');
        if (supplierId) {
            // Get current date filter values
            let startDate = $('#consignment-start-date').val();
            let endDate = $('#consignment-end-date').val();
            
            // Build URL with date parameters
            let url = '{{ url("/supplier") }}/' + supplierId + '/consignment/export-excel';
            let params = [];
            if (startDate) {
                params.push('start_date=' + encodeURIComponent(startDate));
            }
            if (endDate) {
                params.push('end_date=' + encodeURIComponent(endDate));
            }
            if (params.length > 0) {
                url += '?' + params.join('&');
            }
            
            window.location.href = url;
        }
    });

    function resetSelectedConsignment() {
        $('#selected-consignment-box').hide();
        $('#selected-consignment-product').text('-');
        $('#selected-consignment-invoice').text('-');
        $('#selected-consignment-quantity').text('-');
        $('#selected-consignment-total').text('-');
        $('#selected-consignment-paid').text('-');
        $('#selected-consignment-balance').text('-');
        $('#selected-consignment-status').text('-').removeClass('label-success label-warning label-danger').addClass('label-default');
    }

    function renderSelectedConsignment(item) {
        if (!item) {
            resetSelectedConsignment();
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