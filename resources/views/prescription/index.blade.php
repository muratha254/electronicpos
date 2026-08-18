@extends('layouts.master')

@section('title')
    Prescriptions
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Prescriptions</li>
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
    /* Select2 styling for better visibility */
    .select2-container--default .select2-selection--single {
        height: 42px !important;
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        background-color: #fff !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px !important;
        padding-left: 12px !important;
        color: #333 !important;
        font-size: 14px !important;
        font-weight: 500 !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        top: 1px !important;
        right: 8px !important;
    }
    
    .select2-container--default .select2-dropdown {
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
    }
    
    .select2-container--default .select2-search--dropdown .select2-search__field {
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        padding: 8px 12px !important;
        font-size: 14px !important;
        color: #333 !important;
    }
    
    .select2-container--default .select2-results__option {
        padding: 10px 12px !important;
        font-size: 14px !important;
        color: #333 !important;
        line-height: 1.5 !important;
    }
    
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #3c8dbc !important;
        color: #fff !important;
    }
    
    .select2-container--default .select2-results__option[aria-selected=true] {
        background-color: #f4f4f4 !important;
        color: #333 !important;
    }
</style>
@endpush

@section('content')
<!-- Summary Cards -->
<div class="row">
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-aqua"><i class="fa fa-file-text"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Prescriptions</span>
                <span class="info-box-number" id="total-prescriptions">0</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-yellow"><i class="fa fa-clock-o"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Pending</span>
                <span class="info-box-number" id="pending-prescriptions">0</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-green"><i class="fa fa-check"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Dispensed</span>
                <span class="info-box-number" id="dispensed-prescriptions">0</span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-md-6">
                        <h3 class="box-title">Recent Prescriptions</h3>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" id="btn-add-prescription" class="btn btn-success btn-flat"><i class="fa fa-plus-circle"></i> Add New</button>
                    </div>
                </div>
                <!-- Search & Filter -->
                <div class="row" style="margin-top: 15px;">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" class="form-control" id="search-prescription" placeholder="Search by customer name, Rx number, doctor, or diagnosis">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-control" id="filter-status">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="dispensed">Dispensed</option>
                        </select>
                    </div>
                </div>
                <!-- Date range report -->
                <div class="row" style="margin-top: 15px;">
                    <div class="col-md-2">
                        <label for="report-start-date" class="control-label" style="font-weight: normal;">From</label>
                        <input type="date" id="report-start-date" class="form-control" value="{{ date('Y-m-01') }}">
                    </div>
                    <div class="col-md-2">
                        <label for="report-end-date" class="control-label" style="font-weight: normal;">To</label>
                        <input type="date" id="report-end-date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="visibility: hidden;">.</label>
                        <a href="#" id="btn-print-prescription-report" class="btn btn-info btn-flat btn-block"><i class="fa fa-print"></i> Print report</a>
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="visibility: hidden;">.</label>
                        <a href="#" id="btn-export-prescription-pdf" class="btn btn-danger btn-flat btn-block"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                    </div>
                </div>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered" id="table-prescription">
                    <thead>
                        <th width="5%">#</th>
                        <th>Rx Number</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th width="20%">Actions</th>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@include('prescription.form')
@include('prescription.view')
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    let table;

    $(function () {
        table = $('#table-prescription').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('prescription.data') }}',
                error: function (xhr, error, code) {
                    console.error('Prescription data error:', error, code, xhr.responseText);
                    alert('Could not load prescriptions. Check console for details or try again.');
                }
            },
            columns: [
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'rx_number'},
                {data: 'patient_name'},
                {data: 'doctor_name'},
                {data: 'items_count'},
                {data: 'status'},
                {data: 'created_at'},
                {data: 'action', searchable: false, sortable: false}
            ],
            language: {
                emptyTable: 'No prescriptions yet. Click "Add New" to create one.'
            },
            drawCallback: function() {
                updateSummaryCards();
            }
        });
        
        // Search functionality
        $('#search-prescription').on('keyup', function() {
            table.search($(this).val()).draw();
        });
        
        // Filter by status
        $('#filter-status').on('change', function() {
            table.column(5).search($(this).val()).draw();
            updateSummaryCards();
        });
        
        function updateSummaryCards() {
            // Get data from the table
            let tableData = table.rows({search: 'applied'}).data();
            let total = tableData.length;
            let pending = 0;
            let dispensed = 0;
            
            tableData.each(function(row) {
                let status = $(row[5]).text().trim();
                if (status === 'PENDING') {
                    pending++;
                } else if (status === 'DISPENSED') {
                    dispensed++;
                }
            });
            
            $('#total-prescriptions').text(total);
            $('#pending-prescriptions').text(pending);
            $('#dispensed-prescriptions').text(dispensed);
        }
        
        // Update summary on initial load
        setTimeout(updateSummaryCards, 1000);

        // Add New Prescription button - bound here so it works reliably
        $(document).on('click', '#btn-add-prescription', function () {
            addForm();
        });

        // Print prescription report by date range
        $(document).on('click', '#btn-print-prescription-report', function (e) {
            e.preventDefault();
            var start = $('#report-start-date').val();
            var end = $('#report-end-date').val();
            if (!start || !end) {
                alert('Please select both From and To dates.');
                return;
            }
            if (new Date(start) > new Date(end)) {
                alert('From date must be before or equal to To date.');
                return;
            }
            var url = '{{ route("prescription.report") }}?start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end);
            window.open(url, 'PrescriptionReport', 'width=900,height=700,scrollbars=yes,resizable=yes');
        });

        // Export prescription report as PDF
        $(document).on('click', '#btn-export-prescription-pdf', function (e) {
            e.preventDefault();
            var start = $('#report-start-date').val();
            var end = $('#report-end-date').val();
            if (!start || !end) {
                alert('Please select both From and To dates.');
                return;
            }
            if (new Date(start) > new Date(end)) {
                alert('From date must be before or equal to To date.');
                return;
            }
            var url = '{{ route("prescription.report.export-pdf") }}?start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end);
            window.location.href = url;
        });

        // Handle form submission - use direct button click instead
        $('#modal-form form button[type="submit"]').on('click', function (e) {
            e.preventDefault();
            
            // Basic validation
            if (!$('#patient_name').val() || !$('#doctor_name').val()) {
                alert('Please fill in all required fields (Patient Name and Doctor Name).');
                return false;
            }
            
            // Rebuild items array properly
            let items = [];
            $('#prescription-items .prescription-item').each(function(index) {
                let produkId = $(this).find('.medicine-select').val();
                let quantity = $(this).find('input[name*="[quantity]"]').val();
                let notes = $(this).find('input[name*="[notes]"]').val();
                
                if (produkId && quantity) {
                    items.push({
                        produk_id: produkId,
                        quantity: quantity,
                        notes: notes || ''
                    });
                }
            });
            
            // Validate that at least one item is selected
            if (items.length === 0) {
                alert('Please add at least one medicine to the prescription.');
                return false;
            }
            
            // Build final form data
            let finalData = {
                patient_name: $('#patient_name').val(),
                patient_phone: $('#patient_phone').val() || '',
                doctor_name: $('#doctor_name').val(),
                diagnosis_notes: $('#diagnosis_notes').val() || '',
                items: items,
                _token: $('meta[name="csrf-token"]').attr('content')
            };
            
            // Show loading
            $(this).prop('disabled', true).text('Saving...');
            
            $.ajax({
                url: $('#modal-form form').attr('action'),
                type: 'POST',
                data: finalData,
                dataType: 'json',
                success: function(response) {
                    $('#modal-form').modal('hide');
                    table.ajax.reload();
                    alert('Prescription created successfully!');
                    $('#modal-form form button[type="submit"]').prop('disabled', false).text('Save Prescription');
                },
                error: function(xhr) {
                    let errorMessage = 'Unable to save data';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        let errors = xhr.responseJSON.errors;
                        let errorList = [];
                        $.each(errors, function(key, value) {
                            if (Array.isArray(value)) {
                                errorList.push(value[0]);
                            } else {
                                errorList.push(value);
                            }
                        });
                        errorMessage = errorList.join('\n');
                    }
                    alert('Error: ' + errorMessage);
                    $('#modal-form form button[type="submit"]').prop('disabled', false).text('Save Prescription');
                }
            });
            
            return false;
        });
        
        // Also prevent default form submission
        $('#modal-form form').on('submit', function (e) {
            e.preventDefault();
            return false;
        });
        
        // Clean up Select2 when modal is closed
        $('#modal-form').on('hidden.bs.modal', function () {
            $('.medicine-select').select2('destroy');
        });
    });

    function addForm() {
        var $modal = $('#modal-form');
        if (!$modal.length) return;
        $modal.modal('show');
        $modal.find('.modal-title').text('Create Prescription');
        $modal.find('form')[0].reset();
        $modal.find('form').attr('action', '{{ route('prescription.store') }}');
        if ($modal.find('[name=_method]').length) {
            $modal.find('[name=_method]').val('post');
        }
        // Destroy existing Select2 instances (safe when none exist)
        try {
            if ($('.medicine-select').length) {
                $('.medicine-select').select2('destroy');
            }
        } catch (e) {}
        $('#prescription-items').empty();
        addPrescriptionItem();
        loadProducts();
    }
    window.addForm = addForm;

    function loadProducts() {
        $.get('{{ route('prescription.products') }}')
            .done((response) => {
                let options = '<option value="">Select medicine</option>';
                response.forEach(product => {
                    const code = product.item_code || product.kode_produk || '';
                    options += `<option value="${product.id_produk}">${product.nama_produk} ${code ? '(' + code + ')' : ''}</option>`;
                });
                $('.medicine-select').html(options);
                // Initialize Select2 on all medicine selects
                $('.medicine-select').select2({
                    placeholder: 'Select medicine',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $('#modal-form')
                });
            })
            .fail((errors) => {
                alert('Unable to load products');
            });
    }

    function addPrescriptionItem() {
        const itemHtml = `
            <div class="prescription-item" style="margin-bottom: 15px; padding: 15px; background-color: #fff; border: 1px solid #ddd; border-radius: 4px;">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 500; margin-bottom: 8px; display: block;">Medicine <span class="text-danger">*</span></label>
                            <select class="form-control medicine-select" name="items[][produk_id]" required style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                                <option value="">Select medicine</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 500; margin-bottom: 8px; display: block;">Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="items[][quantity]" value="1" min="1" required style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 500; margin-bottom: 8px; display: block;">Notes</label>
                            <input type="text" class="form-control" name="items[][notes]" placeholder="Optional notes" style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 500; margin-bottom: 8px; display: block;">&nbsp;</label>
                            <button type="button" class="btn btn-danger btn-flat btn-block" onclick="removePrescriptionItem(this)" style="border-radius: 4px; padding: 10px;">
                                <i class="fa fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('#prescription-items').append(itemHtml);
        
        // Load products for this new select
        const $select = $('#prescription-items .prescription-item:last .medicine-select');
        $.get('{{ route('prescription.products') }}')
            .done((response) => {
                let options = '<option value="">Select medicine</option>';
                response.forEach(product => {
                    const code = product.item_code || product.kode_produk || '';
                    options += `<option value="${product.id_produk}">${product.nama_produk} ${code ? '(' + code + ')' : ''}</option>`;
                });
                $select.html(options);
                // Initialize Select2 on the new select
                $select.select2({
                    placeholder: 'Select medicine',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $('#modal-form')
                });
            });
    }

    function removePrescriptionItem(button) {
        // Destroy Select2 before removing
        $(button).closest('.prescription-item').find('.medicine-select').select2('destroy');
        $(button).closest('.prescription-item').remove();
        
        // Ensure at least one item remains
        if ($('#prescription-items .prescription-item').length === 0) {
            addPrescriptionItem();
        }
    }

    function viewPrescription(id) {
        $.get(`{{ url('prescription') }}/${id}`)
            .done((response) => {
                $('#view-patient-name').text(response.patient_name);
                $('#view-patient-phone').text(response.patient_phone || '-');
                $('#view-doctor-name').text(response.doctor_name);
                $('#view-diagnosis').text(response.diagnosis_notes || '-');
                $('#view-date').text(new Date(response.created_at).toLocaleString());
                
                let itemsHtml = '';
                response.items.forEach((item, index) => {
                    itemsHtml += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.product ? item.product.nama_produk : 'N/A'}</td>
                            <td>${item.quantity}</td>
                            <td>${item.notes || '-'}</td>
                        </tr>
                    `;
                });
                $('#view-items-body').html(itemsHtml);
                
                $('#modal-view').modal('show');
            })
            .fail((errors) => {
                alert('Unable to load prescription data');
            });
    }

    function dispensePrescription(id) {
        if (!confirm('Are you sure you want to dispense this prescription? This will add the items to POS.')) {
            return;
        }
        
        $.post('{{ url('prescription') }}/' + id + '/dispense', {
            '_token': $('meta[name="csrf-token"]').attr('content')
        })
        .done(function(response) {
            if (response.redirect_url) {
                if (confirm('Prescription dispensed successfully! Do you want to go to POS to complete the sale?')) {
                    window.location.href = response.redirect_url;
                } else {
                    table.ajax.reload();
                }
            } else {
                table.ajax.reload();
                alert('Prescription dispensed successfully!');
            }
        })
        .fail(function(xhr) {
            let errorMessage = 'Unable to dispense prescription';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            alert('Error: ' + errorMessage);
        });
    }

    function deleteData(url) {
        if (!confirm('Are you sure you want to delete this prescription?')) {
            return;
        }
        
        $.post(url, {
            '_token': $('meta[name="csrf-token"]').attr('content'),
            '_method': 'delete'
        })
        .done((response) => {
            table.ajax.reload();
            alert('Prescription deleted successfully!');
        })
        .fail((errors) => {
            alert('Error! Unable to delete data');
        });
    }
</script>
@endpush

