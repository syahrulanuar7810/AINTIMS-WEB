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
                    <i class="bi bi-cursor-fill mr-1 text-primary"></i> Click any row to select and load details into HG01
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
<div class="modal fade modal-obsidian" id="hg01EsignModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2300;">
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
                    <div id="hg01-esign-action-badge" class="badge badge-warning text-dark font-weight-bold py-1 px-3 mb-3" style="font-size: 11px; text-transform: uppercase;">SIGNING ACTION</div>
                </div>
                
                <form id="hg01-esign-form" onsubmit="return false;" autocomplete="off">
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
