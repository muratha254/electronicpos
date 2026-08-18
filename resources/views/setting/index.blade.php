@extends('layouts.master')

@section('title')
    Settings
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Settings</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <form action="{{ route('setting.update') }}" method="post" class="form-setting" enctype="multipart/form-data">
                @csrf
                <div class="box-body">
                    <div class="alert alert-success alert-dismissible" style="display: none;">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <i class="icon fa fa-check"></i> Changes saved successfully
                    </div>
                    <div class="form-group row">
                        <label for="nama_perusahaan" class="col-lg-2 control-label">Company name</label>
                        <div class="col-lg-6">
                            <input type="text" name="nama_perusahaan" class="form-control" id="nama_perusahaan" required autofocus>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="telepon" class="col-lg-2 control-label">Telephone</label>
                        <div class="col-lg-6">
                            <input type="text" name="telepon" class="form-control" id="telepon" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="alamat" class="col-lg-2 control-label">Address</label>
                        <div class="col-lg-6">
                            <textarea name="alamat" class="form-control" id="alamat" rows="3" required></textarea>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-lg-2 control-label">POS receipt</label>
                        <div class="col-lg-8">
                            <p class="text-muted" style="margin-top: 0;">Shown on small and PDF sale receipts. If receipt telephone is empty, the main <strong>Telephone</strong> field is used.</p>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_location" class="col-lg-2 control-label">Receipt locations</label>
                        <div class="col-lg-6">
                            <textarea name="receipt_location" class="form-control" id="receipt_location" rows="3" placeholder="RUIRU-OPP MAIN STAGE&#10;NGARA-OPP EQUITY BANK"></textarea>
                            <span class="help-block">One branch or location per line. Shown in uppercase on receipts.</span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_title" class="col-lg-2 control-label">Receipt title</label>
                        <div class="col-lg-6">
                            <input type="text" name="receipt_title" class="form-control" id="receipt_title" placeholder="Sales Receipt">
                            <span class="help-block">Shown in a box at the top of the receipt.</span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_tagline" class="col-lg-2 control-label">Business tagline</label>
                        <div class="col-lg-6">
                            <textarea name="receipt_tagline" class="form-control" id="receipt_tagline" rows="2" placeholder="Dealers in:- Electricals, Electronics, Phones &amp; phone accessories"></textarea>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_telephone" class="col-lg-2 control-label">Receipt telephone</label>
                        <div class="col-lg-6">
                            <input type="text" name="receipt_telephone" class="form-control" id="receipt_telephone" placeholder="e.g. 0781095991">
                            <span class="help-block">Optional. Leave blank to use the main telephone number on receipts.</span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_whatsapp" class="col-lg-2 control-label">WhatsApp number</label>
                        <div class="col-lg-6">
                            <input type="text" name="receipt_whatsapp" class="form-control" id="receipt_whatsapp" placeholder="e.g. 0704624105">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_eoe_text" class="col-lg-2 control-label">E.&amp;O.E. line</label>
                        <div class="col-lg-6">
                            <input type="text" name="receipt_eoe_text" class="form-control" id="receipt_eoe_text" placeholder="E.&amp;O.E.">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_policy_text" class="col-lg-2 control-label">Receipt policy line</label>
                        <div class="col-lg-6">
                            <textarea name="receipt_policy_text" class="form-control" id="receipt_policy_text" rows="2" placeholder="Goods once sold are not re-accepted."></textarea>
                            <span class="help-block">Shown at the bottom of receipts. If empty, a default policy line is used.</span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="path_logo" class="col-lg-2 control-label">Logo</label>
                        <div class="col-lg-4">
                            <input type="file" name="path_logo" class="form-control" id="path_logo"
                                onchange="preview('.tampil-logo', this.files[0])">
                            <span class="help-block with-errors"></span>
                            <br>
                            <div class="tampil-logo"></div>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="tipe_nota" class="col-lg-2 control-label">Note Type</label>
                        <div class="col-lg-2">
                            <select name="tipe_nota" class="form-control" id="tipe_nota" required>
                                <option value="1">Small Invoice</option>
                                <option value="2">PDF Invoice</option>
                            </select>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                </div>
                <div class="box-footer text-right">
                    <button type="button" class="btn btn-sm btn-flat btn-primary" id="save-settings-btn"><i class="fa fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        showData();

        // Handle form submission via button click instead of form submit
        $('#save-settings-btn').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Save button clicked');
            
            // Validate required fields manually
            let isValid = true;
            let missingFields = [];
            const fieldLabels = {
                nama_perusahaan: 'Company name',
                telepon: 'Telephone',
                alamat: 'Address',
                tipe_nota: 'Note Type',
            };

            $('.form-setting [required]').each(function() {
                const value = $.trim($(this).val());
                if (!value) {
                    isValid = false;
                    $(this).addClass('error');
                    const name = $(this).attr('name');
                    if (name && fieldLabels[name]) {
                        missingFields.push(fieldLabels[name]);
                    }
                } else {
                    $(this).removeClass('error');
                }
            });

            if (!isValid) {
                const message = missingFields.length
                    ? 'Please fill in: ' + missingFields.join(', ')
                    : 'Please fill in all required fields';
                alert(message);
                return false;
            }
            
            // Disable button to prevent double submission
            $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            
            // Log form data before sending
            let formData = new FormData($('.form-setting')[0]);
            console.log('Form data being sent:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            $.ajax({
                url: $('.form-setting').attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val()
                }
            })
            .done(response => {
                showData();
                
                $('.alert').fadeIn();
                $('.alert').removeClass('alert-danger').addClass('alert-success');
                let message = 'Changes saved successfully';
                if (typeof response === 'object' && response.message) {
                    message = response.message;
                } else if (typeof response === 'string') {
                    message = response;
                }
                $('.alert').html('<button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button><i class="icon fa fa-check"></i> ' + message);

                setTimeout(() => {
                    $('.alert').fadeOut();
                }, 5000);
            })
            .fail(xhr => {
                console.error('AJAX Error:', xhr);
                console.error('Status:', xhr.status);
                console.error('Response:', xhr.responseText);
                let errorMessage = 'Unable to save data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMessage = xhr.responseText;
                }
                $('.alert').fadeIn();
                $('.alert').removeClass('alert-success').addClass('alert-danger');
                $('.alert').html('<button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button><i class="icon fa fa-warning"></i> ' + errorMessage);
                
                setTimeout(() => {
                    $('.alert').fadeOut();
                }, 5000);
            })
            .always(() => {
                // Re-enable button
                $('#save-settings-btn').prop('disabled', false).html('<i class="fa fa-save"></i> Save Changes');
            });
            
            return false;
        });
        
        // Also prevent form submission if someone presses Enter
        $('.form-setting').on('submit', function (e) {
            e.preventDefault();
            $('#save-settings-btn').click();
            return false;
        });
    });

    function showData() {
        $.get('{{ route('setting.show') }}')
            .done(response => {
                $('[name=nama_perusahaan]').val(response.nama_perusahaan);
                $('[name=telepon]').val(response.telepon);
                $('[name=alamat]').val(response.alamat);
                if ($('[name=receipt_location]').length) {
                    $('[name=receipt_location]').val(response.receipt_location || '');
                }
                if ($('[name=receipt_title]').length) {
                    $('[name=receipt_title]').val(response.receipt_title || 'Sales Receipt');
                }
                if ($('[name=receipt_tagline]').length) {
                    $('[name=receipt_tagline]').val(response.receipt_tagline || '');
                }
                if ($('[name=receipt_telephone]').length) {
                    $('[name=receipt_telephone]').val(response.receipt_telephone || '');
                }
                if ($('[name=receipt_whatsapp]').length) {
                    $('[name=receipt_whatsapp]').val(response.receipt_whatsapp || '');
                }
                if ($('[name=receipt_eoe_text]').length) {
                    $('[name=receipt_eoe_text]').val(response.receipt_eoe_text || 'E.&O.E.');
                }
                if ($('[name=receipt_policy_text]').length) {
                    $('[name=receipt_policy_text]').val(response.receipt_policy_text || '');
                }
                $('[name=tipe_nota]').val(response.tipe_nota ?? 1);
                if (response.nama_perusahaan) {
                    $('title').text(response.nama_perusahaan + ' | Settings');
                }
                
                let words = (response.nama_perusahaan || 'POS').split(' ');
                let word  = '';
                words.forEach(w => {
                    word += w.charAt(0);
                });
                $('.logo-mini').text(word);
                if (response.nama_perusahaan) {
                    $('.logo-lg').text(response.nama_perusahaan);
                }

                if (response.path_logo) {
                    $('.tampil-logo').html(`<img src="{{ url('/') }}${response.path_logo}" width="200">`);
                    $('[rel=icon]').attr('href', `{{ url('/') }}/${response.path_logo}`);
                } else {
                    $('.tampil-logo').empty();
                }
            })
            .fail(errors => {
                console.error('Unable to load settings', errors);
            });
    }
</script>
@endpush