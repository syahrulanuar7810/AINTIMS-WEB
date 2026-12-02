<div style="display: none !important;">
    <input type="hidden" id="cboType" name="Type" value="OJT">
    <input type="hidden" id="txtSessionOJTNo" name="OJTCodeNo" value="-">
    <input type="hidden" id="txtTrainer" name="TrainerEmpNo" value="">
    <input type="hidden" id="txtOrigTitle" name="OrigTitle" value="">
    <input type="hidden" id="txtOrigTDate" name="OrigTDate" value="">
</div>

<!-- Card 2.1: Training Session Details -->
<div class="hg02-card" id="card-session-details" style="flex: 0 0 auto; overflow: visible !important; position: relative !important; z-index: 1050 !important;">
    <div class="hg02-card-header d-flex justify-content-between align-items-center" style="padding: 0 10px !important;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" class="btn btn-sm topic-reopen-btn" onclick="toggleTopicListing()" title="Reopen Topic Listing Sidebar">
                <i class="bi bi-chevron-double-right mr-1"></i> SHOW TOPICS
            </button>
            <span class="sap-card-title"><i class="bi bi-calendar-event text-warning"></i> Training Session Details :</span>
        </div>
        {{-- Mode indicator moved to User Info Card per user request --}}
        <span class="badge badge-primary text-white font-weight-bold d-none" id="mode-indicator" style="font-size: 9.5px; font-weight: 800; letter-spacing: 0.5px; padding: 3px 8px; border-radius: 4px; background-color: #004085 !important;">NORMAL MODE</span>
    </div>
    <div class="hg02-card-body" style="padding: 6px 10px; overflow: visible !important; position: relative !important;">
        <!-- 2-Column Split: 80% Form Fields | 20% Status & Action Pod -->
        <div class="d-flex align-items-stretch" style="gap: 12px; width: 100%;">
            
            <!-- Column 1 (80%): Session Details Form Fields -->
            <div style="flex: 0 0 calc(80% - 6px); max-width: calc(80% - 6px); display: flex; flex-direction: column; gap: 4px;">
                
                <!-- Row 1: Topic No, Category -->
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <div class="form-row-dense mb-0" style="flex: 0 0 auto;">
                        <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Topic No :</label>
                        <div class="input-group input-group-sm" style="width: 140px; flex-shrink: 0;">
                            <input type="text" id="txtOJTNo" name="TopicNo" class="form-control theme-input font-weight-bold font-monospace" style="color: #dc2626 !important; font-size: 12px;" placeholder="TR0000">
                            <div class="input-group-append">
                                <button type="button" id="btnOpenTopicSearch" class="btn btn-sm btn-outline-dark px-2 py-0" onclick="openTopicSearch()" title="Browse Sessions / Topics" style="height: 25px;"><i class="bi bi-search"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="form-row-dense mb-0" style="flex: 0 0 auto;">
                        <label class="lbl-dense mb-0" style="width: 70px; min-width: 70px; flex-shrink: 0; text-align: right;">Category :</label>
                        <select id="cboCategory" name="Category" class="form-control theme-input font-weight-bold" style="min-width: 215px; width: auto; flex-shrink: 0;" onchange="adjustFormForTrainerCategory(this.value)">
                            <option value="Internal" selected>Internal</option>
                            <option value="External">External</option>
                            <option value="IN-HOUSE With EXTERNAL TRAINER">IN-HOUSE With EXTERNAL TRAINER</option>
                        </select>
                    </div>

                    <input type="hidden" id="txtTrainer1" name="TrainerExternal" value="">
                </div>

                <!-- Row 2: Training Date, No of Day, Cost (MYR), and Inline Trainer Name Block -->
                <div class="d-flex align-items-end" style="gap: 8px;">
                    <div class="form-row-dense mb-0" style="flex: 0 0 auto;">
                        <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Training Date :</label>
                        <input type="date" id="txtTDate" name="TDate" class="form-control theme-input font-weight-bold" style="width: 130px; flex-shrink: 0;" value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="form-row-dense mb-0" style="flex: 0 0 auto;">
                        <label class="lbl-dense mb-0" style="width: 65px; min-width: 65px; flex-shrink: 0; text-align: right;">No of Day :</label>
                        <input type="number" id="txtNOD" name="NOD" class="form-control theme-input text-right font-weight-bold" style="width: 48px; flex-shrink: 0;" value="1.0" step="0.5" min="0.5">
                    </div>

                    <div class="form-row-dense mb-0" style="flex: 0 0 auto;">
                        <label class="lbl-dense mb-0" style="width: 68px; min-width: 68px; flex-shrink: 0; text-align: right;">Cost (MYR) :</label>
                        <input type="number" id="txtCost" name="Cost" class="form-control theme-input text-right font-weight-bold" style="width: 60px; flex-shrink: 0;" value="0.00" step="0.01" min="0" placeholder="0.00">
                    </div>

                    <!-- Trainer Block: Trainer Name label sitting on top of empno field (similar to Status in Column 2) -->
                    <div id="trainer-block" class="position-relative flex-grow-1" style="display: flex; flex-direction: column; gap: 2px;">
                        <label class="lbl-dense mb-0" id="lblTrainerName" style="font-size: 11px; font-weight: 900; color: #004085; text-transform: uppercase; letter-spacing: 0.5px;">Trainer Name :</label>
                        <div class="d-flex align-items-center position-relative" style="gap: 6px; width: 100%;">
                            <!-- empNo textfield (before trainer listbox, shown when Internal) -->
                            <input type="text" id="txtTrainerEmpNo" name="TrainerEmpNoDisplay" class="form-control theme-input font-weight-bold font-monospace text-center" style="width: 75px; min-width: 75px; flex-shrink: 0;" placeholder="EMP NO" autocomplete="off" title="Trainer Staff Number">

                            <!-- OJT Internal: select dropdown of assigned topic trainers -->
                            <select id="cboTrainer" class="form-control theme-input font-weight-bold flex-grow-1" style="min-width: 140px;">
                                <option value="">SELECT TRAINER...</option>
                            </select>

                            <!-- SKILL Internal / External: textfield for Trainer Name (with live autofilter when Internal) -->
                            <input type="text" id="txtTrainerName" name="TrainerName" class="form-control theme-input flex-grow-1 font-weight-bold d-none" placeholder="TRAINER NAME..." autocomplete="off">

                            <!-- Autofilter Dropdown for SKILL Internal Trainer Search -->
                            <div id="trainer-live-search-dropdown" class="trainer-autocomplete-dropdown shadow-lg d-none">
                                <div id="trainer-live-search-list"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Training Title & SOP No (Aligned to Row 4) -->
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <div class="form-row-dense mb-0 flex-grow-1">
                        <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Training Title :</label>
                        <input type="text" id="txtTitle" name="Title" class="form-control theme-input flex-grow-1 font-weight-bold" placeholder="TRAINING TITLE / TOPIC DESCRIPTION...">
                    </div>
                    <div class="form-row-dense mb-0 d-flex align-items-center justify-content-end" style="width: 230px; min-width: 230px; flex: 0 0 230px;">
                        <label class="lbl-dense mb-0" style="width: 70px; min-width: 70px; flex-shrink: 0; text-align: right; margin-right: 6px;">SOP No :</label>
                        <input type="text" id="txtSOPNo" name="SOPNo" class="form-control theme-input font-weight-bold font-monospace" style="width: 154px; flex-shrink: 0;" placeholder="IO-...">
                    </div>
                </div>

                <!-- Row 4: Training Venue & Evaluation Period (M) (Aligned to Row 3) -->
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <div class="form-row-dense mb-0 flex-grow-1" style="position: relative !important; z-index: 1060 !important;">
                        <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Training Venue :</label>
                        <div class="position-relative flex-grow-1" style="position: relative !important;">
                            <input type="text" id="txtVenue" name="Venue" class="form-control theme-input flex-grow-1 font-weight-bold" placeholder="VENUE / LOCATION (AUTO-SUGGESTS PREVIOUS)..." autocomplete="off">
                            <!-- Auto-suggestion dropdown for Venue -->
                            <div id="venue-live-search-dropdown" class="d-none" style="display: none; position: absolute; top: calc(100% + 2px); left: 0; right: 0; min-width: 280px; background: #ffffff; border: 1.5px solid #004085; border-radius: 4px; box-shadow: 0 10px 30px rgba(0,0,0,0.35); z-index: 99999 !important; max-height: 220px; overflow-y: auto;">
                                <div id="venue-live-search-list"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-row-dense mb-0 d-flex align-items-center justify-content-end" style="width: 230px; min-width: 230px; flex: 0 0 230px;">
                        <label class="lbl-dense mb-0" style="width: 130px; min-width: 130px; flex-shrink: 0; text-align: right; margin-right: 6px;">Evaluation Period (M) :</label>
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <input type="number" id="txtPeriod" name="Period" class="form-control theme-input text-center font-weight-bold" style="width: 45px; flex-shrink: 0;" value="6" min="1">
                            <span class="lbl-dense mb-0 font-weight-bold mr-1" style="color: #0f172a !important; font-size: 10.5px !important; font-weight: 800 !important; text-transform: uppercase;">MONTH</span>
                        </div>
                    </div>
                </div>

                <!-- Row 5: Assessment Method (All with Checkboxes, Inline HG08 Design) -->
                <div class="d-flex align-items-center mt-1" style="gap: 8px;">
                    <div class="form-row-dense mb-0 flex-grow-1 d-flex align-items-center" id="assessment_method_box" style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 4px; padding: 3px 10px; min-height: 32px; gap: 8px;">
                        <label class="lbl-dense mb-0 font-weight-bold" style="width: 130px; min-width: 130px; flex-shrink: 0; color: #004085; font-size: 10px; text-transform: uppercase; letter-spacing: 0.3px;">Assessment Method :</label>
                        <div class="d-flex align-items-center flex-wrap flex-grow-1" style="gap: 2px 14px; font-size: 10px; font-weight: 700;">
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_nr" name="method_nr" value="1" onchange="handleAssessmentMethodChange('nr', this.checked)">
                                <label class="custom-control-label font-weight-bold" for="chk_method_nr" id="lbl_method_nr" style="color: #dc2626 !important; cursor: pointer; user-select: none;">Not Required</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_prac" name="method_prac" value="1" onchange="handleAssessmentMethodChange('prac', this.checked)">
                                <label class="custom-control-label font-weight-bold" for="chk_method_prac" id="lbl_method_prac" style="color: #0369a1 !important; cursor: pointer; user-select: none;">Practical Test</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_paper" name="method_paper" value="1" onchange="handleAssessmentMethodChange('paper', this.checked)">
                                <label class="custom-control-label font-weight-bold" for="chk_method_paper" id="lbl_method_paper" style="color: #004085 !important; cursor: pointer; user-select: none;">Paper Test</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_tee" name="TEE_Status" value="Yes" onchange="handleAssessmentMethodChange('tee', this.checked)">
                                <label class="custom-control-label font-weight-bold" for="chk_method_tee" id="lbl_method_tee" style="color: #0284c7 !important; cursor: pointer; user-select: none;" title="6 Month Training Effectiveness Evaluation (F-Y-020)">6M TEE</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_ojt" name="method_ojt" value="1" onchange="handleAssessmentMethodChange('ojt', this.checked)">
                                <label class="custom-control-label font-weight-bold" for="chk_method_ojt" id="lbl_method_ojt" style="color: #0d9488 !important; cursor: pointer; user-select: none;">On Job Observation</label>
                            </div>
                        </div>
                        <span id="display_assessment_summary" class="badge badge-secondary ml-auto" style="font-size: 8.5px; font-weight: 800; padding: 2px 7px; letter-spacing: 0.3px;">ATTENDANCE ONLY</span>
                    </div>
                </div>

            </div>

            <!-- Column 2 (20%): TnD Status & Action Pod -->
            <div style="flex: 0 0 calc(20% - 6px); max-width: calc(20% - 6px); min-width: 170px; border-left: 1.5px solid #cbd5e1; padding-left: 10px; display: flex; flex-direction: column; justify-content: center; gap: 8px;">
                
                <!-- Status on Top (Reduced to 70% Width) -->
                <div style="width: 70%; display: flex; flex-direction: column; gap: 2px;">
                    <label class="lbl-dense mb-0" style="font-size: 11px; font-weight: 900; color: #004085; text-transform: uppercase; letter-spacing: 0.5px;">Status :</label>
                    <select id="cboStatus" name="Status" class="form-control theme-input font-weight-bold w-100 status-competence" style="height: 36px; font-size: 11px !important; font-weight: 900 !important; border-radius: 4px; text-transform: uppercase; cursor: pointer;" onchange="handleStatusChange(this.value)">
                        <option value="COMPETENCE" selected>COMPETENCE</option>
                        <option value="OBSERVATION">OBSERVATION</option>
                        <option value="RE-TRAINING">RE-TRAINING</option>
                    </select>
                </div>

                <!-- Update Status Button Below (Reduced to 70% Width, Height 36px to match Top Card Button) -->
                <button type="button" id="btnUpdateToCompetence" class="sap-btn sap-btn-secondary font-weight-bold btn-update-competence" onclick="updateStatus()" title="Apply selected status from combobox to record" disabled style="width: 70%; height: 36px !important; min-height: 36px !important; font-size: 10.5px !important; padding: 6px 8px !important; display: inline-flex; align-items: center; justify-content: center; text-align: center; white-space: nowrap; opacity: 0.5; cursor: not-allowed;">
                    <i class="bi bi-patch-check-fill mr-1" style="font-size: 13px;"></i> UPDATE STATUS
                </button>

                <!-- Cancel / Restore Row Button (Below Update to Competence, grey/locked by default, turns executive yellow when row loaded) -->
                <button type="button" id="btnCancelLoadedRecord" class="sap-btn sap-btn-secondary font-weight-bold" onclick="cancelLoadedRecord()" title="Cancel and restore the loaded record back to the list" disabled style="width: 70%; height: 32px !important; min-height: 32px !important; font-size: 11px !important; padding: 4px 8px !important; display: inline-flex; align-items: center; justify-content: center; text-align: center; white-space: nowrap; opacity: 0.5; cursor: not-allowed; transition: all 0.2s ease;">
                    <i class="bi bi-arrow-counterclockwise mr-1"></i> CANCEL
                </button>

            </div>

        </div>
    </div>
</div>
