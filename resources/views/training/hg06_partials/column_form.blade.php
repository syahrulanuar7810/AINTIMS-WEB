<!-- COLUMN 3 (TOP RIGHT): Training Session Details & Specifications -->
<div class="sap-card h-100 d-flex flex-column w-100" id="colSessionSetup" style="max-width: 100%; overflow: hidden;">
    <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085; color: #ffffff;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-file-earmark-medical mr-1" style="color: #ffffff;"></i> TRAINING SESSION DETAILS
        </h5>
        <span class="badge" id="sessionStatusBadge" style="font-size: 9.5px; font-weight: 800; background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 2px 7px;">
            NO SESSION SELECTED
        </span>
    </div>
    
    <div class="card-body p-2 d-flex flex-column justify-content-start flex-grow-1 w-100" style="overflow: hidden; background-color: #ffffff; min-height: 0; gap: 4px;">
        <!-- ROW 0: Training Summary KPI Cards (Target with Thick Red Border, Registered, Open Seat Balance) -->
        <div class="row row-tight align-items-stretch" id="sessionKpiRow" style="margin-bottom: 6px; margin-top: 2px;">
            <!-- KPI 1: Target Capacity (Thick Red Border as requested) -->
            <div class="col-4">
                <div class="d-flex align-items-center justify-content-between rounded shadow-sm" style="background-color: #ffffff !important; border: 3px solid #dc2626 !important; border-radius: 6px !important; height: 52px; min-height: 52px; padding: 4px 10px; box-shadow: 0 2px 6px rgba(220, 38, 38, 0.15) !important;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.2;">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <i class="bi bi-people-fill text-danger" style="font-size: 13px; color: #dc2626;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 9px; color: #dc2626; letter-spacing: 0.3px;">Target (Pax)</span>
                        </div>
                        <span class="badge mt-0.5 font-weight-bold" style="font-size: 7.5px; background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca; width: fit-content; padding: 1px 4px;">TOTAL QUOTA</span>
                    </div>
                    <span id="lblTargetPax" class="font-weight-bold font-monospace" style="font-size: 22px; color: #dc2626; line-height: 1;">0</span>
                </div>
            </div>

            <!-- KPI 2: Enrolled / Registered -->
            <div class="col-4">
                <div class="d-flex align-items-center justify-content-between rounded border shadow-xs" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 1.5px solid #7dd3fc !important; border-left: 5px solid #0284c7 !important; height: 52px; min-height: 52px; padding: 4px 10px;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.2;">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <i class="bi bi-person-check-fill" style="font-size: 13px; color: #0284c7;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 9px; color: #0369a1; letter-spacing: 0.3px;">Registered</span>
                        </div>
                        <span class="badge mt-0.5 font-weight-bold" style="font-size: 7.5px; background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; width: fit-content; padding: 1px 4px;">ENROLLED</span>
                    </div>
                    <span id="lblRegisteredPax" class="font-weight-bold font-monospace" style="font-size: 22px; color: #0284c7; line-height: 1;">0</span>
                </div>
            </div>

            <!-- KPI 3: Open Seat Balance -->
            <div class="col-4">
                <div id="cardSeatBalance" class="d-flex align-items-center justify-content-between rounded border shadow-xs" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #86efac !important; border-left: 5px solid #16a34a !important; height: 52px; min-height: 52px; padding: 4px 10px;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.2;">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <i class="bi bi-ticket-perforated-fill" id="iconSeatBalance" style="font-size: 13px; color: #16a34a;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 9px; color: #15803d; letter-spacing: 0.3px;">Seat Balance</span>
                        </div>
                        <span id="badgeSeatBalance" class="badge mt-0.5 font-weight-bold" style="font-size: 7.5px; background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; width: fit-content; padding: 1px 4px;">SEATS OPEN</span>
                    </div>
                    <span id="lblOpenSeatBalance" class="font-weight-bold font-monospace" style="font-size: 22px; color: #16a34a; line-height: 1;">0</span>
                </div>
            </div>
        </div>

        <!-- Session Specifications Form (Excluded refresh/new button as requested) -->
        <div class="d-flex flex-column" style="gap: 4px;">
            <!-- Row 1: TRS Number (clean readonly input), Training Type, OJT Code -->
            <div class="row row-tight mb-0">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800; color: #004085;">TRS Number</label>
                    <input type="text" id="detailTrs" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 10.5px; font-family: monospace;">
                </div>
                <div class="col-4">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Training Type</label>
                    <input type="text" id="detailType" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-5">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800; color: #004085;">OJT Code No.</label>
                    <input type="text" id="detailOjt" class="form-control sap-input sap-input-readonly font-weight-bold font-monospace" readonly value="-" style="height: 24px; font-size: 9.5px; color: #004085;">
                </div>
            </div>

            <!-- Row 2: Topic No & Title -->
            <div class="row row-tight mb-0">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800; color: #004085;">Topic Number</label>
                    <input type="text" id="detailTopicNo" class="form-control sap-input sap-input-readonly font-weight-bold font-monospace" readonly value="-" style="height: 24px; font-size: 10px;">
                </div>
                <div class="col-9">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Training Title</label>
                    <input type="text" id="detailTName" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 10px;" title="-">
                </div>
            </div>

            <!-- Row 3: Dates & Times -->
            <div class="row row-tight mb-0">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Start Date</label>
                    <input type="text" id="detailTSDate" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">End Date</label>
                    <input type="text" id="detailTEDate" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Start Time</label>
                    <input type="text" id="detailTSTime" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">End Time</label>
                    <input type="text" id="detailTETime" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
            </div>

            <!-- Row 4: Venue, Budget, TEE Required -->
            <div class="row row-tight mb-0">
                <div class="col-5">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Venue</label>
                    <input type="text" id="detailVenue" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-4">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Budget Category</label>
                    <input type="text" id="detailBudget" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">TEE Required</label>
                    <input type="text" id="detailTEERequired" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
            </div>

            <!-- Row 5: Trainer Type, Trainer Emp No, Trainer Name -->
            <div class="row row-tight mb-0">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Trainer Type</label>
                    <input type="text" id="detailTrainerType" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly value="INTERNAL" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Trainer Emp</label>
                    <input type="text" id="detailTrainerEmp" class="form-control sap-input sap-input-readonly font-weight-bold font-monospace" readonly value="-" style="height: 24px; font-size: 9.5px;">
                </div>
                <div class="col-6">
                    <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Trainer Name</label>
                    <input type="text" id="detailTrainerName" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="-" style="height: 24px; font-size: 9.5px;" title="-">
                </div>
            </div>

            <!-- Row 6: Fee (Col-2) & Evaluation Type (Col-10) Full Width Single Line -->
            <div class="row row-tight align-items-stretch mb-0">
                <!-- Fee (RM) placed under Trainer Type (Col-2) -->
                <div class="col-2 mb-0 d-flex flex-column">
                    <label class="sap-label mb-0" style="font-size: 9px;">Fee (RM)</label>
                    <input type="text" id="detailFee" class="form-control sap-input sap-input-readonly font-weight-bold text-right" readonly value="0.00" style="height: 25px; font-size: 10px; width: 100%; padding: 2px 4px;">
                </div>

                <!-- Evaluation Type (Assessment) (Col-10) - Single Line Display -->
                <div class="col-10 mb-0 d-flex flex-column">
                    <div class="bg-light border rounded h-100 d-flex flex-column justify-content-center" style="border-color: #cbd5e1 !important; padding: 4px 10px !important; min-height: 48px;">
                        <label class="sap-label mb-1" style="font-size: 9px; color: #004085; font-weight: 700; display: block; line-height: 1;">Evaluation Type (Assessment)</label>
                        <div class="d-flex align-items-center flex-nowrap" style="gap: 12px; font-size: 9px; font-weight: 700; white-space: nowrap; overflow-x: auto;">
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_nr" disabled>
                                <label class="custom-control-label" for="chk_method_nr" style="color: #dc2626 !important; cursor: default; white-space: nowrap;">Not Required</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_prac" disabled>
                                <label class="custom-control-label" for="chk_method_prac" style="color: #0369a1 !important; cursor: default; white-space: nowrap;">Practical Test</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_paper" disabled>
                                <label class="custom-control-label" for="chk_method_paper" style="color: #004085 !important; cursor: default; white-space: nowrap;">Paper Test</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_tee" disabled>
                                <label class="custom-control-label" for="chk_method_tee" style="color: #0284c7 !important; cursor: default; white-space: nowrap;" title="6 Month Training Effectiveness Evaluation (F-Y-020)">6M TEE</label>
                            </div>
                            <div class="custom-control custom-checkbox custom-control-inline m-0">
                                <input type="checkbox" class="custom-control-input" id="chk_method_ojt" disabled>
                                <label class="custom-control-label" for="chk_method_ojt" style="color: #0d9488 !important; cursor: default; white-space: nowrap;">On Job Observation</label>
                            </div>
                            <input type="hidden" id="detailEvaluationType" value="">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
