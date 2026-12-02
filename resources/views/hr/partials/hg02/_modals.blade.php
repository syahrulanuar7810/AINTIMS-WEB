<!-- Employee Lookup Modal (Dynamic Search) -->
<div class="modal fade" id="employeeSearchModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 680px;">
        <div class="modal-content shadow-lg border" style="background: #ffffff; border-color: #cbd5e1; border-radius: 8px;">
            <div class="modal-header py-2 px-3" style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
                <h6 class="modal-title font-weight-bold text-uppercase d-flex align-items-center" style="font-size: 13px; color: #004085;">
                    <i class="bi bi-person-bounding-box mr-2 text-primary" style="font-size: 16px;"></i>Employee Quick Search (Active Staff)
                </h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #64748b; font-size: 20px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-2">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0 text-muted" style="border-color: #94a3b8;">
                                <i class="bi bi-search text-primary"></i>
                            </span>
                        </div>
                        <input type="text" id="modal-employee-query" class="form-control border-left-0 font-weight-bold" 
                               style="border-color: #94a3b8; font-size: 12px; height: 36px;" 
                               placeholder="Type Emp No or Name to search dynamically..." 
                               autocomplete="off">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary px-3" id="btn-clear-modal-emp" title="Clear Search" style="font-size: 11px; border-color: #94a3b8;">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <button type="button" class="btn btn-primary px-3 font-weight-bold" onclick="performModalEmployeeSearch()" style="background-color: #004085; border-color: #004085; font-size: 11px;">
                                <i class="bi bi-search mr-1"></i> SEARCH
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 px-1">
                        <small class="text-muted" style="font-size: 10.5px;">
                            <i class="bi bi-info-circle mr-1 text-primary"></i>Dynamic lookup: Type Emp No or Name to filter in real-time
                        </small>
                        <span id="modal-emp-count-badge" class="badge badge-light border text-dark font-weight-bold" style="font-size: 10px; display: none;"></span>
                    </div>
                </div>
                <div class="scroll-table-container border rounded" style="max-height: 360px; overflow-y: auto; border-color: #cbd5e1 !important;">
                    <table class="table table-sm table-bordered table-hover mb-0" id="tbl-modal-employee-results" style="font-size: 11px;">
                        <thead style="position: sticky; top: 0; z-index: 2; background-color: #f1f5f9; color: #0f172a;">
                            <tr>
                                <th style="width: 22%; font-size: 11px; padding: 7px 10px; font-weight: 800; border-bottom: 2px solid #cbd5e1;">EMP NO</th>
                                <th style="font-size: 11px; padding: 7px 10px; font-weight: 800; border-bottom: 2px solid #cbd5e1;">EMPLOYEE NAME</th>
                                <th style="width: 32%; font-size: 11px; padding: 7px 10px; font-weight: 800; border-bottom: 2px solid #cbd5e1;">DEPARTMENT / POST</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="3" class="text-center text-muted font-italic py-4" style="font-size: 11px;">
                                    <i class="bi bi-keyboard mr-1"></i> TYPE EMP NO OR NAME TO SEARCH...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <span class="text-muted small mr-auto" style="font-size: 10.5px;">
                    <i class="bi bi-cursor-fill mr-1 text-primary"></i> Click any row to select and load details into HG02
                </span>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold" data-dismiss="modal" style="font-size: 11px;">CLOSE</button>
            </div>
        </div>
    </div>
</div>

<!-- Topic Lookup Modal (High-Contrast Executive Light Mode) -->
<div class="modal fade" id="topicSearchModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2200;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 800px;">
        <div class="modal-content shadow-lg border" style="border-radius: 8px; border-color: #004085 !important; background-color: #ffffff;">
            <div class="modal-header py-2 px-3" style="background-color: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center" style="font-size: 13px; color: #ffffff;">
                    <i class="bi bi-journal-text mr-2 text-warning"></i>TOPIC LOOKUP (IN_0150A CATALOG)
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background-color: #ffffff;">
                <!-- Modal Search Bar -->
                <div class="p-2 mb-2" style="background-color: #f1f5f9; border-radius: 6px; border: 1.5px solid #cbd5e1;">
                    <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                        <div class="input-group input-group-sm flex-grow-1">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white text-primary font-weight-bold" style="border-color: #004085;"><i class="bi bi-search"></i></span>
                            </div>
                            <input type="text" id="modal-topic-search-input" class="form-control form-control-sm font-weight-bold" placeholder="SEARCH BY TOPIC NO (e.g. TR0001) OR TOPIC TITLE..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" style="border-color: #004085; font-size: 12px; height: 32px;" oninput="modalTopicDynamicFilter(this.value)">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#modal-topic-search-input').val(''); modalTopicDynamicFilter(''); $('#modal-topic-search-input').focus();" title="Clear Search">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                        <span id="modal-topic-count-badge" class="badge badge-primary px-2 font-monospace" style="font-size: 11px; white-space: nowrap; height: 32px; display: inline-flex; align-items: center; background-color: #004085;">
                            0 TOPICS
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-1">
                        <span class="text-muted" style="font-size: 10.5px;"><i class="bi bi-info-circle mr-1 text-primary"></i>Live dynamic search filters by Topic Number (TR****) or Training Title instantly. Click row or select button to choose.</span>
                        <span class="text-muted" style="font-size: 10.5px;">Master Table: <strong class="text-dark">IN_0150A</strong></span>
                    </div>
                </div>

                <!-- Modal Topics Table -->
                <div class="scroll-table-container border" style="max-height: 380px; overflow-y: auto; border-radius: 4px; border-color: #cbd5e1 !important;" id="modal-topic-search-table-container">
                    <table class="table table-bordered table-hover mb-0 theme-table" id="modal-tbl-topic-results" style="font-size: 11.5px;">
                        <thead class="theme-thead" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="width: 45px; min-width: 45px; text-align: center;">No</th>
                                <th style="width: 120px; min-width: 120px; text-align: center;">Topic No</th>
                                <th>Training Title</th>
                                <th style="width: 80px; min-width: 80px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">LOADING TOPICS DIRECTORY...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <span class="text-muted mr-auto" style="font-size: 11px;">Single Source of Truth: <strong class="text-dark">IN_0150A</strong></span>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold px-3" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- SOP No Lookup Modal (High-Contrast Executive Light Mode - mssql.IN_0150F) -->
<div class="modal fade" id="sopSearchModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2200;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 860px;">
        <div class="modal-content shadow-lg border" style="border-radius: 8px; border-color: #004085 !important; background-color: #ffffff;">
            <div class="modal-header py-2 px-3" style="background-color: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center" style="font-size: 13px; color: #ffffff;">
                    <i class="bi bi-file-earmark-code mr-2 text-warning"></i>SOP NO LOOKUP (mssql.IN_0150F CATALOG)
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background-color: #ffffff;">
                <!-- Modal Search Bar -->
                <div class="p-2 mb-2" style="background-color: #f1f5f9; border-radius: 6px; border: 1.5px solid #cbd5e1;">
                    <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                        <div class="input-group input-group-sm flex-grow-1">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white text-primary font-weight-bold" style="border-color: #004085;"><i class="bi bi-search"></i></span>
                            </div>
                            <input type="text" id="modal-sop-search-input" class="form-control form-control-sm font-weight-bold" placeholder="SEARCH BY SOP NO (e.g. IO-LVP, BO-BFS) OR TRAINING TITLE..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" style="border-color: #004085; font-size: 12px; height: 32px;" oninput="modalSopDynamicFilter(this.value)">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#modal-sop-search-input').val(''); modalSopDynamicFilter(''); $('#modal-sop-search-input').focus();" title="Clear Search">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                        <span id="modal-sop-count-badge" class="badge badge-primary px-2 font-monospace" style="font-size: 11px; white-space: nowrap; height: 32px; display: inline-flex; align-items: center; background-color: #004085;">
                            0 SOPS
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-1">
                        <span class="text-muted" style="font-size: 10.5px;"><i class="bi bi-info-circle mr-1 text-primary"></i>Live dynamic search filters by SOP Number from mssql.IN_0150F. Click any row or Select button to choose.</span>
                        <span class="text-muted" style="font-size: 10.5px;">Master Table: <strong class="text-dark">IN_0150F</strong></span>
                    </div>
                </div>

                <!-- Modal SOP Table -->
                <div class="scroll-table-container border" style="max-height: 380px; overflow-y: auto; border-radius: 4px; border-color: #cbd5e1 !important;" id="modal-sop-table-container">
                    <table class="table table-bordered table-hover mb-0 theme-table" id="modal-tbl-sop-results" style="font-size: 11.5px;">
                        <thead class="theme-thead" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="width: 45px; min-width: 45px; text-align: center;">No</th>
                                <th style="width: 170px; min-width: 170px; text-align: center;">SOP No.</th>
                                <th style="width: 110px; min-width: 110px; text-align: center;">Topic No.</th>
                                <th>Training Title / Description</th>
                                <th style="width: 80px; min-width: 80px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">LOADING SOP DIRECTORY...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <span class="text-muted mr-auto" style="font-size: 11px;">Single Source of Truth: <strong class="text-dark">mssql.IN_0150F</strong></span>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold px-3" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- E-Signature Modal (Password validation) -->
<div class="modal fade modal-obsidian" id="hg02EsignModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2300;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-lock-fill mr-2 text-warning"></i>ELECTRONIC SIGNATURE</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-4 px-4">
                <div class="text-center mb-3">
                    <p class="small text-muted mb-2">In compliance with GAMP 5, please re-authenticate to confirm this action.</p>
                    <div id="hg02-esign-action-badge" class="badge badge-warning text-dark font-weight-bold py-1 px-3 mb-3" style="font-size: 11px; text-transform: uppercase;">SIGNING ACTION</div>
                </div>
                
                <form id="hg02-esign-form" onsubmit="return false;" autocomplete="off">
                    <div class="form-group">
                        <label class="text-muted small text-uppercase font-weight-bold">User ID</label>
                        <input type="text" name="esign_user_id" class="form-control theme-input" value="{{ auth()->user()->EmpNo }}" readonly autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="text-muted small text-uppercase font-weight-bold">Password</label>
                        <input type="password" id="esign_password" name="esign_auth_pass" class="form-control theme-input" placeholder="ENTER YOUR LOGIN PASSWORD..." required autocomplete="current-password">
                    </div>
                    
                    <button type="button" class="btn btn-block btn-glow-orange mt-4" id="btn-confirm-esign-action" onclick="executeEsignAction()">
                        <i class="bi bi-vector-pen mr-2"></i>AUTHORIZE ACTION
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Save Success & Add Another Participant Prompt -->
<div class="modal fade" id="modalParticipantSuccessPrompt" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" style="z-index: 2400;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
        <div class="modal-content shadow-lg border-0" style="background: #ffffff; border-radius: 8px; overflow: hidden;">
            <div class="modal-header py-2 px-3" style="background: linear-gradient(90deg, #0f172a 0%, #004085 100%); color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; letter-spacing: 0.5px;">
                    <i class="bi bi-check-circle-fill text-success mr-2" style="font-size: 16px;"></i>TRANSACTION COMPLETED
                </h6>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 52px; height: 52px; background-color: #dcfce7; color: #16a34a; font-size: 26px;">
                        <i class="bi bi-person-check-fill"></i>
                    </span>
                </div>
                <h6 class="font-weight-bold text-dark mb-1" id="prompt-success-message">Training Record Saved Successfully!</h6>
                <p class="text-muted mb-4" style="font-size: 12px;" id="prompt-sub-message">The employee training record has been saved and synchronized.</p>
                
                <div class="p-3 rounded mb-4" style="background-color: #f1f5f9; border: 1.5px dashed #cbd5e1;">
                    <span class="font-weight-extrabold text-primary" style="font-size: 13.5px;">Add another participant?</span>
                </div>
                
                <div class="d-flex justify-content-center" style="gap: 12px;">
                    <button type="button" class="btn btn-primary px-4 font-weight-bold" id="btn-add-another-yes" style="background-color: #004085; border-color: #004085; min-width: 110px;">
                        <i class="bi bi-plus-circle mr-1"></i> YES
                    </button>
                    <button type="button" class="btn btn-outline-secondary px-4 font-weight-bold" id="btn-add-another-no" data-dismiss="modal" style="min-width: 110px;">
                        NO
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CONFIRM SINGLE UPDATE TO COMPETENCE (High-Contrast Executive Light)-->
<!-- ========================================================================= -->
<div class="modal fade" id="modalConfirmSingleCompetence" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" style="z-index: 2500;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 520px;">
        <div class="modal-content shadow-lg border" style="background: #ffffff; border-color: #004085 !important; border-radius: 8px; overflow: hidden;">
            <div class="modal-header py-2.5 px-3" style="background: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; letter-spacing: 0.5px; color: #ffffff;">
                    <i class="bi bi-question-circle-fill text-warning mr-2" style="font-size: 16px;"></i>ARE YOU SURE TO UPDATE?
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3.5" style="background: #ffffff;">
                <!-- Yellow / Amber Warning Card with Exclamation & Rectangle Icon -->
                <div class="p-3 rounded mb-3" style="background: #fffbeb; border: 1.5px solid #f59e0b; border-left: 6px solid #d97706; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);">
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <div class="d-flex align-items-center justify-content-center rounded" style="width: 36px; height: 36px; min-width: 36px; background: #fef3c7; border: 1.5px solid #d97706; color: #b45309; font-size: 19px;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div style="flex-grow: 1;">
                            <div class="font-weight-extrabold text-uppercase mb-1" style="color: #92400e; font-size: 11.5px; letter-spacing: 0.5px; font-weight: 900;">
                                <i class="bi bi-app mr-1" style="font-size: 11px;"></i> Important TND SOP Compliance Notice
                            </div>
                            <div style="color: #78350f; font-size: 11.5px; font-weight: 700; line-height: 1.45;">
                                This action will update this record status to <span class="badge" id="single-confirm-target-status" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-weight: 800;">COMPETENCE</span>. Make sure you have reviewed that the training complies with TND SOP and Requirement.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Record Details Preview -->
                <div class="p-3 rounded mb-2" style="background: #f8fafc; border: 1.5px solid #cbd5e1;">
                    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom" style="border-color: #e2e8f0 !important;">
                        <span class="font-weight-bold text-muted text-uppercase" style="font-size: 10.5px;">Record Details</span>
                        <span class="badge badge-warning text-dark font-weight-bold" id="single-confirm-action-badge" style="font-size: 10px;">ACTION: UPDATE STATUS</span>
                    </div>
                    <div class="row no-gutters mb-1.5" style="font-size: 11.5px;">
                        <div class="col-4 font-weight-bold text-muted">EMPLOYEE:</div>
                        <div class="col-8 font-weight-bold text-dark text-truncate" id="single-confirm-emp-display">-</div>
                    </div>
                    <div class="row no-gutters mb-1.5" style="font-size: 11.5px;">
                        <div class="col-4 font-weight-bold text-muted">TRAINING TITLE:</div>
                        <div class="col-8 font-weight-bold text-primary text-truncate" id="single-confirm-title-display">-</div>
                    </div>
                    <div class="row no-gutters mb-1.5" style="font-size: 11.5px;">
                        <div class="col-4 font-weight-bold text-muted">TOPIC NO:</div>
                        <div class="col-8 font-weight-bold font-monospace text-dark" id="single-confirm-topic-display">-</div>
                    </div>
                    <div class="row no-gutters" style="font-size: 11.5px;">
                        <div class="col-4 font-weight-bold text-muted">TRAINING DATE:</div>
                        <div class="col-8 font-weight-bold font-monospace text-dark" id="single-confirm-date-display">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="background: #f8fafc; border-top: 1.5px solid #cbd5e1; display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-dismiss="modal" style="height: 32px; min-width: 90px; text-transform: uppercase; font-size: 11px;">
                    Cancel
                </button>
                <button type="button" id="btnProceedSingleCompetence" class="sap-btn sap-btn-success font-weight-bold" onclick="executeSingleCompetenceUpdate()" style="height: 32px !important; min-height: 32px !important; font-size: 11px !important; padding: 4px 18px !important; text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="bi bi-check-circle-fill mr-1"></i> Proceed
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CONFIRM BULK UPDATE SELECTED (High-Contrast Executive Light)      -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalConfirmUpdateSelected" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" style="z-index: 2500;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 650px;">
        <div class="modal-content shadow-lg border" style="background: #ffffff; border-color: #004085 !important; border-radius: 8px; overflow: hidden;">
            <div class="modal-header py-2.5 px-3" style="background: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; letter-spacing: 0.5px; color: #ffffff;">
                    <i class="bi bi-check2-all text-warning mr-2" style="font-size: 18px;"></i>CONFIRM BULK UPDATE TO COMPETENCE
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3.5" style="background: #ffffff;">
                <!-- Yellow / Amber Warning Card with Exclamation & Rectangle Icon -->
                <div class="p-3 rounded mb-3" style="background: #fffbeb; border: 1.5px solid #f59e0b; border-left: 6px solid #d97706; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);">
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <div class="d-flex align-items-center justify-content-center rounded" style="width: 40px; height: 40px; min-width: 40px; background: #fef3c7; border: 1.5px solid #d97706; color: #b45309; font-size: 20px;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div style="flex-grow: 1;">
                            <div class="font-weight-extrabold text-uppercase mb-1" style="color: #92400e; font-size: 12px; letter-spacing: 0.5px; font-weight: 900;">
                                <i class="bi bi-app mr-1" style="font-size: 11px;"></i> Important TND SOP Compliance Notice
                            </div>
                            <div style="color: #78350f; font-size: 11.5px; font-weight: 700; line-height: 1.45;">
                                This action will update all checked rows status from <span class="badge" style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b; font-weight: 800;">ATTEND</span> to <span class="badge" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-weight: 800;">COMPETENCE</span>. Make sure you have review all the selected records comply with TND SOP and Requirement.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Selected Records Count & Preview Table -->
                <div class="d-flex justify-content-between align-items-center mb-1.5 px-1">
                    <span class="font-weight-extrabold text-dark text-uppercase" style="font-size: 11px;">
                        <i class="bi bi-list-check mr-1 text-primary"></i>Selected Records Preview
                    </span>
                    <span id="bulk-modal-count-badge" class="badge badge-success px-2.5 py-1 font-monospace" style="font-size: 11px; font-weight: 800; background-color: #15803d;">
                        0 RECORDS SELECTED
                    </span>
                </div>
                <div class="scroll-table-container border rounded" style="max-height: 180px; overflow-y: auto; border-color: #cbd5e1 !important; background: #ffffff;">
                    <table class="table table-sm table-bordered table-hover mb-0" id="tbl-bulk-confirm-preview" style="font-size: 10.5px;">
                        <thead style="position: sticky; top: 0; z-index: 2; background-color: #f1f5f9; color: #0f172a;">
                            <tr>
                                <th style="width: 35px; text-align: center; font-weight: 800;">#</th>
                                <th style="width: 75px; text-align: center; font-weight: 800;">EMP NO</th>
                                <th style="font-weight: 800;">TRAINING TITLE / TOPIC</th>
                                <th style="width: 85px; text-align: center; font-weight: 800;">DATE</th>
                                <th style="width: 70px; text-align: center; font-weight: 800;">CURRENT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Dynamic Rows -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="background: #f8fafc; border-top: 1.5px solid #cbd5e1; display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-dismiss="modal" style="height: 32px; min-width: 90px; text-transform: uppercase; font-size: 11px;">
                    Cancel
                </button>
                <button type="button" id="btnProceedBulkCompetence" class="sap-btn sap-btn-success font-weight-bold" onclick="executeBulkCompetenceUpdate()" style="height: 32px !important; min-height: 32px !important; font-size: 11px !important; padding: 4px 18px !important; text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="bi bi-check-circle-fill mr-1"></i> Proceed
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: AUTO-CLOSE TRANSACTION SUCCESS DIALOG                             -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalTransactionSuccessToast" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" style="z-index: 2600;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 380px;">
        <div class="modal-content shadow-lg border-0" style="background: #ffffff; border-radius: 8px; border: 2px solid #15803d !important; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35) !important;">
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 54px; height: 54px; background: #dcfce7; color: #15803d; border: 2px solid #15803d; font-size: 26px;">
                        <i class="bi bi-check-lg"></i>
                    </span>
                </div>
                <h5 class="font-weight-extrabold mb-1 text-uppercase" style="color: #0f172a; font-size: 14px; font-weight: 900; letter-spacing: 0.5px;" id="toast-success-title">TRANSACTION SUCCESSFUL</h5>
                <p class="font-weight-bold text-dark mb-2" style="font-size: 12px;" id="toast-success-message">Status updated to COMPETENCE successfully.</p>
                <div class="d-flex align-items-center justify-content-center font-weight-bold text-muted" style="font-size: 10.5px; gap: 6px;">
                    <span class="spinner-border spinner-border-sm text-success" role="status" style="width: 12px; height: 12px;"></span>
                    <span>Re-querying records...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: NO ATTEND RECORDS FOUND (High-Contrast Executive Light Mode)       -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalNoAttendRecords" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2600;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 490px;">
        <div class="modal-content shadow-lg border" style="background: #ffffff; border: 2px solid #004085 !important; border-radius: 8px; overflow: hidden; box-shadow: 0 15px 40px rgba(0, 40, 133, 0.25) !important;">
            <!-- Modal Header -->
            <div class="modal-header py-2.5 px-3" style="background: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; letter-spacing: 0.5px; color: #ffffff;">
                    <i class="bi bi-funnel-fill text-warning mr-2" style="font-size: 16px;"></i>RECORD FILTER NOTIFICATION
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <!-- Modal Body -->
            <div class="modal-body p-4" style="background: #ffffff;">
                <!-- Warning Notice Card -->
                <div class="p-3 rounded mb-3" style="background: #fffbeb; border: 1.5px solid #f59e0b; border-left: 6px solid #d97706; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);">
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <div class="d-flex align-items-center justify-content-center rounded" style="width: 40px; height: 40px; min-width: 40px; background: #fef3c7; border: 1.5px solid #d97706; color: #b45309; font-size: 20px;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div style="flex-grow: 1;">
                            <div class="font-weight-extrabold text-uppercase mb-1" style="color: #92400e; font-size: 12px; letter-spacing: 0.5px; font-weight: 900;">
                                <i class="bi bi-info-circle-fill mr-1"></i> No "ATTEND" Records Found
                            </div>
                            <div style="color: #1e293b; font-size: 12px; font-weight: 700; line-height: 1.5;" id="no-attend-modal-message">
                                No records with <span class="badge" style="background-color: #fef08a; color: #713f12; border: 1px solid #facc15; font-weight: 800; font-size: 10px; padding: 2px 6px;">ATTEND</span> status found in the current list.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Additional Context Hint -->
                <div class="px-3 py-2 rounded d-flex align-items-center" style="background: #f8fafc; border: 1px solid #cbd5e1; font-size: 11px; color: #475569; gap: 8px;">
                    <i class="bi bi-lightbulb-fill text-warning" style="font-size: 14px;"></i>
                    <span>All records in the current view may already have been updated to <strong>COMPETENCE</strong> or another evaluation status.</span>
                </div>
            </div>
            <!-- Modal Footer -->
            <div class="modal-footer py-2 px-3 justify-content-end" style="background: #f8fafc; border-top: 1.5px solid #cbd5e1;">
                <button type="button" class="sap-btn sap-btn-primary font-weight-bold" data-dismiss="modal" style="height: 34px !important; min-height: 34px !important; min-width: 90px; font-size: 11.5px !important; padding: 6px 18px !important; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                    <i class="bi bi-check-lg" style="font-size: 14px;"></i> OK
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: GENERIC HG02 EXECUTIVE NOTICE (High-Contrast Executive Light Mode) -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalHg02Notice" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2600;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 490px;">
        <div class="modal-content shadow-lg border" style="background: #ffffff; border: 2px solid #004085 !important; border-radius: 8px; overflow: hidden; box-shadow: 0 15px 40px rgba(0, 40, 133, 0.25) !important;">
            <div class="modal-header py-2.5 px-3" id="hg02NoticeHeader" style="background: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; letter-spacing: 0.5px; color: #ffffff;">
                    <i id="hg02NoticeIcon" class="bi bi-info-circle-fill text-warning mr-2" style="font-size: 16px;"></i>
                    <span id="hg02NoticeTitle">SYSTEM NOTIFICATION</span>
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #ffffff;">
                <div class="p-3 rounded mb-2" id="hg02NoticeCard" style="background: #fffbeb; border: 1.5px solid #f59e0b; border-left: 6px solid #d97706; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);">
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <div id="hg02NoticeCardIconBox" class="d-flex align-items-center justify-content-center rounded" style="width: 40px; height: 40px; min-width: 40px; background: #fef3c7; border: 1.5px solid #d97706; color: #b45309; font-size: 20px;">
                            <i id="hg02NoticeCardIcon" class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div style="flex-grow: 1;">
                            <div class="font-weight-extrabold text-uppercase mb-1" id="hg02NoticeSubtitle" style="color: #92400e; font-size: 12px; letter-spacing: 0.5px; font-weight: 900;">
                                Attention
                            </div>
                            <div style="color: #1e293b; font-size: 12px; font-weight: 700; line-height: 1.5;" id="hg02NoticeMessage">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 justify-content-end" style="background: #f8fafc; border-top: 1.5px solid #cbd5e1;">
                <button type="button" class="sap-btn sap-btn-primary font-weight-bold" data-dismiss="modal" style="height: 34px !important; min-height: 34px !important; min-width: 90px; font-size: 11.5px !important; padding: 6px 18px !important; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                    <i class="bi bi-check-lg" style="font-size: 14px;"></i> OK
                </button>
            </div>
        </div>
    </div>
</div>
