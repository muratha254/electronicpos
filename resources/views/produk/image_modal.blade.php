<div class="modal fade" id="modal-product-image-edit" tabindex="-1" role="dialog" aria-labelledby="modal-product-image-edit-label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="product-image-edit-form" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="modal-product-image-edit-label">Update product image</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted" id="product-image-edit-name" style="margin-bottom: 12px;"></p>
                    <input type="hidden" name="remove_image" id="pie_remove_image" value="0">
                    <input type="file" name="product_image" id="pie_product_image" class="hidden" accept="image/*" capture="environment">
                    <div class="btn-group" style="margin-bottom: 8px;">
                        <label for="pie_product_image" class="btn btn-default btn-sm btn-flat" style="margin-bottom: 0;">
                            <i class="fa fa-folder-open"></i> Choose file
                        </label>
                        <button type="button" class="btn btn-default btn-sm btn-flat" id="pie_camera_open">
                            <i class="fa fa-camera"></i> Take photo
                        </button>
                        <button type="button" class="btn btn-warning btn-sm btn-flat" id="pie_image_clear" style="display: none;">
                            <i class="fa fa-times"></i> Remove
                        </button>
                    </div>
                    <span class="help-block text-muted">JPG/PNG/WEBP up to 2MB.</span>
                    <div id="pie_camera_panel" style="display: none; margin-bottom: 8px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #fafafa;">
                        <video id="pie_camera_video" autoplay playsinline muted style="width: 100%; max-height: 220px; background: #000; border-radius: 4px;"></video>
                        <img id="pie_camera_snapshot" src="" alt="Captured photo" style="display: none; width: 100%; max-height: 220px; object-fit: contain; border-radius: 4px; border: 1px solid #ddd;">
                        <canvas id="pie_camera_canvas" style="display: none;"></canvas>
                        <div class="btn-group btn-group-sm" style="margin-top: 8px;">
                            <button type="button" class="btn btn-primary btn-flat" id="pie_camera_capture_btn"><i class="fa fa-camera"></i> Capture</button>
                            <button type="button" class="btn btn-success btn-flat" id="pie_camera_use_btn" style="display: none;"><i class="fa fa-check"></i> Use photo</button>
                            <button type="button" class="btn btn-default btn-flat" id="pie_camera_retake_btn" style="display: none;"><i class="fa fa-refresh"></i> Retake</button>
                            <button type="button" class="btn btn-danger btn-flat" id="pie_camera_cancel_btn"><i class="fa fa-times"></i> Cancel</button>
                        </div>
                        <p id="pie_camera_error" class="text-danger small" style="display: none; margin-top: 8px; margin-bottom: 0;"></p>
                    </div>
                    <img id="pie_image_preview" src="" alt="Product image" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; padding: 4px; margin-top: 8px; display: none;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-flat" id="pie_save_btn"><i class="fa fa-save"></i> Save image</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var pieCameraStream = null;
    var pieReloadTable = null;

    window.setProductImageEditReload = function (fn) {
        pieReloadTable = fn;
    };

    function pieStopCamera() {
        if (pieCameraStream) {
            pieCameraStream.getTracks().forEach(function (track) { track.stop(); });
            pieCameraStream = null;
        }
        var video = document.getElementById('pie_camera_video');
        if (video) {
            video.srcObject = null;
        }
    }

    function pieClearImageSelection() {
        pieStopCamera();
        $('#pie_product_image').val('');
        $('#pie_remove_image').val('0');
        $('#pie_image_preview').attr('src', '').hide();
        $('#pie_image_clear').hide();
        $('#pie_camera_panel').hide();
        $('#pie_camera_snapshot').hide().attr('src', '');
        $('#pie_camera_video').show();
        $('#pie_camera_capture_btn').show();
        $('#pie_camera_use_btn, #pie_camera_retake_btn').hide();
        $('#pie_camera_error').hide().text('');
    }

    function pieSetImageFile(file) {
        var input = document.getElementById('pie_product_image');
        if (!input || !file) {
            return;
        }
        var dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        $('#pie_remove_image').val('0');
        $(input).trigger('change');
    }

    function pieShowPreviewFromFile(file) {
        if (!file) {
            $('#pie_image_preview').attr('src', '').hide();
            $('#pie_image_clear').hide();
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            $('#pie_image_preview').attr('src', e.target.result).show();
            $('#pie_image_clear').show();
        };
        reader.readAsDataURL(file);
    }

    function pieStartCamera() {
        $('#pie_camera_error').hide().text('');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            $('#pie_camera_error').text('Camera is not supported. Use Choose file instead.').show();
            $('#pie_camera_panel').show();
            return;
        }
        pieStopCamera();
        navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }
        }).then(function (stream) {
            pieCameraStream = stream;
            document.getElementById('pie_camera_video').srcObject = stream;
            $('#pie_camera_panel').show();
            $('#pie_camera_snapshot').hide().attr('src', '');
            $('#pie_camera_video').show();
            $('#pie_camera_capture_btn').show();
            $('#pie_camera_use_btn, #pie_camera_retake_btn').hide();
        }).catch(function () {
            navigator.mediaDevices.getUserMedia({ audio: false, video: true }).then(function (stream) {
                pieCameraStream = stream;
                document.getElementById('pie_camera_video').srcObject = stream;
                $('#pie_camera_panel').show();
            }).catch(function () {
                $('#pie_camera_error').text('Unable to access the camera. Allow permission or use Choose file.').show();
                $('#pie_camera_panel').show();
            });
        });
    }

    window.openProductImageEdit = function (url, productName, imageUrl) {
        pieClearImageSelection();
        $('#product-image-edit-form').attr('action', url);
        $('#product-image-edit-name').text(productName || '');
        $('#modal-product-image-edit-label').text('Update product image');
        if (imageUrl) {
            $('#pie_image_preview').attr('src', imageUrl).show();
            $('#pie_image_clear').show();
        }
        $('#modal-product-image-edit').modal('show');
    };

    $(function () {
        $(document).on('click', '.js-edit-product-image', function (e) {
            e.preventDefault();
            openProductImageEdit(
                $(this).data('url'),
                $(this).data('name') || '',
                $(this).data('imageUrl') || ''
            );
        });

        $('#pie_product_image').on('change', function () {
            var file = this.files && this.files[0] ? this.files[0] : null;
            pieShowPreviewFromFile(file);
        });

        $('#pie_camera_open').on('click', pieStartCamera);
        $('#pie_camera_cancel_btn').on('click', function () {
            pieStopCamera();
            $('#pie_camera_panel').hide();
        });
        $('#pie_camera_capture_btn').on('click', function () {
            var video = document.getElementById('pie_camera_video');
            var canvas = document.getElementById('pie_camera_canvas');
            if (!video || !canvas || !video.videoWidth) {
                return;
            }
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            $('#pie_camera_snapshot').attr('src', canvas.toDataURL('image/jpeg', 0.92)).show();
            $('#pie_camera_video').hide();
            pieStopCamera();
            $('#pie_camera_capture_btn').hide();
            $('#pie_camera_use_btn, #pie_camera_retake_btn').show();
        });
        $('#pie_camera_retake_btn').on('click', function () {
            $('#pie_camera_snapshot').hide().attr('src', '');
            $('#pie_camera_video').show();
            $('#pie_camera_capture_btn').show();
            $('#pie_camera_use_btn, #pie_camera_retake_btn').hide();
            pieStartCamera();
        });
        $('#pie_camera_use_btn').on('click', function () {
            var canvas = document.getElementById('pie_camera_canvas');
            if (!canvas || !canvas.width) {
                return;
            }
            canvas.toBlob(function (blob) {
                if (!blob) {
                    return;
                }
                var file = new File([blob], 'product-camera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                pieStopCamera();
                $('#pie_camera_panel').hide();
                pieSetImageFile(file);
                pieShowPreviewFromFile(file);
            }, 'image/jpeg', 0.92);
        });
        $('#pie_image_clear').on('click', function () {
            pieClearImageSelection();
            $('#pie_remove_image').val('1');
        });
        $('#modal-product-image-edit').on('hidden.bs.modal', function () {
            pieStopCamera();
            $('#pie_camera_panel').hide();
        });

        $('#product-image-edit-form').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#pie_save_btn');
            var fd = new FormData(this);
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function (response) {
                    $('#modal-product-image-edit').modal('hide');
                    if (typeof pieReloadTable === 'function') {
                        pieReloadTable();
                    }
                    var msg = (response && response.message) ? response.message : 'Image saved.';
                    if (typeof showProductSaveSuccess === 'function') {
                        showProductSaveSuccess(msg);
                    } else {
                        alert(msg);
                    }
                },
                error: function (xhr) {
                    var msg = 'Unable to save image.';
                    if (xhr.responseJSON) {
                        if (typeof xhr.responseJSON === 'string') {
                            msg = xhr.responseJSON;
                        } else if (xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    }
                    alert(msg);
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save image');
                }
            });
        });
    });
})();
</script>
@endpush
