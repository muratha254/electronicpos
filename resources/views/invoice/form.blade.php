<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-form">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('invoice.store') }}" method="post" class="form-horizontal">
            @csrf
            @method('post')

            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                            aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title">Invoice Form</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group row">
                        <label for="number" class="col-lg-2 col-lg-offset-1 control-label">Invoice Number</label>
                        <div class="col-lg-6">
                            <input type="text" name="number" id="number" class="form-control" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="date" class="col-lg-2 col-lg-offset-1 control-label">Invoice Date</label>
                        <div class="col-lg-6">
                            <input type="date" name="date" id="date" class="form-control" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="due_date" class="col-lg-2 col-lg-offset-1 control-label">Due Date</label>
                        <div class="col-lg-6">
                            <input type="date" name="due_date" id="due_date" class="form-control" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="terms" class="col-lg-2 col-lg-offset-1 control-label">Terms</label>
                        <div class="col-lg-6">
                            <input type="text" name="terms" id="terms" class="form-control" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="subtotal" class="col-lg-2 col-lg-offset-1 control-label">Subtotal</label>
                        <div class="col-lg-6">
                            <input type="number" name="subtotal" id="subtotal" class="form-control" step="0.01" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="discount" class="col-lg-2 col-lg-offset-1 control-label">Discount</label>
                        <div class="col-lg-6">
                            <input type="text" name="discount" id="discount" class="form-control">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="tax" class="col-lg-2 col-lg-offset-1 control-label">Tax</label>
                        <div class="col-lg-6">
                            <input type="text" name="tax" id="tax" class="form-control">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="total" class="col-lg-2 col-lg-offset-1 control-label">Total</label>
                        <div class="col-lg-6">
                            <input type="number" name="total" id="total" class="form-control" step="0.01" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="status" class="col-lg-2 col-lg-offset-1 control-label">Status</label>
                        <div class="col-lg-6">
                            <input type="text" name="status" id="status" class="form-control">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="supplier_id" class="col-lg-2 col-lg-offset-1 control-label">Supplier</label>
                        <div class="col-lg-6">
                            <select name="supplier_id" id="supplier_id" class="form-control" required>
                                <option value="">Select Supplier...</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->nama }}</option>
                                @endforeach
                            </select>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <!-- Add foreign key fields (supplier_id and user_id) -->
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-flat btn-success" type="submit"><i class="fa fa-save"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-flat btn-danger" data-dismiss="modal"><i class="fa fa-arrow-circle-left"></i> Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
