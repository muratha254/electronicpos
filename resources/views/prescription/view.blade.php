<div class="modal fade" id="modal-view" tabindex="-1" role="dialog" aria-labelledby="modal-viewLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #f5f5f5; border-bottom: 1px solid #ddd;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modal-viewLabel">Prescription Details</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Patient Name:</strong> <span id="view-patient-name"></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Patient Phone:</strong> <span id="view-patient-phone"></span>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <strong>Doctor Name:</strong> <span id="view-doctor-name"></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Date:</strong> <span id="view-date"></span>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-12">
                        <strong>Diagnosis / Notes:</strong>
                        <p id="view-diagnosis"></p>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-12">
                        <strong>Prescription Items:</strong>
                        <table class="table table-bordered" style="margin-top: 10px;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Medicine</th>
                                    <th>Quantity</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody id="view-items-body">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background-color: #f5f5f5; border-top: 1px solid #ddd;">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>



