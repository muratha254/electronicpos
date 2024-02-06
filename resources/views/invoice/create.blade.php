@extends('layouts.master')

@section('title', 'Invoice')

@section('breadcrumb')
    @parent
    <li class="active">Invoice</li>
@endsection

@section('content')
    <main class="app-content">
        <div class="app-title">
            <div>
                <h1><i class="fa fa-edit"></i> Create Invoice</h1>
            </div>
            <ul class="app-breadcrumb breadcrumb">
                <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
                <li class="breadcrumb-item">Invoices</li>
                <li class="breadcrumb-item"><a href="#">Create</a></li>
            </ul>
        </div>

        <div class="row">
            <div class="clearix"></div>
            <div class="col-md-12">
                <div class="tile">
                    <h3 class="tile-title">Invoice</h3>
                    <div class="tile-body">
                        <form method="POST" action="{{ route('invoice.store') }}">
                            @csrf
                            <div class="form-group col-md-3">
                                <label class="control-label">Supplier Name</label>
                                <select name="supplier_id" class="form-control">
                                    <option>Select supplier</option>
                                    @foreach($suppliers as $supplier)
                                        <option name="supplier_id" value="{{ $supplier->id }}">{{ $supplier->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="control-label">Date</label>
                                <input name="date" class="form-control datepicker" value="{{ date('Y-m-d') }}" type="date" placeholder="Enter your email">
                            </div>

                            <table class="table table-bordered" id="invoice-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Product</th>
                                        <th scope="col">Quantity</th>
                                        <th scope="col">Price</th>
                                        <th scope="col">Discount %</th>
                                        <th scope="col">Amount</th>
                                        <th scope="col"><button type="button" class="addRow badge badge-success text-white"><i class="fa fa-plus"></i> Add Row</button></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select name="product_id[]" class="form-control productname">
                                                <option>Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" data-price="{{ $product->harga_jual }}">{{ $product->nama_produk }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="number" min="1" name="qty[]" class="form-control qty"></td>
                                        <td><input type="number" min="1" name="price[]" class="form-control price"></td>
                                        <td><input type="number" min="0" name="dis[]" class="form-control dis"></td>
                                        <td><input type="number" min="1" step="any" name="amount[]" class="form-control amount"></td>
                                        <td><button type="button" class="btn btn-danger remove"><i class="fa fa-remove"></i></button></td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td><b>Total</b></td>
                                        <td><b class="total"></b></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>

                            <div>
                                <button class="btn btn-primary" type="submit">Submit</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('js')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.7/jquery.min.js"></script>
<script src="{{ asset('/') }}js/multifield/jquery.multifield.min.js"></script>

<script type="text/javascript">
    $(document).ready(function () {
        $(document).on('change', '.productname', function () {
            var tr = $(this).closest('tr');
            var price = $(this).find(':selected').data('price');
            tr.find('.price').val(price);
            calculateAmount(tr);
        });

        $(document).on('keyup', '.qty, .price, .dis', function () {
            var tr = $(this).closest('tr');
            calculateAmount(tr);
        });

        $(document).on('click', '.addRow', function () {
            addRow();
        });

        $(document).on('click', '.remove', function () {
            $(this).closest('tr').remove();
            total();
        });

        function addRow() {
            var addRow = '<tr>' +
                '<td><select name="product_id[]" class="form-control productname" >' +
                '<option>Select Product</option>' +
                '@foreach($products as $product)' +
                '<option value="{{ $product->id }}" data-price="{{ $product->harga_jual }}">{{ $product->nama_produk }}</option>' +
                '@endforeach' +
                '</select></td>' +
                '<td><input type="number" min="1" name="qty[]" class="form-control qty" ></td>' +
                '<td><input type="number" min="1" name="price[]" class="form-control price" readonly></td>' +
                '<td><input type="number" min="0" name="dis[]" class="form-control dis" ></td>' +
                '<td><input type="number" min="1" step="any" name="amount[]" class="form-control amount" ></td>' +
                '<td><button type="button" class="btn btn-danger remove"><i class="fa fa-remove"></i></button></td>' +
                '</tr>';
            $('#invoice-table tbody').append(addRow);
        }

        function calculateAmount(tr) {
            var qty = tr.find('.qty').val();
            var price = tr.find('.price').val();
            var dis = tr.find('.dis').val();
            var amount = (qty * price) - (qty * price * dis) / 100;
            tr.find('.amount').val(amount);
            total();
        }

        function total() {
            var total = 0;
            $('.amount').each(function () {
                total += parseFloat($(this).val() || 0);
            });
            $('.total').text(total.toFixed(2));
        }
    });
</script>
@endpush
