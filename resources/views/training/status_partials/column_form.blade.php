        <!-- COLUMN 2: Session Setup Form (Middle, Width 5/12) -->
        <div class="col-md-5">
            <!-- Quick Guide Tips Card -->
            <div id="helpTipsCard" class="card mb-2 shadow-sm" style="background: #ffffff !important; border: 1.5px solid #004085 !important; border-left: 5.5px solid #004085 !important; border-radius: 6px; box-shadow: 0 4px 14px rgba(0, 64, 133, 0.2) !important; display: none;">
                <div class="card-body p-2.5" style="background: transparent !important;">
                    <div class="d-flex align-items-start">
                        <i class="bi bi-info-circle-fill mr-2 flex-shrink-0" style="color: #004085; font-size: 16px; margin-top: 1px;"></i>
                        <div class="flex-grow-1">
                            <h6 class="mb-1 font-weight-bold" style="font-size: 11.5px; letter-spacing: 0.4px; text-transform: uppercase; color: #004085 !important; font-weight: 900 !important;">Quick Guide</h6>
                            <p class="mb-2" style="font-size: 11.5px; line-height: 1.5; color: #000000 !important; font-weight: 700 !important; margin-bottom: 8px !important;">
                                To begin, please select a training session from the list. Click the <strong style="color: #004085; font-weight: 900; text-decoration: underline;">Edit</strong> button in the toolbar to reschedule, postpone, or cancel the session.
                            </p>
                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                                <label class="d-flex align-items-center mb-0" style="font-size: 11px; cursor: pointer; font-weight: 800; color: #000000 !important; text-transform: none !important;">
                                    <input type="checkbox" id="chkDontShowAgain" class="mr-1.5" style="transform: scale(1.1);">
                                    Don't show this again
                                </label>
                                <button type="button" class="btn btn-xs px-3 font-weight-bold" id="btnDismissTips">GOT IT</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <form id="hg07Form">
                <div class="sap-card">
                    <div class="sap-card-header d-flex justify-content-between align-items-center" style="padding: 6px 12px !important;">
                        <h5 class="sap-card-title mb-0"><i class="bi bi-file-earmark-ruled text-primary"></i> Training Session Management</h5>
                        <label class="d-flex align-items-center mb-0 text-muted" style="font-size: 10px; cursor: pointer; font-weight: normal; text-transform: none !important;">
                            <input type="checkbox" id="chkShowAgainTips" class="mr-1" style="transform: scale(0.95);">
                            Show Help Tips
                        </label>
                    </div>
                    <div class="card-body p-3">
                        <!-- Session code, Type, Target, OJT, Topic No -->
                        <div class="row row-tight">
                            <div class="col-md-3 mb-2.5">
                                <label class="sap-label">Session Code</label>
                                <input type="text" id="TRS" class="form-control sap-input sap-input-readonly" readonly required style="font-size: 11px;">
                            </div>
                            <div class="col-md-3 mb-2.5">
                                <label class="sap-label">Training Type</label>
                                <input type="text" id="TrainingType" class="form-control sap-input sap-input-readonly" readonly style="font-size: 10.5px;">
                            </div>
                            <div class="col-md-2 mb-2.5">
                                <label class="sap-label">Target</label>
                                <input type="number" id="Target" name="Target" class="form-control sap-input sap-input-readonly" readonly required min="1" style="font-size: 11px;">
                            </div>
                            <div class="col-md-2 mb-2.5">
                                <label class="sap-label text-warning"><i class="bi bi-search"></i> OJT CODE NO.</label>
                                <input type="text" id="OJTNo" class="form-control sap-input sap-input-readonly" readonly style="font-size: 11px;">
                            </div>
                            <div class="col-md-2 mb-2.5">
                                <label class="sap-label text-info">Topic No</label>
                                <input type="text" id="TopicNo" class="form-control sap-input sap-input-readonly" readonly style="font-size: 11px;">
                            </div>
                        </div>

                        <!-- Training Title -->
                        <div class="row">
                            <div class="col-md-12 mb-2.5">
                                <label class="sap-label">Training Title</label>
                                <input type="text" id="TName" name="TName" class="form-control sap-input sap-input-readonly" readonly required>
                            </div>
                        </div>

                        <!-- Session Status (Repositioned under Training Title) -->
                        <div class="row" style="margin-bottom: 15px !important;">
                            <div class="col-md-6 mb-2.5">
                                <label class="sap-label text-primary font-weight-bold mb-0">Session Status</label>
                                <span class="d-block text-muted font-italic mb-1" style="font-size: 9.5px; text-transform: none; line-height: 1.2;">To verify or update the Training session, please click Edit button</span>
                                <select id="Status" name="Status" class="form-control sap-input sap-input-readonly" disabled style="border-color: #004085 !important;">
                                    <option value="OPEN">OPEN (1. Created / Open until Training Day)</option>
                                    <option value="IN_PROGRESS">IN-PROGRESS (2. Attendance / Self-Registration Active)</option>
                                    <option value="CLOSED">CLOSED (3. Verified & Closed)</option>
                                    <option value="POSTPONED">POSTPONED</option>
                                    <option value="CANCEL">CANCEL</option>
                                </select>
                                <div id="cancelReasonWrapper" class="mt-2 d-none">
                                    <label class="sap-label text-danger font-weight-bold mb-1">Cancellation Reason</label>
                                    <input type="text" id="CancelReason" name="CancelReason" class="form-control sap-input sap-input-readonly" readonly placeholder="Enter reason for cancellation...">
                                </div>
                                <div id="postponedDateWrapper" class="mt-2 d-none">
                                    <label class="sap-label text-warning font-weight-bold mb-1">Postponed New Date</label>
                                    <input type="date" id="PostponedDate" name="PostponedDate" class="form-control sap-input sap-input-readonly" readonly>
                                </div>
                            </div>
                        </div>

                        <!-- Date Range -->
                        <div class="row">
                            <div class="col-md-6 mb-2.5">
                                <label class="sap-label" id="lblTSDate">Start Date</label>
                                <input type="date" id="TSDate" name="TSDate" class="form-control sap-input sap-input-readonly" readonly required>
                            </div>
                            <div class="col-md-6 mb-2.5">
                                <label class="sap-label" id="lblTEDate">End Date</label>
                                <input type="date" id="TEDate" name="TEDate" class="form-control sap-input sap-input-readonly" readonly required>
                            </div>
                        </div>

                        <!-- Time Range -->
                        <div class="row">
                            <div class="col-md-6 mb-2.5">
                                <label class="sap-label">Start Time</label>
                                <input type="time" id="TSTime" name="TSTime" class="form-control sap-input sap-input-readonly" readonly>
                            </div>
                            <div class="col-md-6 mb-2.5">
                                <label class="sap-label">End Time</label>
                                <input type="time" id="TETime" name="TETime" class="form-control sap-input sap-input-readonly" readonly>
                            </div>
                        </div>

                        <!-- Venue & TEE Status -->
                        <div class="row">
                            <div class="col-md-8 mb-2.5">
                                <label class="sap-label">Venue</label>
                                <input type="text" id="Venue" name="Venue" class="form-control sap-input sap-input-readonly" readonly placeholder="Enter training venue...">
                            </div>
                            <div class="col-md-4 mb-2.5">
                                <label class="sap-label">TEE Required</label>
                                <select id="TEE_Status" name="TEE_Status" class="form-control sap-input sap-input-readonly" disabled>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                        </div>

                        <!-- Trainer setup -->
                        <div class="row">
                            <div class="col-md-3 mb-2.5">
                                <label class="sap-label">Trainer Type</label>
                                <select id="TrainerType" name="TrainerType" class="form-control sap-input sap-input-readonly" disabled onchange="handleTrainerTypeChange()">
                                    <option value="INTERNAL">INTERNAL</option>
                                    <option value="EXTERNAL">EXTERNAL</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2.5">
                                <label class="sap-label" id="lblTrainerCode">Trainer Emp No</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="Trainer" name="Trainer" class="form-control sap-input sap-input-readonly" readonly placeholder="Emp No..." onchange="lookupTrainer()">
                                    <div class="input-group-append">
                                        <button class="btn btn-primary sap-input-readonly py-0 px-2" type="button" id="btnSearchTrainer" disabled onclick="triggerTrainerLookup()"><i class="bi bi-search"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5 mb-2.5">
                                <label class="sap-label">Trainer Name</label>
                                <input type="text" id="TrainerName" name="TrainerName" class="form-control sap-input sap-input-readonly" readonly placeholder="Trainer Name...">
                            </div>
                        </div>

                        <!-- Pax Summary Stats -->
                        <div class="row mt-2.5">
                            <div class="col-md-12">
                                <label class="sap-label d-flex justify-content-between align-items-center mb-1">
                                    <span><i class="bi bi-people-fill text-primary"></i> PAX SUMMARY</span>
                                    <span class="text-muted font-normal font-italic" style="font-size: 9px; text-transform: none;">Real-time headcount status</span>
                                </label>
                                <div class="pax-summary-container">
                                    <div class="row no-gutters pax-summary-row">
                                        <!-- Target -->
                                        <div class="col-4 pax-summary-col">
                                            <div class="pax-stat-card pax-stat-target">
                                                <div class="pax-card-top">
                                                    <span class="pax-icon-wrap"><i class="bi bi-bullseye"></i></span>
                                                    <span class="pax-stat-title">Target</span>
                                                </div>
                                                <div class="pax-stat-val-wrap">
                                                    <span id="lblTarget" class="pax-stat-number">0</span>
                                                    <span class="pax-stat-unit">Seats</span>
                                                </div>
                                                <div class="pax-card-foot">Total Quota</div>
                                            </div>
                                        </div>
                                        <!-- Registered -->
                                        <div class="col-4 pax-summary-col">
                                            <div class="pax-stat-card pax-stat-registered">
                                                <div class="pax-card-top">
                                                    <span class="pax-icon-wrap"><i class="bi bi-person-check-fill"></i></span>
                                                    <span class="pax-stat-title">Registered</span>
                                                </div>
                                                <div class="pax-stat-val-wrap">
                                                    <span id="lblRegistered" class="pax-stat-number">0</span>
                                                    <span class="pax-stat-unit">Pax</span>
                                                </div>
                                                <div class="pax-card-foot">Enrolled</div>
                                            </div>
                                        </div>
                                        <!-- Attendee -->
                                        <div class="col-4 pax-summary-col">
                                            <div class="pax-stat-card pax-stat-attendee">
                                                <div class="pax-card-top">
                                                    <span class="pax-icon-wrap"><i class="bi bi-patch-check-fill"></i></span>
                                                    <span class="pax-stat-title">Attendee</span>
                                                </div>
                                                <div class="pax-stat-val-wrap">
                                                    <span id="lblActual" class="pax-stat-number">0</span>
                                                    <span class="pax-stat-unit">Pax</span>
                                                </div>
                                                <div class="pax-card-foot">Verified / Present</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr style="border-top: 1px dashed #cbd5e1; margin-top: 15px; margin-bottom: 15px;">

                        <!-- Budget Category & Trainer Fee -->
                        <div class="row">
                            <div class="col-md-8 mb-2.5">
                                <label class="sap-label">Budget Category</label>
                                <select id="BudgetCategory" name="BudgetCategory" class="form-control sap-input sap-input-readonly" disabled>
                                    <option value="">- SELECT BUDGET -</option>
                                    <option value="MAN, QMC, ENG, MATW">MAN, QMC, ENG, MATW</option>
                                    <option value="BSS">BSS</option>
                                    <option value="ADP, FIN, IFT">ADP, FIN, IFT</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2.5">
                                <label class="sap-label">Trainer Fee</label>
                                <input type="number" id="TrainerFee" name="TrainerFee" class="form-control sap-input sap-input-readonly" readonly placeholder="0.00" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
