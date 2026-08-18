<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-form">
    <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1200px;">
        <form action="" method="post" class="form-horizontal" enctype="multipart/form-data">
            @csrf
            @method('post')

            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                            aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"></h4>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="nama_produk" class="col-lg-4 control-label">Product Name <span class="text-danger">*</span></label>
                                <div class="col-lg-8">
                                    <input type="text" name="nama_produk" id="nama_produk" class="form-control" required autofocus>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6" id="item_code_display">
                            <div class="form-group row">
                                <label for="item_code" class="col-lg-4 control-label">SKU</label>
                                <div class="col-lg-8">
                                    <input type="text" name="item_code" id="item_code" class="form-control" placeholder="e.g. WE-001">
                                    <span class="help-block text-muted">Auto-generates if left blank; you can edit before saving.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="id_kategori" class="col-lg-4 control-label">Category <span class="text-danger">*</span></label>
                                <div class="col-lg-8">
                                    <div class="input-group">
                                        <select name="id_kategori" id="id_kategori" class="form-control" required>
                                            <option value="">Select Category</option>
                                            @php
                                                $kategoriList = [];
                                                if (isset($kategori) && (is_array($kategori) || ($kategori instanceof \Illuminate\Support\Collection))) {
                                                    $kategoriList = $kategori;
                                                } else {
                                                    $shopId = session('current_shop_id');
                                                    $kategoriQuery = \App\Models\Kategori::query();
                                                    if ($shopId && \Illuminate\Support\Facades\Schema::hasColumn('kategori', 'shop_id')) {
                                                        $kategoriQuery->where('shop_id', $shopId);
                                                    }
                                                    $kategoriList = $kategoriQuery->orderBy('nama_kategori')->get()->pluck('nama_kategori', 'id_kategori');
                                                    if ($kategoriList->isEmpty()) {
                                                        $kategoriList = \App\Models\Kategori::orderBy('nama_kategori')->get()->pluck('nama_kategori', 'id_kategori');
                                                    }
                                                }
                                            @endphp
                                            @php
                                                $defaultCategoryId = null;
                                                foreach ($kategoriList as $key => $item) {
                                                    if (stripos((string) $item, 'electronic') !== false) {
                                                        $defaultCategoryId = $key;
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            @foreach ($kategoriList as $key => $item)
                                            <option value="{{ $key }}" @if((string) $key === (string) $defaultCategoryId) selected @endif>{{ $item }}</option>
                                            @endforeach
                                        </select>
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-success btn-flat" onclick="showQuickAddCategory()" title="Quick Add Category">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="product_image" class="col-lg-4 control-label">Product Image <span class="text-muted">(optional)</span></label>
                                <div class="col-lg-8">
                                    <input type="file" name="product_image" id="product_image" class="hidden" accept="image/*" capture="environment">
                                    <div class="btn-group" style="margin-bottom: 8px;">
                                        <label for="product_image" class="btn btn-default btn-sm btn-flat" style="margin-bottom: 0;">
                                            <i class="fa fa-folder-open"></i> Choose file
                                        </label>
                                        <button type="button" class="btn btn-default btn-sm btn-flat" id="product_camera_open">
                                            <i class="fa fa-camera"></i> Take photo
                                        </button>
                                        <button type="button" class="btn btn-warning btn-sm btn-flat" id="product_image_clear" style="display: none;">
                                            <i class="fa fa-times"></i> Remove
                                        </button>
                                    </div>
                                    <span class="help-block text-muted">JPG/PNG/WEBP up to 2MB. On phone, Choose file can open the gallery or camera.</span>
                                    <div id="product_camera_panel" style="display: none; margin-bottom: 8px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #fafafa;">
                                        <video id="product_camera_video" autoplay playsinline muted style="width: 100%; max-height: 220px; background: #000; border-radius: 4px;"></video>
                                        <img id="product_camera_snapshot" src="" alt="Captured photo" style="display: none; width: 100%; max-height: 220px; object-fit: contain; border-radius: 4px; border: 1px solid #ddd;">
                                        <canvas id="product_camera_canvas" style="display: none;"></canvas>
                                        <div class="btn-group btn-group-sm" style="margin-top: 8px;">
                                            <button type="button" class="btn btn-primary btn-flat" id="product_camera_capture_btn"><i class="fa fa-camera"></i> Capture</button>
                                            <button type="button" class="btn btn-success btn-flat" id="product_camera_use_btn" style="display: none;"><i class="fa fa-check"></i> Use photo</button>
                                            <button type="button" class="btn btn-default btn-flat" id="product_camera_retake_btn" style="display: none;"><i class="fa fa-refresh"></i> Retake</button>
                                            <button type="button" class="btn btn-danger btn-flat" id="product_camera_cancel_btn"><i class="fa fa-times"></i> Cancel</button>
                                        </div>
                                        <p id="product_camera_error" class="text-danger small" style="display: none; margin-top: 8px; margin-bottom: 0;"></p>
                                    </div>
                                    <img id="product_image_preview" src="" alt="No image" style="max-width: 120px; max-height: 120px; border: 1px solid #ddd; padding: 4px; margin-top: 8px; display: none;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="harga_beli" class="col-lg-4 control-label">Cost Price (KSh) <span class="text-danger">*</span></label>
                                <div class="col-lg-8">
                                    <input type="number" name="harga_beli" id="harga_beli" class="form-control" required step="0.01" min="0" placeholder="0">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="price_per_pack" class="col-lg-4 control-label">Selling Price (KSh) <span class="text-danger">*</span></label>
                                <div class="col-lg-8">
                                    <input type="number" name="price_per_pack" id="price_per_pack" class="form-control" required step="0.01" min="0" placeholder="0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="min_selling_price" class="col-lg-4 control-label">Min Sale Price (KSh) <span class="text-muted">(optional)</span></label>
                                <div class="col-lg-8">
                                    <input type="number" name="min_selling_price" id="min_selling_price" class="form-control" step="0.01" min="0" placeholder="Optional">
                                    <span class="help-block text-muted">Lowest price you may agree at the till.</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="max_selling_price" class="col-lg-4 control-label">Max Sale Price (KSh) <span class="text-muted">(optional)</span></label>
                                <div class="col-lg-8">
                                    <input type="number" name="max_selling_price" id="max_selling_price" class="form-control" step="0.01" min="0" placeholder="Optional">
                                    <span class="help-block text-muted">Highest price you may agree. Leave both empty to use selling price only.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="stok" class="col-lg-4 control-label">Stock Quantity <span class="text-danger">*</span></label>
                                <div class="col-lg-8">
                                    <input type="number" name="stok" id="stok" class="form-control" required min="0" step="0.01" value="1">
                                    <div id="incomplete-stock-note" class="help-block text-warning" style="display:none; margin-top:6px;">
                                        Completing quick-add item:
                                        Sold: <strong id="incomplete-sold-qty">0</strong>,
                                        Entered: <strong id="incomplete-entered-qty">0</strong>,
                                        Final stock: <strong id="incomplete-final-qty">0</strong>.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row">
                                <label for="reorder" class="col-lg-4 control-label">Reorder Level</label>
                                <div class="col-lg-8">
                                    <input type="number" name="reorder" id="reorder" class="form-control" min="0" step="0.01" placeholder="0 = no alert">
                                    <span class="help-block text-muted">Alert when stock is at or below this level. Use 0 to turn off.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $supplierList = [];
                        if (isset($supplier) && (is_array($supplier) || ($supplier instanceof \Illuminate\Support\Collection))) {
                            $supplierList = $supplier;
                        } else {
                            $supplierList = \App\Models\Supplier::orderBy('nama')->get()->pluck('nama', 'id_supplier');
                        }

                        $shopsList = [];
                        if (isset($shop) && (is_array($shop) || ($shop instanceof \Illuminate\Support\Collection))) {
                            $shopsList = $shop;
                        } else {
                            $shopsList = \App\Models\Shop::orderBy('shop_name')->get()->pluck('shop_name', 'id');
                        }

                        $defaultSupplierId = null;
                        if ($supplierList instanceof \Illuminate\Support\Collection && $supplierList->isNotEmpty()) {
                            $defaultSupplierId = $supplierList->keys()->first();
                        } elseif (is_array($supplierList) && !empty($supplierList)) {
                            $defaultSupplierId = array_key_first($supplierList);
                        }
                    @endphp

                    <input type="hidden" name="units_per_pack" id="units_per_pack" value="1">
                    <input type="hidden" name="price_per_unit" id="price_per_unit" value="">
                    <input type="hidden" name="allow_loose_sale" id="allow_loose_sale" value="0">
                    <input type="hidden" name="status" id="status" value="active">
                    <input type="hidden" name="date_in" id="date_in" value="{{ date('Y-m-d') }}">
                    <input type="hidden" name="id_supplier" id="id_supplier" value="{{ $defaultSupplierId }}">
                    <input type="hidden" name="shop_id" id="shop_id" value="{{ $productCreationShopId ?? \App\Models\Shop::defaultInventoryShopId() ?? '' }}">
                    <input type="hidden" name="mop" id="mop" value="Cash">

                    <div class="form-group row" id="invoice_number_group" style="display: none;">
                        <div class="col-lg-12">
                            <input type="hidden" name="invoice_number" id="invoice_number" value="">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-flat btn-success" id="modal-form-submit"><i class="fa fa-save"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-flat btn-danger" data-dismiss="modal"><i class="fa fa-arrow-circle-left"></i> Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function applyNewProductDefaults() {
    var $m = $('#modal-form');
    $m.find('#harga_beli, #price_per_pack, #reorder, #min_selling_price, #max_selling_price, #price_per_unit').val('');
    $m.find('#stok').val(1);
    var $cat = $m.find('#id_kategori');
    var electronicOption = $cat.find('option').filter(function () {
        return $(this).text().trim().toLowerCase().indexOf('electronic') !== -1;
    }).first();
    if (electronicOption.length) {
        $cat.val(electronicOption.val());
    }
}

function resetAddProductForm() {
    var $form = $('#modal-form form');
    $form[0].reset();
    applyNewProductDefaults();

    $('#item_code_display').show();
    $('#item_code').prop('readonly', false).val('');
    clearProductImageSelection();

    $('#invoice_number_group').hide();
    $('#modal-form').removeData('completionSoldQty');
    $('#incomplete-stock-note').hide();

    $form.find('.form-group').removeClass('has-error has-danger');
    $form.find('.help-block.with-errors').text('');

    setTimeout(function () {
        if (typeof calculatePricePerUnit === 'function') {
            calculatePricePerUnit();
        }
        if (typeof calculateStockInfo === 'function') {
            calculateStockInfo();
        }
        if (typeof calculatePurchasePricePerUnit === 'function') {
            calculatePurchasePricePerUnit();
        }
        var $minSell = $('#min_selling_price');
        if ($minSell.length) {
            $minSell.data('autofilled', '1');
        }
        if (typeof syncMinSellingPriceFromSellingPrice === 'function') {
            syncMinSellingPriceFromSellingPrice(true);
        }
    }, 100);

    $('#modal-form [name=nama_produk]').focus();
}

function showProductSaveSuccess(message) {
    var msg = message || 'Product saved. You can add another below.';
    $('.product-save-toast').remove();
    var $toast = $('<div class="alert alert-success alert-dismissible product-save-toast" style="position: fixed; top: 20px; right: 20px; z-index: 10050; min-width: 280px;"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Saved!</strong> ' + $('<div>').text(msg).html() + '</div>');
    $('body').append($toast);
    setTimeout(function () {
        $toast.fadeOut(function () {
            $(this).remove();
        });
    }, 4000);
}

function isAddProductMode() {
    return ($('#modal-form [name=_method]').val() || 'post').toLowerCase() === 'post';
}

var productCameraStream = null;

function stopProductCamera() {
    if (productCameraStream) {
        productCameraStream.getTracks().forEach(function (track) {
            track.stop();
        });
        productCameraStream = null;
    }
    var video = document.getElementById('product_camera_video');
    if (video) {
        video.srcObject = null;
    }
}

function clearProductImageSelection() {
    stopProductCamera();
    $('#product_image').val('');
    $('#product_image_preview').attr('src', '').hide();
    $('#product_image_clear').hide();
    $('#product_camera_panel').hide();
    $('#product_camera_snapshot').hide().attr('src', '');
    $('#product_camera_video').show();
    $('#product_camera_capture_btn').show();
    $('#product_camera_use_btn, #product_camera_retake_btn').hide();
    $('#product_camera_error').hide().text('');
}

function setProductImageFile(file) {
    var input = document.getElementById('product_image');
    if (!input || !file) {
        return;
    }
    var dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    $(input).trigger('change');
}

function showProductImagePreviewFromFile(file) {
    var $preview = $('#product_image_preview');
    if (!file) {
        $preview.attr('src', '').hide();
        $('#product_image_clear').hide();
        return;
    }

    var reader = new FileReader();
    reader.onload = function (e) {
        $preview.attr('src', e.target.result).show();
        $('#product_image_clear').show();
    };
    reader.readAsDataURL(file);
}

function startProductCamera() {
    $('#product_camera_error').hide().text('');
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        $('#product_camera_error').text('Camera is not supported in this browser. Use Choose file instead.').show();
        return;
    }

    stopProductCamera();
    var constraints = {
        audio: false,
        video: {
            facingMode: { ideal: 'environment' },
            width: { ideal: 1280 },
            height: { ideal: 720 }
        }
    };

    navigator.mediaDevices.getUserMedia(constraints)
        .then(function (stream) {
            productCameraStream = stream;
            var video = document.getElementById('product_camera_video');
            video.srcObject = stream;
            $('#product_camera_panel').show();
            $('#product_camera_snapshot').hide().attr('src', '');
            $('#product_camera_video').show();
            $('#product_camera_capture_btn').show();
            $('#product_camera_use_btn, #product_camera_retake_btn').hide();
        })
        .catch(function () {
            navigator.mediaDevices.getUserMedia({ audio: false, video: true })
                .then(function (stream) {
                    productCameraStream = stream;
                    var video = document.getElementById('product_camera_video');
                    video.srcObject = stream;
                    $('#product_camera_panel').show();
                    $('#product_camera_snapshot').hide().attr('src', '');
                    $('#product_camera_video').show();
                    $('#product_camera_capture_btn').show();
                    $('#product_camera_use_btn, #product_camera_retake_btn').hide();
                })
                .catch(function (err) {
                    var message = 'Unable to access the camera. Allow camera permission or use Choose file.';
                    if (err && err.name === 'NotAllowedError') {
                        message = 'Camera permission was denied. Allow camera access in your browser settings.';
                    }
                    $('#product_camera_error').text(message).show();
                    $('#product_camera_panel').show();
                });
        });
}

function calculatePurchasePricePerUnit() {
    var $m = $('#modal-form');
    var hb = parseFloat($m.find('#harga_beli').val()) || 0;
    var upp = parseFloat($m.find('#units_per_pack').val()) || 1;
    if (upp <= 0) { upp = 1; }
    var el = $m.find('#purchase_price_per_unit_display');
    if (!el.length) { return; }
    if (hb > 0 && upp > 0) {
        el.val((hb / upp).toFixed(2));
    } else {
        el.val('');
    }
}
$(document).on('input change keyup paste blur', '#modal-form #harga_beli, #modal-form #units_per_pack', function () {
    calculatePurchasePricePerUnit();
});
$(document).on('shown.bs.modal', '#modal-form', function () {
    calculatePurchasePricePerUnit();
});

$(document).on('change', '#product_image', function () {
    const file = this.files && this.files[0] ? this.files[0] : null;
    showProductImagePreviewFromFile(file);
});

$(document).on('click', '#product_camera_open', function () {
    startProductCamera();
});

$(document).on('click', '#product_camera_cancel_btn', function () {
    clearProductImageSelection();
});

$(document).on('click', '#product_camera_capture_btn', function () {
    var video = document.getElementById('product_camera_video');
    var canvas = document.getElementById('product_camera_canvas');
    if (!video || !canvas || !video.videoWidth) {
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    $('#product_camera_snapshot').attr('src', canvas.toDataURL('image/jpeg', 0.92)).show();
    $('#product_camera_video').hide();
    stopProductCamera();
    $('#product_camera_capture_btn').hide();
    $('#product_camera_use_btn, #product_camera_retake_btn').show();
});

$(document).on('click', '#product_camera_retake_btn', function () {
    $('#product_camera_snapshot').hide().attr('src', '');
    $('#product_camera_video').show();
    $('#product_camera_capture_btn').show();
    $('#product_camera_use_btn, #product_camera_retake_btn').hide();
    startProductCamera();
});

$(document).on('click', '#product_camera_use_btn', function () {
    var canvas = document.getElementById('product_camera_canvas');
    if (!canvas || !canvas.width) {
        return;
    }

    canvas.toBlob(function (blob) {
        if (!blob) {
            return;
        }
        var file = new File([blob], 'product-camera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
        stopProductCamera();
        $('#product_camera_panel').hide();
        $('#product_camera_snapshot').hide().attr('src', '');
        $('#product_camera_video').show();
        $('#product_camera_capture_btn').show();
        $('#product_camera_use_btn, #product_camera_retake_btn').hide();
        $('#product_camera_error').hide().text('');
        setProductImageFile(file);
        showProductImagePreviewFromFile(file);
    }, 'image/jpeg', 0.92);
});

$(document).on('click', '#product_image_clear', function () {
    clearProductImageSelection();
});

$(document).on('hidden.bs.modal', '#modal-form', function () {
    stopProductCamera();
    $('#product_camera_panel').hide();
});
</script>
@endpush

<!-- Quick Add Category Modal -->
<div class="modal fade" id="quick-add-category-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Quick Add Category</h4>
            </div>
            <form id="quick-add-category-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="quick_category_name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="quick_category_name" name="nama_kategori" required autofocus>
                        <span class="help-block with-errors"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-flat btn-success"><i class="fa fa-save"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-flat btn-danger" data-dismiss="modal"><i class="fa fa-arrow-circle-left"></i> Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Supplier Modal -->
<div class="modal fade" id="quick-add-supplier-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Quick Add Supplier</h4>
            </div>
            <form id="quick-add-supplier-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="quick_supplier_name">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="quick_supplier_name" name="nama" required autofocus>
                        <span class="help-block with-errors"></span>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_telephone">Telephone <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="quick_supplier_telephone" name="telepon" required>
                        <span class="help-block with-errors"></span>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_email">Email</label>
                        <input type="email" name="email" id="quick_supplier_email" class="form-control" placeholder="Optional">
                        <span class="help-block with-errors"></span>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_address">Address</label>
                        <textarea name="alamat" id="quick_supplier_address" rows="3" class="form-control"></textarea>
                        <span class="help-block with-errors"></span>
                    </div>
                    <div class="form-group">
                        <label for="quick_supplier_opening_balance">Opening Balance</label>
                        <input type="number" name="opening_balance" id="quick_supplier_opening_balance" class="form-control" value="0" step="0.01" min="0">
                        <span class="help-block with-errors text-muted">Enter the initial balance for this supplier (default: 0)</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-flat btn-success"><i class="fa fa-save"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-flat btn-danger" data-dismiss="modal"><i class="fa fa-arrow-circle-left"></i> Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
