@extends('layouts.master')

@section('title')
    Supplier Withdrawals List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Supplier Withdrawals List</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Supplier Withdrawals</h3>
            </div>
            <div class="box-body">
                <!-- Filter Form -->
                <form id="filter-form" class="mb-3" style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" name="start_date" id="start_date" class="form-control"
                                    value="{{ request('start_date', date('Y-m-01')) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" name="end_date" id="end_date" class="form-control"
                                    value="{{ request('end_date', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="supplier_id">Supplier</label>
                                <select name="supplier_id" id="supplier_id" class="form-control select2">
                                    <option value="">All Suppliers</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id_supplier }}"
                                            {{ request('supplier_id') == $supplier->id_supplier ? 'selected' : '' }}>
                                            {{ $supplier->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="button" class="btn btn-primary btn-block" onclick="applyFilters()">
                                        <i class="fa fa-search"></i> Apply Filters
                                    </button>
                                    <button type="button" class="btn btn-success btn-block" onclick="exportPdf()" style="margin-top: 5px;">
                                        <i class="fa fa-file-pdf-o"></i> Export PDF
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- DataTable -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover" id="withdrawals-table">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Withdrawal #</th>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total Amount</th>
                                <th>Remaining Stock</th>
                                <th>Reason</th>
                                <th>Processed By</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" class="text-right"><strong>Totals:</strong></td>
                                <td id="total-quantity" class="text-center"><strong>0</strong></td>
                                <td></td>
                                <td id="total-amount" class="text-right"><strong>0.00</strong></td>
                                <td></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 for supplier dropdown
    $('#supplier_id').select2({
        placeholder: 'Search or select supplier',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0
    });

    let table = $('#withdrawals-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        ajax: {
            url: '{{ route('supplier.withdrawals.data') }}',
            data: function(d) {
                d.start_date = $('#start_date').val();
                d.end_date = $('#end_date').val();
                d.supplier_id = $('#supplier_id').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', searchable: false, sortable: false},
            {data: 'withdrawal_number_display', name: 'withdrawal_number'},
            {data: 'withdrawal_date_formatted', name: 'withdrawal_date'},
            {data: 'supplier_name', name: 'supplier.nama'},
            {data: 'product_code', name: 'produk.kode_produk'},
            {data: 'product_name', name: 'produk.nama_produk'},
            {data: 'quantity', name: 'quantity', className: 'text-center'},
            {data: 'unit_price_formatted', name: 'unit_price', className: 'text-right'},
            {data: 'total_amount_formatted', name: 'total_amount', className: 'text-right'},
            {data: 'remaining_stock', name: 'produk.stok', className: 'text-center'},
            {data: 'reason', name: 'reason'},
            {data: 'user_name', name: 'user.name'},
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        footerCallback: function (row, data, start, end, display) {
            var api = this.api();
            
            // Calculate totals for visible rows only
            var totalQuantity = 0;
            var totalAmount = 0;
            
            api.rows({search: 'applied'}).data().each(function(row) {
                totalQuantity += parseInt(row.quantity || 0);
                totalAmount += parseFloat(row.total_amount || 0);
            });
            
            // Update footer
            $('#total-quantity').html('<strong>' + totalQuantity.toLocaleString() + '</strong>');
            $('#total-amount').html('<strong>' + totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</strong>');
        }
    });

    // Validate date range
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        applyFilters();
    });

    function applyFilters() {
        var startDate = new Date($('#start_date').val());
        var endDate = new Date($('#end_date').val());

        if (endDate < startDate) {
            alert('End date cannot be earlier than start date');
            return false;
        }

        table.ajax.reload();
    }

    window.applyFilters = applyFilters;

    function exportPdf() {
        var startDate = $('#start_date').val();
        var endDate = $('#end_date').val();
        var supplierId = $('#supplier_id').val();

        var url = "{{ route('supplier.withdrawals.export-pdf') }}";
        var params = [];
        
        if (startDate) {
            params.push('start_date=' + encodeURIComponent(startDate));
        }
        if (endDate) {
            params.push('end_date=' + encodeURIComponent(endDate));
        }
        if (supplierId) {
            params.push('supplier_id=' + encodeURIComponent(supplierId));
        }
        
        if (params.length > 0) {
            url += '?' + params.join('&');
        }

        window.location.href = url;
    }

    window.exportPdf = exportPdf;
});
</script>
@endpush

