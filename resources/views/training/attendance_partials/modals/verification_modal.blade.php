<!-- Verification Modal -->
<div class="modal fade" id="verificationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 640px !important;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #004085; color: #0f172a; border-radius: 8px;">
            <div class="modal-header p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important; color: #ffffff; border-bottom: 2px solid #cbd5e1; border-top-left-radius: 6px; border-top-right-radius: 6px;">
                <h5 class="modal-title font-weight-bold d-flex align-items-center" style="font-size: 13.5px; color: #ffffff;"><i class="bi bi-shield-check mr-2 text-warning" style="font-size: 17px;"></i> <span id="ver_modal_title">TnD Attendance Acknowledgement</span></h5>
                <button type="button" class="close text-white opacity-80" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3.5">
                <input type="hidden" id="ver_participant_index">
                <div id="modal_alert_container" style="display: none;"></div>
                
                <!-- Staff & Designated Superior Info Card -->
                <div class="p-3 mb-3 rounded border" style="background-color: #f8fafc; border-color: #cbd5e1 !important; border-radius: 6px;">
                    <!-- Section 1: Staff Information -->
                    <div id="ver_staff_section" class="d-flex justify-content-between align-items-start pb-2.5 mb-2.5 border-bottom" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 9.5px; letter-spacing: 0.5px; color: #64748b !important;"><i class="bi bi-person-fill text-primary mr-1"></i> PARTICIPANT STAFF INFO</div>
                            <strong id="ver_emp_name" class="d-block font-weight-bold" style="font-size: 13.5px; color: #0f172a !important;">Staff Name</strong>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <small id="ver_emp_no" class="text-monospace font-weight-bold text-primary" style="font-size: 11px;">EMP NO: -</small>
                                <span class="text-muted" style="font-size: 11px;">•</span>
                                <small id="ver_dept_code" class="font-weight-semibold text-secondary" style="font-size: 11px;">DEPT: -</small>
                            </div>
                        </div>
                        <div id="ver_attendance_badge"></div>
                    </div>

                    <!-- Section 2: Designated Superior (Supervisor) Details (Fetched from SY_0100 / HR_0026) -->
                    <div id="ver_superior_section">
                        <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 9.5px; letter-spacing: 0.5px; color: #64748b !important;"><i class="bi bi-person-badge-fill text-info mr-1"></i> DESIGNATED SUPERIOR (FOR TEE & OJT JOB EVALUATION)</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong id="ver_super_name" class="font-weight-bold d-block" style="font-size: 12px; color: #1e293b !important;">Supervisor Name</strong>
                                <div class="mt-0.5 d-flex align-items-center">
                                    <i class="bi bi-envelope-fill text-primary mr-1" style="font-size: 11px;"></i>
                                    <span id="ver_super_email" class="font-weight-bold" style="font-size: 11px; color: #004085 !important;">supervisor@ainmedicare.com.my</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <small class="text-muted font-weight-semibold d-block" style="font-size: 9.5px;">SUPERVISOR NO</small>
                                <small id="ver_super_no" class="font-monospace font-weight-bold text-dark" style="font-size: 11px;">-</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Document Verification Toggle Card -->
                <div id="docVerifiedCardContainer" class="custom-control custom-switch mb-3 border rounded" style="background-color: #f0fdf4; border-color: #86efac !important; padding: 10px 12px 10px 48px !important; border-radius: 6px;">
                    <input type="checkbox" class="custom-control-input" id="chkDocVerified" onchange="toggleVerStatusBadge(this.checked)">
                    <label id="docVerifiedLabel" class="custom-control-label font-weight-bold text-success" for="chkDocVerified" style="font-size: 12px; cursor: pointer;">
                        <i class="bi bi-patch-check-fill text-success mr-1"></i> Acknowledged by TnD (Ready For Final Verification)
                    </label>
                    <small id="docVerifiedSubtext" class="d-block mt-1 font-weight-semibold" style="font-size: 10px; color: #166534;">Check this when staff's attendance &amp; document is reviewed and acknowledged by TnD.</small>
                </div>

                <!-- External 3rd Party Organizer Assessment Result Container (Visible for TEE / External Training) -->
                <div class="row row-tight" id="ver_external_organizer_container" style="display: none;">
                    <div class="col-7 mb-2.5">
                        <label class="sap-label text-primary font-weight-bold"><i class="bi bi-award-fill mr-1"></i> Organizer Assessment Result <span class="text-danger">*</span></label>
                        <select id="ver_organizer_result" class="form-control sap-input font-weight-bold" style="border: 1.5px solid #004085 !important; background-color: #f0f9ff !important; color: #004085 !important;">
                            <option value="">-- SELECT RESULT --</option>
                            <option value="PASS">PASS (Certified / Passed by Organizer)</option>
                            <option value="FAIL">FAIL (Did Not Pass)</option>
                            <option value="ATTENDED ONLY">ATTENDED ONLY (No Exam/Quiz)</option>
                        </select>
                        <small class="text-muted d-block mt-1 font-weight-semibold" style="font-size: 9px; color: #475569;">As reported by 3rd-party provider / Certificate.</small>
                    </div>
                    <div class="col-5 mb-2.5">
                        <label class="sap-label font-weight-bold"><i class="bi bi-percent mr-1"></i> Exam Marks (%)</label>
                        <input type="number" id="ver_organizer_score" class="form-control sap-input font-weight-bold" min="0" max="100" placeholder="e.g. 85 (Optional)">
                        <small class="text-muted d-block mt-1 font-weight-semibold" style="font-size: 9px; color: #475569;">If provided by organizer.</small>
                    </div>
                </div>

                <!-- Internal / OJT Quiz Score Container -->
                <div class="row" id="ver_quiz_score_container" style="display: none;">
                    <div class="col-12 mb-2.5">
                        <label class="sap-label text-primary font-weight-bold"><i class="bi bi-pencil-square mr-1"></i> Quiz / Assessment Score (%)</label>
                        <input type="number" id="ver_quiz_score" class="form-control sap-input font-weight-bold" min="0" max="100" placeholder="e.g. 85">
                        <small class="text-muted d-block mt-1 font-weight-semibold" style="font-size: 9.5px; color: #475569;">Enter quiz or test score achieved by participant.</small>
                    </div>
                </div>

                <!-- TEE Observation Period Dropdown Container (6, 9, 12 Months) -->
                <div class="row" id="ver_obs_period_container" style="display: none;">
                    <div class="col-12 mb-2.5">
                        <label class="sap-label text-primary font-weight-bold"><i class="bi bi-calendar3 mr-1"></i> TEE Superior Observation Timeframe <span class="text-danger">*</span></label>
                        <select id="ver_observation_period" class="form-control sap-input font-weight-bold">
                            <option value="6" selected>6 Months Observation (Standard Default / Minimum)</option>
                            <option value="9">9 Months Observation</option>
                            <option value="12">12 Months Observation (Extended)</option>
                        </select>
                        <div class="p-2 rounded mt-1.5" style="background-color: #f0fdf4; border: 1px solid #86efac; font-size: 9.5px; color: #166534; font-weight: 600;">
                            <i class="bi bi-bell-fill text-success mr-1"></i> Saving will dispatch an initial notification to the supervisor to observe staff on-job performance for 6 months. When the observation period ends, a reminder will be sent to complete the TEE evaluation within 7 working days.
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Status -->
                    <div class="col-12 mb-2.5">
                        <label class="sap-label text-primary font-weight-bold"><span id="lbl_ver_status_title">VERIFICATION STATUS</span> <span class="text-danger">*</span></label>
                        <select id="ver_status_select" class="form-control sap-input font-weight-bold" onchange="syncDocVerifiedCheckbox(this.value)">
                            <option value="">-- SELECT STATUS --</option>
                            <option value="Ready For Final Verification By TnD">Ready For Final Verification By TnD</option>
                            <option value="PENDING">PENDING</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <!-- Trainer Rating -->
                    <div class="col-6 mb-2.5">
                        <label class="sap-label">Trainer Rating (1-5)</label>
                        <select id="ver_trainer_rating" class="form-control sap-input">
                            <option value="">- N/A -</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Satisfactory</option>
                            <option value="2">2 - Needs Improvement</option>
                            <option value="1">1 - Poor</option>
                        </select>
                    </div>
                    <!-- Training Rating -->
                    <div class="col-6 mb-2.5">
                        <label class="sap-label">Training Content Rating (1-5)</label>
                        <select id="ver_training_rating" class="form-control sap-input">
                            <option value="">- N/A -</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Satisfactory</option>
                            <option value="2">2 - Needs Improvement</option>
                            <option value="1">1 - Poor</option>
                        </select>
                    </div>
                </div>

                <!-- Remarks -->
                <div class="mb-2">
                    <label class="sap-label">TnD Verification Remarks</label>
                    <textarea id="ver_remarks" class="form-control sap-input" style="height: 55px !important;" placeholder="Optional remarks or notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer p-2" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="font-size: 11.5px; border-radius: 4px; padding: 6px 14px; text-transform: uppercase;">
                    <i class="bi bi-x-circle mr-1"></i> Cancel
                </button>
                <button type="button" id="btn_save_modal_ack" class="btn sap-btn-ack font-weight-bold" onclick="saveVerificationModal()">
                    <i class="bi bi-check-circle-fill mr-1"></i> Save Acknowledgement
                </button>
            </div>
        </div>
    </div>
</div>
