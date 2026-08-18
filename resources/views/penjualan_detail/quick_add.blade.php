<div class="modal fade" id="modal-quick-produk" tabindex="-1" role="dialog" aria-labelledby="modal-quick-produk">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-quick-produk" class="form-horizontal">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Quick Add New Product</h4>
                </div>
                <div class="modal-body">
                    <div id="quickadd-error" class="alert alert-danger hide"></div>

                    <div class="form-group">
                        <label for="quick_nama_produk" class="col-lg-4 control-label">Product Name</label>
                        <div class="col-lg-7">
                            <input type="text" class="form-control" id="quick_nama_produk" name="nama_produk" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="quick_item_code" class="col-lg-4 control-label">Item Code / Barcode</label>
                        <div class="col-lg-7">
                            <input type="text" class="form-control" id="quick_item_code" name="item_code">
                            <span class="help-block">Leave blank to auto-generate</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="quick_harga_jual" class="col-lg-4 control-label">Selling Price</label>
                        <div class="col-lg-7">
                            <input type="number" class="form-control" id="quick_harga_jual" name="harga_jual" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="quick_stok" class="col-lg-4 control-label">Initial Stock</label>
                        <div class="col-lg-7">
                            <input type="number" class="form-control" id="quick_stok" name="stok" min="1" step="1" value="1">
                            <span class="help-block">You can adjust stock and other details later in Products.</span>
                        </div>
                    </div>

                    <p class="text-muted" style="margin-top: 10px;">
                        This will create a minimal product so you can complete this sale.
                        Please remember to review and complete its details later in the Products menu.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-flat">
                        <i class="fa fa-save"></i> Save &amp; Add to Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>



