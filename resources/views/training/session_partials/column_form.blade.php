<!-- COLUMN 2 (TOP LEFT): Training Session Setup -->
<div class="sap-card h-100 d-flex flex-column" id="colSessionSetup">
    <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background-color: #004085; color: #ffffff;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-file-earmark-medical mr-1" style="color: #ffffff;"></i> TRAINING SESSION SETUP
        </h5>
    </div>
    <div class="card-body p-2 d-flex flex-column justify-content-start" style="overflow: hidden; gap: 4px;">
        
        <!-- ROW 0: Training Session Target Capacity (Input Field) vs Live Summary (Registered & Actual Cards on the Far Right) -->
        <div class="d-flex align-items-center justify-content-between w-100 flex-nowrap" id="trainingSummaryRow" style="margin-bottom: 6px; margin-top: 2px; gap: 8px;">
            <!-- FORM INPUT: Planned Capacity / Target (Pax) (Left Side - Clearly distinct input control) -->
            <div style="flex: 0 0 240px; min-width: 210px;">
                <div class="d-flex align-items-center justify-content-between rounded shadow-sm" style="background-color: #ffffff !important; border: 2.5px solid #dc2626 !important; border-radius: 6px !important; height: 50px; min-height: 50px; padding: 4px 10px; box-shadow: 0 2px 6px rgba(220, 38, 38, 0.15) !important;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.15;">
                        <div class="d-flex align-items-center" style="gap: 5px;">
                            <i class="bi bi-people-fill" style="font-size: 15px; color: #dc2626;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 10px; color: #dc2626; letter-spacing: 0.3px;">Target (Pax)</span>
                        </div>
                        <span class="badge mt-0.5 font-weight-bold" style="font-size: 7.5px; background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca; width: fit-content; padding: 1px 4px;">PLANNED CAPACITY</span>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 4px;">
                        <input type="number" name="Target" id="Target" class="form-control sap-input sap-input-readonly font-weight-bold text-center p-0" readonly required min="1" value="0" style="width: 52px; height: 32px; font-size: 16px; font-family: monospace; color: #dc2626 !important; background-color: #ffffff; border: 2px solid #dc2626; border-radius: 6px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.06);" oninput="if(document.getElementById('lblTarget')) document.getElementById('lblTarget').innerText = this.value || 0;">
                        <span id="lblTarget" class="d-none">0</span>
                    </div>
                </div>
            </div>

            <!-- LIVE SUMMARY STATISTICS (Reduced Width, Moved away to the Far Right via ml-auto) -->
            <div class="d-flex align-items-center ml-auto" style="gap: 6px; flex-shrink: 0;">
                <!-- KPI 2: Registered (Reduced Width) -->
                <div class="d-flex align-items-center justify-content-between rounded border shadow-xs" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 1.5px solid #7dd3fc !important; border-left: 4px solid #0284c7 !important; height: 50px; min-height: 50px; width: 120px; min-width: 120px; padding: 4px 8px;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.15;">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <i class="bi bi-person-check-fill" style="font-size: 13px; color: #0284c7;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 8.5px; color: #0369a1; letter-spacing: 0.2px;">Registered</span>
                        </div>
                        <span class="badge mt-0.5 font-weight-bold" style="font-size: 7px; background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; width: fit-content; padding: 1px 3px;">ENROLLED</span>
                    </div>
                    <span id="lblRegistered" class="font-weight-bold font-monospace" style="font-size: 20px; color: #0284c7; line-height: 1;">0</span>
                </div>

                <!-- KPI 3: Actual (Reduced Width) -->
                <div class="d-flex align-items-center justify-content-between rounded border shadow-xs" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1.5px solid #86efac !important; border-left: 4px solid #16a34a !important; height: 50px; min-height: 50px; width: 120px; min-width: 120px; padding: 4px 8px;">
                    <div class="d-flex flex-column justify-content-center" style="line-height: 1.15;">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <i class="bi bi-patch-check-fill" style="font-size: 13px; color: #16a34a;"></i>
                            <span class="text-uppercase font-weight-bold" style="font-size: 8.5px; color: #15803d; letter-spacing: 0.2px;">Actual</span>
                        </div>
                        <span class="badge mt-0.5 font-weight-bold" style="font-size: 7px; background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; width: fit-content; padding: 1px 3px;">ATTENDED</span>
                    </div>
                    <span id="lblActual" class="font-weight-bold font-monospace" style="font-size: 20px; color: #16a34a; line-height: 1;">0</span>
                </div>
            </div>
        </div>

        <!-- ROW 1 (2nd row): TRS Number (25%), Training Type (35%), OJT CODE NO. / Search Topic (40%) -->
        <div class="row row-tight mb-1">
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800; color: #004085;">TRS Number</label>
                <input type="text" name="TRS" id="TRS" class="form-control sap-input sap-input-readonly font-weight-bold" value="" readonly required autocomplete="off" style="height: 25px; font-size: 11px; font-family: monospace;">
            </div>
            <div class="col-4 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800;">Training Type</label>
                <select name="TrainingType" id="TrainingType" class="form-control sap-input sap-input-readonly font-weight-bold" disabled onchange="handleTrainingTypeChange()" style="height: 25px; font-size: 9.5px; padding: 2px 4px;">
                    <option value="">- SELECT TRAINING TYPE -</option>
                    <option value="OJT">OJT</option>
                    <option value="SKILL">SKILL</option>
                    <option value="INTERNAL">INTERNAL</option>
                    <option value="EXTERNAL">EXTERNAL</option>
                    <option value="INHOUSE WITH EXTERNAL TRAINER">INHOUSE WITH EXTERNAL TRAINER</option>
                </select>
            </div>
            <div class="col-5 mb-0">
                <label class="sap-label mb-0" style="font-size: 10px; font-weight: 800; color: #0f172a;"><i class="bi bi-search"></i> OJT CODE NO. / Search Topic</label>
                <div class="position-relative w-100">
                    <div class="d-flex align-items-stretch w-100 rounded" id="groupOjtSearch" style="height: 26px; min-height: 26px; max-height: 26px; border: 1.5px solid #94a3b8; background-color: #f8fafc; overflow: hidden; box-sizing: border-box; transition: all 0.2s ease-in-out;">
                        <input type="text" name="OJTNo" id="OJTNo" class="form-control sap-input sap-input-readonly dynamic-search-input font-weight-bold p-0 px-2" readonly placeholder="Search OJT Code / Topic..." autocomplete="off" oninput="handleOjtNoInput()" onfocus="handleOjtNoFocus()" onchange="lookupOjtTopic()" onkeydown="if(event.key==='Enter'){event.preventDefault(); lookupOjtTopic();}" style="height: 100% !important; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; font-size: 11px; font-weight: 700; color: #0f172a; flex: 1 1 auto; min-width: 0; border-radius: 0 !important; line-height: 24px;">
                        <button class="btn d-flex align-items-center justify-content-center p-0" type="button" id="btnSearchOJT" disabled onclick="lookupOjtTopic()" title="Search OJT Topics" style="height: 100% !important; width: 30px; min-width: 30px; flex: 0 0 30px; border: none !important; border-left: 1.5px solid #94a3b8 !important; border-radius: 0 !important; background-color: #004085 !important; color: #ffffff !important; margin: 0 !important; cursor: pointer; transition: all 0.15s ease-in-out;">
                            <i class="bi bi-search" style="font-size: 12px; line-height: 1;"></i>
                        </button>
                    </div>
                    <div id="ojtDropdownMenu" class="dropdown-menu shadow w-100" style="display: none; position: absolute; top: 100%; left: 0; max-height: 240px; overflow-y: auto; z-index: 1055; padding: 0;"></div>
                </div>
            </div>
        </div>

        <div id="hg05CatalogControls" class="d-none mb-1">
            <div class="row row-tight align-items-end">
                <div class="col-3">
                    <label for="hg05CatalogSelection" class="sap-label mb-0">Selection</label>
                    <select id="hg05CatalogSelection" class="form-control sap-input" onchange="searchHg05Catalog()">
                        <option value="TOPIC">TOPIC</option>
                        <option value="SOPNO">SOP NO.</option>
                    </select>
                </div>
                <div class="col-4">
                    <label for="hg05CatalogSop" class="sap-label mb-0">Option</label>
                    <input id="hg05CatalogSop" class="form-control sap-input" placeholder="SOP number" disabled oninput="queueHg05CatalogSearch()">
                </div>
                <div class="col-5">
                    <label for="hg05CatalogSearch" class="sap-label mb-0">Search By</label>
                    <input id="hg05CatalogSearch" class="form-control sap-input" placeholder="Topic title or code" oninput="queueHg05CatalogSearch()">
                </div>
            </div>
            <div id="hg05CatalogResults" class="list-group" aria-live="polite" style="max-height: 165px; overflow-y: auto;"></div>
        </div>

        <!-- ROW 2 (3rd row): Topic Number (25%) followed by Training Title (75%) -->
        <div class="row row-tight mb-1">
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px; font-weight: 800; color: #004085;">Topic Number</label>
                <input type="text" name="TopicNo" id="TopicNo" class="form-control sap-input sap-input-readonly font-weight-bold" readonly placeholder="Auto-filled..." style="height: 25px; font-size: 11px; font-family: monospace;">
            </div>
            <div class="col-9 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">Training Title</label>
                <div class="position-relative w-100">
                    <input type="text" name="TName" id="TName" class="form-control sap-input sap-input-readonly dynamic-search-input font-weight-bold" readonly required placeholder="Enter Training Title..." autocomplete="off" oninput="handleTitleInput()" onfocus="handleTitleFocus()" style="height: 25px; font-size: 11px; padding: 2px 6px;">
                    <div id="titleDropdownMenu" class="dropdown-menu shadow w-100" style="display: none; position: absolute; top: 100%; left: 0; max-height: 200px; overflow-y: auto; z-index: 1050; padding: 0;"></div>
                </div>
            </div>
        </div>

        <!-- ROW 3: Dates & Times (Compact Single Row) -->
        <div class="row row-tight mb-1">
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">Start Date</label>
                <input type="date" name="TSDate" id="TSDate" class="form-control sap-input sap-input-readonly" readonly required style="height: 25px; font-size: 10px; padding: 2px 3px;">
            </div>
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">End Date</label>
                <input type="date" name="TEDate" id="TEDate" class="form-control sap-input sap-input-readonly" readonly required style="height: 25px; font-size: 10px; padding: 2px 3px;">
            </div>
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">Start Time</label>
                <input type="time" name="TSTime" id="TSTime" class="form-control sap-input sap-input-readonly" readonly style="height: 25px; font-size: 10px; padding: 2px 3px;">
            </div>
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">End Time</label>
                <input type="time" name="TETime" id="TETime" class="form-control sap-input sap-input-readonly" readonly style="height: 25px; font-size: 10px; padding: 2px 3px;">
            </div>
        </div>

        <!-- ROW 4: Venue (42%), Budget Category (33%), TEE Required (25%) -->
        <div class="row row-tight mb-1">
            <div class="col-5 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">Venue</label>
                <div class="position-relative w-100">
                    <input type="text" name="Venue" id="Venue" class="form-control sap-input sap-input-readonly dynamic-search-input" readonly placeholder="Training Venue..." autocomplete="off" oninput="handleVenueInput()" onfocus="handleVenueFocus()" style="height: 25px; font-size: 10.5px;">
                    <div id="venueDropdownMenu" class="dropdown-menu shadow w-100" style="display: none; position: absolute; top: 100%; left: 0; max-height: 200px; overflow-y: auto; z-index: 1050; padding: 0;"></div>
                </div>
            </div>
            <div class="col-4 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">Budget Category</label>
                <select name="BudgetCategory" id="BudgetCategory" class="form-control sap-input sap-input-readonly" disabled style="height: 25px; font-size: 10px; padding: 2px 4px;">
                    <option value="">- BUDGET -</option>
                    <option value="HRD_CLAIMABLE">HRD Claimable</option>
                    <option value="NON_CLAIMABLE">Non-Claimable</option>
                    <option value="OJT_SUBSIDIZED">OJT Subsidized</option>
                </select>
            </div>
            <div class="col-3 mb-0">
                <label class="sap-label mb-0" style="font-size: 9px;">TEE Required</label>
                <select name="TEERequired" id="TEERequired" class="form-control sap-input sap-input-readonly" disabled style="height: 25px; font-size: 10px; padding: 2px 4px;">
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
        </div>

        <!-- ROW 5: Trainer Information -> Shortened Type & Emp No, Extended Name near border + Dynamic Search -->
        <div id="trainerDetailsContainer" class="mb-1">
            <div class="row row-tight">
                <div class="col-2 mb-0">
                    <label class="sap-label mb-0" style="font-size: 9px;">Trainer Type</label>
                    <select name="TrainerType" id="TrainerType" class="form-control sap-input sap-input-readonly font-weight-bold" disabled onchange="handleTrainerTypeChange(true)" style="height: 25px; font-size: 10px; padding: 2px 4px;">
                        <option value="INTERNAL">INTERNAL</option>
                        <option value="EXTERNAL">EXTERNAL</option>
                        <option value="EXI">IN-HOUSE (EXT)</option>
                    </select>
                </div>
                <div class="col-2 mb-0" id="wrapTrainerEmpNo">
                    <label id="lblTrainerEmpNo" class="sap-label mb-0" style="font-size: 9px; color: #004085; font-weight: 700;">Trainer Emp No</label>
                    <div class="d-flex align-items-center position-relative" style="gap: 3px;">
                        <input type="text" name="TrainerEmpNo" id="TrainerEmpNo" class="form-control sap-input sap-input-readonly font-weight-bold" readonly placeholder="Lookup Emp No..." autocomplete="off" style="height: 25px; font-size: 10.5px; font-family: monospace;">
                        <button type="button" id="btnLookupTrainer" class="btn btn-sm btn-outline-dark px-1.5 py-0 d-flex align-items-center justify-content-center" onclick="openTrainerLookupModal()" title="Browse Active Staff" style="height: 25px; width: 26px; flex: 0 0 26px; font-size: 11px; font-weight: 700; border-color: #94a3b8; background-color: #f1f5f9;"><i class="bi bi-three-dots"></i></button>
                    </div>
                </div>
                <div class="col-8 mb-0 position-relative" id="wrapTrainerName">
                    <label id="lblTrainerName" class="sap-label mb-0" style="font-size: 9px; color: #004085; font-weight: 700;">Trainer Employee Name</label>
                    <div class="position-relative w-100">
                        <input type="text" name="TrainerNameInt" id="TrainerNameInt" class="form-control sap-input sap-input-readonly font-weight-bold" readonly placeholder="Trainer Employee Name..." autocomplete="off" style="height: 25px; font-size: 10.5px;">
                        <input type="hidden" name="TrainerNameExt" id="TrainerNameExt" value="">
                        <input type="hidden" name="TrainerSalutation" id="TrainerSalutation" value="">
                        <input type="hidden" name="TrainerField" id="TrainerField" value="">

                        <!-- Live Search Typeahead Dropdown for Trainer (matches Participant Details) -->
                        <div id="trainer-live-search-dropdown" class="emp-autocomplete-dropdown shadow-lg d-none" style="position: absolute; top: calc(100% + 2px); left: 0; min-width: 340px; z-index: 1055;">
                            <div id="trainer-live-search-list"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ROW 6: Fee (Under Trainer Type), Evaluation Type (Center), Setup Button (Right - Shortened) -->
        <div class="row row-tight align-items-stretch mb-0">
            <!-- Fee (RM) placed under Trainer Type (Col-2) -->
            <div class="col-2 mb-0 d-flex flex-column">
                <label class="sap-label mb-0" style="font-size: 9px;">Fee (RM)</label>
                <input type="number" name="TrainerFee" id="TrainerFee" class="form-control sap-input sap-input-readonly" readonly placeholder="0.00" step="0.01" min="0" style="height: 25px; font-size: 10px; width: 100%; padding: 2px 4px;">
            </div>

            <!-- Evaluation Type (Assessment) (Col-6) -->
            <div class="col-6 mb-0 d-flex flex-column">
                <div class="bg-light border rounded h-100 d-flex flex-column justify-content-center" style="border-color: #cbd5e1 !important; padding: 4px 8px !important; min-height: 48px;">
                    <label class="sap-label mb-1" style="font-size: 9px; color: #004085; font-weight: 700; display: block; line-height: 1;">Evaluation Type (Assessment)</label>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 3px 8px; font-size: 9px; font-weight: 700;">
                        <div class="custom-control custom-checkbox custom-control-inline m-0">
                            <input type="checkbox" class="custom-control-input" id="chk_method_nr" disabled onchange="handleCheckboxChange('nr')">
                            <label class="custom-control-label" for="chk_method_nr" style="color: #dc2626 !important; cursor: pointer;">Not Required</label>
                        </div>
                        <div class="custom-control custom-checkbox custom-control-inline m-0">
                            <input type="checkbox" class="custom-control-input" id="chk_method_prac" disabled onchange="handleCheckboxChange('prac')">
                            <label class="custom-control-label" for="chk_method_prac" style="color: #0369a1 !important; cursor: pointer;">Practical Test</label>
                        </div>
                        <div class="custom-control custom-checkbox custom-control-inline m-0">
                            <input type="checkbox" class="custom-control-input" id="chk_method_paper" disabled onchange="handleCheckboxChange('paper')">
                            <label class="custom-control-label" for="chk_method_paper" style="color: #004085 !important; cursor: pointer;">Paper Test</label>
                        </div>
                        <div class="custom-control custom-checkbox custom-control-inline m-0">
                            <input type="checkbox" class="custom-control-input" id="chk_method_tee" disabled onchange="handleCheckboxChange('tee')">
                            <label class="custom-control-label" for="chk_method_tee" style="color: #0284c7 !important; cursor: pointer;" title="6 Month Training Effectiveness Evaluation (F-Y-020)">6M TEE</label>
                        </div>
                        <div class="custom-control custom-checkbox custom-control-inline m-0">
                            <input type="checkbox" class="custom-control-input" id="chk_method_ojt" disabled onchange="handleCheckboxChange('ojt')">
                            <label class="custom-control-label" for="chk_method_ojt" style="color: #0d9488 !important; cursor: pointer;">On Job Observation</label>
                        </div>
                        <input type="hidden" name="EvaluationType" id="EvaluationType" value="">
                    </div>
                </div>
            </div>

            <!-- Setup Handouts, Quiz & Checklist Button (Col-4, Shortened to fit) -->
            <div class="col-4 mb-0 d-flex flex-column">
                <button type="button" id="btnSetupHandoutsQuiz" class="sap-btn sap-btn-success font-weight-bold w-100 h-100 py-1 px-2" onclick="goToHandoutsQuizSetup()" style="font-size: 10px; line-height: 1.2; cursor: pointer;" title="Setup Training Handouts, Quiz Assessment & OJT Observation Checklist">
                    <i class="bi bi-folder-symlink-fill mr-1" style="font-size: 15px; flex-shrink: 0;"></i>
                    <span>Setup Handouts, Quiz & Checklist</span>
                </button>
            </div>
        </div>
    </div>
</div>
