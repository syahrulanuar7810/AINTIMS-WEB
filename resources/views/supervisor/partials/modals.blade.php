<!-- Personal Training Details Modal — High Contrast & Ultra Readability Standard -->
<div class="modal fade" id="personalTrainingDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 780px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 12px; box-shadow: 0 16px 40px rgba(0,0,0,0.35);">
            <div class="modal-header p-3.5 px-4" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-extrabold d-flex align-items-center text-white" style="font-size: 17px; letter-spacing: 0.5px;">
                    <i class="bi bi-info-circle-fill text-warning mr-2.5" style="font-size: 1.3rem;"></i> TRAINING RECORD DETAILS
                </h5>
                <button type="button" class="close text-white opacity-90" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true" style="font-size: 1.6rem;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4.5" style="background-color: #ffffff; line-height: 1.6;">
                <div class="mb-4 border-bottom pb-3 border-slate-300">
                    <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRAINING TOPIC</span>
                    <h5 class="font-weight-extrabold mb-0" id="mdl_topic" style="font-size: 20px; color: #004085; line-height: 1.35; letter-spacing: 0.2px;">-</h5>
                </div>

                <div class="row" style="row-gap: 20px;">
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRS CODE</span>
                        <span class="font-weight-extrabold text-dark font-monospace" id="mdl_trs" style="font-size: 15.5px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">CATEGORY</span>
                        <span class="font-weight-extrabold text-dark" id="mdl_category" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">DATE & TIME</span>
                        <span class="font-weight-extrabold text-dark" id="mdl_date" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">VENUE</span>
                        <span class="font-weight-extrabold text-dark" id="mdl_venue" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRAINER / FACILITATOR</span>
                        <span class="font-weight-extrabold text-dark" id="mdl_trainer" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">QUIZ MARK</span>
                        <span class="font-weight-extrabold text-dark" id="mdl_quiz" style="font-size: 15.5px; color: #0f172a;">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">ATTENDANCE VERIFICATION</span>
                        <div id="mdl_verification">-</div>
                    </div>

                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">6-MONTH TEE EVALUATION</span>
                        <div id="mdl_eval">-</div>
                    </div>
                </div>

                <div class="mt-4 p-3.5 rounded" style="background-color: #f1f5f9; border: 1.5px solid #94a3b8;">
                    <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1.5" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">REMARKS & VERIFICATION NOTES</span>
                    <span class="font-weight-bold" id="mdl_remarks" style="font-size: 14px; color: #0f172a; line-height: 1.5;">No special remarks logged for this session.</span>
                </div>
            </div>
            <div class="modal-footer p-3 px-4 justify-content-end" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Register Subordinate for Training Session -->
<div class="modal fade" id="registerSubordinateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px;">
            <div class="modal-header p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white" style="font-size: 14.5px;">
                    <i class="bi bi-plus-circle-fill text-warning mr-2"></i> REGISTER SUBORDINATE FOR TRAINING
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="frmRegisterSubordinate">
                @csrf
                <div class="modal-body p-3.5">
                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SELECTED SUBORDINATE</label>
                        <input type="text" id="reg_emp_name" class="form-control font-weight-bold text-dark" style="background-color: #f8fafc; border-color: #cbd5e1; height: 32px; font-size: 12px;" readonly>
                        <input type="hidden" id="reg_emp_no" name="emp_no">
                    </div>

                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SELECT UPCOMING TRAINING SESSION</label>
                        <select id="reg_trs_code" name="trs_code" class="form-control font-weight-bold" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; height: 34px; font-size: 12px;" required>
                            <option value="">-- Choose Training Session --</option>
                            @foreach($upcomingSessions as $session)
                                <option value="{{ $session->refnum }}">
                                    [{{ $session->refnum }}] {{ $session->topic }} — ({{ $session->entryin }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer p-2 d-flex justify-content-between align-items-center" style="background-color: #f1f5f9; border-top: 1px solid #cbd5e1;">
                    <a href="#" id="lnk_open_hg06" class="btn btn-sm btn-outline-primary font-weight-bold" style="font-size: 11px;">
                        <i class="bi bi-box-arrow-up-right mr-1"></i> Full Registration (HG06)
                    </a>
                    <div class="d-flex" style="gap: 6px;">
                        <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary font-weight-bold px-3.5">
                            Register Subordinate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Enter/Update Quiz Assessment Marks -->
<div class="modal fade" id="quizMarkingModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px;">
            <div class="modal-header p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white" style="font-size: 14.5px;">
                    <i class="bi bi-pencil-square text-warning mr-2"></i> ENTER / UPDATE QUIZ MARKS
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="frmQuizMarking">
                @csrf
                <div class="modal-body p-3.5">
                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SUBORDINATE NAME & ID</label>
                        <input type="text" id="qz_emp_name" class="form-control font-weight-bold text-dark" style="background-color: #f8fafc; border-color: #cbd5e1; height: 32px; font-size: 12px;" readonly>
                        <input type="hidden" id="qz_emp_no" name="emp_no">
                    </div>

                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">TRAINING SESSION / TRS CODE</label>
                        <input type="text" id="qz_topic" class="form-control font-weight-bold text-primary" style="background-color: #f8fafc; border-color: #cbd5e1; height: 32px; font-size: 12px;" readonly>
                        <input type="hidden" id="qz_trs_code" name="trs_code">
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2.5">
                            <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">QUIZ SCORE (%)</label>
                            <input type="number" step="0.1" min="0" max="100" id="qz_score" name="quiz_score" class="form-control font-weight-bold text-success" style="background-color: #ffffff; border-color: #94a3b8; font-size: 15px; height: 34px;" placeholder="e.g. 85.5" required>
                        </div>
                        <div class="col-6 mb-2.5">
                            <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">QUIZ MODE</label>
                            <select id="qz_mode" class="form-control font-weight-bold" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; height: 34px; font-size: 12px;">
                                <option value="manual">Manual Marking Entry</option>
                                <option value="online">Online Auto-Graded Quiz (Supported)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">TRAINER REMARKS & NOTES</label>
                        <textarea id="qz_remarks" name="quiz_remarks" class="form-control text-dark font-weight-bold" style="background-color: #ffffff; border-color: #94a3b8; font-size: 12px;" rows="2" placeholder="Enter optional notes or manual quiz marking details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer p-2 justify-content-end" style="background-color: #f1f5f9; border-top: 1px solid #cbd5e1;">
                    <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success font-weight-bold px-3.5">
                        Save Quiz Score
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: Perform OJT Practical Assessment -->
<div class="modal fade" id="ojtAssessmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px;">
            <div class="modal-header p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white" style="font-size: 14.5px;">
                    <i class="bi bi-journal-check text-warning mr-2"></i> PERFORM OJT PRACTICAL EVALUATION
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="frmOjtAssessment">
                @csrf
                <div class="modal-body p-3.5">
                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">TRAINEE / SUBORDINATE</label>
                        <input type="text" id="ojt_emp_name" class="form-control font-weight-bold text-dark" style="background-color: #f8fafc; border-color: #cbd5e1; height: 32px; font-size: 12px;" readonly>
                        <input type="hidden" id="ojt_emp_no" name="emp_no">
                        <input type="hidden" id="ojt_trs_code" name="trs_code">
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2.5">
                            <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">OJT PRACTICAL SCORE (%)</label>
                            <input type="number" step="0.1" min="0" max="100" id="ojt_score" name="ojt_score" class="form-control font-weight-bold text-primary" style="background-color: #ffffff; border-color: #94a3b8; height: 34px; font-size: 15px;" placeholder="e.g. 90" required>
                        </div>
                        <div class="col-6 mb-2.5">
                            <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">PRACTICAL STATUS</label>
                            <input type="text" id="ojt_status_preview" class="form-control font-weight-bold text-success" style="background-color: #f8fafc; border-color: #cbd5e1; height: 34px; font-size: 12px;" value="PASSED (>= 60%)" readonly>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SUPERVISOR OBSERVATION REMARKS</label>
                        <textarea id="ojt_remarks" name="ojt_remarks" class="form-control text-dark font-weight-bold" style="background-color: #ffffff; border-color: #94a3b8; font-size: 12px;" rows="3" placeholder="Log practical observations on equipment handling, safety compliance, or SOP adherence..."></textarea>
                    </div>
                </div>
                <div class="modal-footer p-2 justify-content-between" style="background-color: #f1f5f9; border-top: 1px solid #cbd5e1;">
                    <a id="btn_modal_open_obs_portal" href="#" target="_blank" class="btn btn-sm font-weight-bold px-3" style="background-color: #15803d; color: #ffffff; border: 1.5px solid #15803d; border-radius: 4px; font-size: 11.5px;">
                        <i class="bi bi-box-arrow-up-right mr-1"></i> Open Observation Portal (10 Criteria)
                    </a>
                    <div>
                        <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary font-weight-bold px-3.5">
                            Submit OJT Evaluation
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3.5: OJT Mobile Evaluation QR Code -->
<div class="modal fade" id="ojtQrModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 420px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px; box-shadow: 0 12px 36px rgba(0,0,0,0.25); overflow: hidden;">
            <div class="modal-header p-3" style="background: #0f172a; color: #ffffff; border-bottom: 2px solid #1e293b;">
                <h5 class="modal-title font-weight-bold text-white d-flex align-items-center" style="font-size: 14px; letter-spacing: 0.4px;">
                    <i class="bi bi-qr-code text-warning mr-2" style="font-size: 1.2rem;"></i> MOBILE EVALUATION QR CODE
                </h5>
                <button type="button" class="close text-white opacity-90" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center" style="background-color: #ffffff;">
                <div class="mb-2">
                    <span class="badge text-white px-2.5 py-1 font-weight-bold text-uppercase" style="font-size: 10px; background-color: #0f172a !important; border: 1px solid #334155; letter-spacing: 0.5px; border-radius: 4px;" id="qr_trainee_badge">TRAINEE</span>
                </div>
                <div class="font-weight-extrabold text-dark mb-1" id="qr_trainee_name" style="font-size: 15px; color: #0f172a !important;">MOHAMAD HABIBULLAH</div>
                <div class="xx-small font-weight-bold font-monospace mb-3" id="qr_training_topic" style="color: #475569; font-size: 11px;">Topic: INTRODUCTION TO IT SERVICES</div>
                
                <div class="d-inline-block p-3 rounded bg-white mb-3" style="border: 2.5px solid #0f172a !important; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);">
                    <img id="ojt_qr_img" src="" alt="QR Code" style="width: 200px; height: 200px; display: block;">
                </div>
                
                <div class="font-weight-bold" style="font-size: 11.5px; line-height: 1.4; color: #1e293b;">
                    <i class="bi bi-phone-vibrate text-dark mr-1" style="font-size: 13px;"></i> Scan this QR code with a phone or tablet to open the Floor Observation checklist instantly.
                </div>
                <div class="mt-2">
                    <a id="qr_url_display" href="#" target="_blank" class="font-weight-bold" style="font-size: 10px; font-family: monospace; word-break: break-all; color: #004085; text-decoration: underline;">
                        https://ainedu.ainmedicare.com.my/observation
                    </a>
                </div>
                <div class="mt-3">
                    <a id="btn_open_obs_portal" href="#" target="_blank" class="btn btn-sm font-weight-bold px-4" style="background-color: #15803d; color: #ffffff; border: 1.5px solid #15803d; border-radius: 5px; font-size: 11.5px;">
                        <i class="bi bi-box-arrow-up-right mr-1"></i> OPEN OBSERVATION PORTAL
                    </a>
                </div>
            </div>
            <div class="modal-footer p-2.5 justify-content-between" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                <a id="btn_print_official_form" href="#" target="_blank" class="btn btn-sm font-weight-bold px-3 d-inline-flex align-items-center" style="background-color: #004085; color: #ffffff; border: 1.5px solid #004085; border-radius: 4px; font-size: 11.5px;" title="Print Official TND Assessment Form">
                    <i class="bi bi-printer mr-1.5" style="font-size: 13px;"></i> PRINT OFFICIAL TND FORM
                </a>
                <button type="button" class="btn btn-sm font-weight-bold btn-maroon-fill px-4" data-dismiss="modal">
                    <i class="bi bi-x-circle mr-1"></i> CLOSE WINDOW
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 4: Add Attendee to Selected Training Session -->
<div class="modal fade" id="addAttendeeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 540px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px;">
            <div class="modal-header p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-bold text-white" style="font-size: 14.5px;">
                    <i class="bi bi-person-plus-fill text-warning mr-2"></i> ADD ATTENDEE TO TRAINING SESSION
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="frmAddAttendee">
                @csrf
                <div class="modal-body p-3.5">
                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SELECTED TRAINING SESSION</label>
                        <input type="text" id="add_att_trs_display" class="form-control font-weight-bold text-primary" style="background-color: #f8fafc; border-color: #cbd5e1; height: 32px; font-size: 12px;" readonly>
                        <input type="hidden" id="add_att_trs_code" name="trs_code">
                    </div>

                    <div class="form-group mb-2.5">
                        <label class="xx-small font-weight-bold text-slate-700 text-uppercase" style="color: #1e293b;">SELECT SUBORDINATE / STAFF ATTENDEE</label>
                        <select id="add_att_emp_no" name="emp_no" class="form-control font-weight-bold" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; height: 34px; font-size: 12px;" required>
                            <option value="">-- Choose Subordinate --</option>
                            @foreach($subordinates as $sub)
                                <option value="{{ $sub->emp_no }}">
                                    [{{ $sub->emp_no }}] {{ $sub->name }} — {{ $sub->position }} ({{ $sub->department }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer p-2 justify-content-end" style="background-color: #f1f5f9; border-top: 1px solid #cbd5e1;">
                    <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold px-3.5">
                        Add Attendee
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
