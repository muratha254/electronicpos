<div class="modal fade" id="quick-add-supplier-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Add Supplier</h4>
            </div>
            <form id="quick-add-supplier-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="quick_supplier_name">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="quick_supplier_name" name="nama" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_telephone">Telephone <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="quick_supplier_telephone" name="telepon" required>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_email">Email</label>
                        <input type="email" class="form-control" id="quick_supplier_email" name="email" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_address">Address</label>
                        <textarea name="alamat" id="quick_supplier_address" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-po-primary btn-flat"><i class="fa fa-save"></i> Save Supplier</button>
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
