@extends('layouts.master')

@section('title')
    Stock Adjustment
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Stock Adjustment</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Stock Adjustment</h3>
                    <div class="box-tools">
                        <div class="input-group input-group-sm" style="width: 300px;">
                            <input type="text" id="adjustment-search" class="form-control pull-right"
                                   placeholder="Search by name or code">
                            <div class="input-group-btn">
                                <button type="button" class="btn btn-default"><i class="fa fa-search"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="box-body table-responsive">
                    <table id="adjustment-table" class="table table-stiped table-bordered">
                        <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Current Stock</th>
                            <th>Adjust (Qty + Reason)</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($products as $key => $item)
                            @php
                                $maxQty = (int) round((float) ($item->stok ?? 0));
                            @endphp
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td><span class="label label-success">{{ $item->item_code }}</span></td>
                                <td>{{ $item->nama_produk }}</td>
                                <td>{{ $item->stok ?? 0 }}</td>

                                <td>
                                    <form id="form-adjust-{{ $item->id_produk }}" class="form-inline">
                                        @csrf
                                        <input type="hidden" name="id_produk" value="{{ $item->id_produk }}">

                                        <input type="number"
                                               name="adjust_qty"
                                               class="form-control input-sm"
                                               min="1"
                                               max="{{ $maxQty }}"
                                               style="width: 110px"
                                               required>

                                        <select name="reason" class="form-control input-sm" style="width: 170px; margin-left: 6px;" required>
                                            <option value="damaged">Damaged</option>
                                            <option value="fire">Fire</option>
                                            <option value="stolen">Stolen</option>
                                            <option value="expired">Expired</option>
                                        </select>

                                        <input type="text"
                                               name="notes"
                                               class="form-control input-sm"
                                               placeholder="Notes (optional)"
                                               style="width: 220px; margin-left: 6px;">
                                    </form>
                                </td>

                                <td>
                                    <button type="button"
                                            onclick="submitStockAdjustment({{ $item->id_produk }})"
                                            class="btn btn-danger btn-sm btn-flat"
                                            @if($maxQty <= 0) disabled @endif>
                                        <i class="fa fa-exclamation-triangle"></i> Adjust
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function submitStockAdjustment(id) {
            const form = $('#form-adjust-' + id);
            const formData = form.serialize();

            $.post('{{ route('produk.stock_adjustment') }}', formData)
                .done(response => {
                    alert(response.message || 'Stock adjusted successfully');
                    location.reload();
                })
                .fail(xhr => {
                    let msg = 'Unable to adjust stock';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                });
        }

        $(function () {
            $('#adjustment-search').on('keyup', function () {
                const query = $(this).val().toLowerCase();
                $('#adjustment-table tbody tr').each(function () {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(query) > -1);
                });
            });
        });
    </script>
@endpush

