<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-formLabel">
    <div class="modal-dialog modal-lg" role="document" style="margin-top: 30px;">
        <div class="modal-content" style="border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <form action="" method="post">
                @csrf
                <div class="modal-header" style="background-color: #fff; border-bottom: 1px solid #e5e5e5; padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                        <h4 class="modal-title" id="modal-formLabel" style="margin: 0; font-weight: 600; font-size: 18px;">Create Prescription</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin: 0; opacity: 0.5;">
                            <span aria-hidden="true" style="font-size: 24px;">&times;</span>
                        </button>
                    </div>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding: 20px; background-color: #fafafa;">
                    <!-- Patient Information -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="patient_name" style="font-weight: 500; margin-bottom: 8px; display: block;">Patient Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="patient_name" name="patient_name" placeholder="Full patient name" required style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                            </div>
                            <div class="col-md-6">
                                <label for="patient_phone" style="font-weight: 500; margin-bottom: 8px; display: block;">Patient Phone</label>
                                <input type="text" class="form-control" id="patient_phone" name="patient_phone" placeholder="e.g. 0712345678" style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Doctor Information -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="doctor_name" style="font-weight: 500; margin-bottom: 8px; display: block;">Doctor Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="doctor_name" name="doctor_name" placeholder="Prescribing doctor" required style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff;">
                    </div>
                    
                    <!-- Diagnosis / Notes -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="diagnosis_notes" style="font-weight: 500; margin-bottom: 8px; display: block;">Diagnosis / Notes</label>
                        <textarea class="form-control" id="diagnosis_notes" name="diagnosis_notes" rows="3" placeholder="Diagnosis details or notes" style="border: 1px solid #ddd; border-radius: 4px; padding: 10px; background-color: #fff; resize: vertical;"></textarea>
                    </div>
                    
                    <!-- Prescription Items -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <label style="margin: 0; font-weight: 500;">Prescription Items</label>
                            <button type="button" class="btn btn-primary btn-sm" onclick="addPrescriptionItem()" style="border-radius: 4px; padding: 6px 12px;">
                                <i class="fa fa-plus"></i> Add Medicine
                            </button>
                        </div>
                        <div id="prescription-items">
                            <!-- Items will be added here dynamically -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background-color: #fff; border-top: 1px solid #e5e5e5; padding: 15px 20px;">
                    <button type="button" class="btn btn-default btn-flat" data-dismiss="modal" style="border-radius: 4px;">Close</button>
                    <button type="submit" class="btn btn-primary btn-flat" style="border-radius: 4px;">Save Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

