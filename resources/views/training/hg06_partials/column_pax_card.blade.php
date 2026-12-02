<!-- COLUMN 2 (TOP LEFT): Participant Details & Staff Training Records -->
<div class="sap-card h-100 d-flex flex-column w-100" id="addParticipantSection" style="max-width: 100%; overflow: hidden;">
    <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085; color: #ffffff;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-person-lines-fill mr-1" style="color: #ffffff;"></i> PARTICIPANT DETAILS
        </h5>
        <div id="paxFeedback" role="status" class="text-white font-italic font-weight-bold" style="font-size: 9.5px;"></div>
    </div>
    
    <div class="card-body p-2 d-flex flex-column justify-content-start flex-grow-1 w-100" style="overflow: hidden; background-color: #f8fafc; min-height: 0; gap: 4px;">
        <div class="flex-shrink-0">
            <!-- Row 1: Employee No & Name -->
            <div class="row row-tight align-items-center mb-1">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;" title="Type Emp No or Staff Name to search">Employee No</label>
                </div>
                <div class="col-9 d-flex align-items-center position-relative" style="gap: 4px;">
                    <input type="text" id="staffEmpNo" class="form-control sap-input input-pure-yellow font-weight-bold" placeholder="EMP NO..." title="Type Employee No or Name to Auto-Search" autocomplete="off" style="width: 85px; flex: 0 0 85px; height: 26px; font-size: 11px; font-family: monospace;">
                    <button type="button" id="btnLookupStaff" class="btn btn-sm btn-outline-dark px-1.5 py-0 d-flex align-items-center justify-content-center" onclick="openStaffLookupModal()" title="Browse Active Staff Directory" style="height: 26px; width: 28px; flex: 0 0 28px; font-size: 12px; font-weight: 700; border-color: #94a3b8; background-color: #f1f5f9;"><i class="bi bi-three-dots"></i></button>
                    <input type="text" id="staffEmpName" class="form-control sap-input font-weight-bold flex-grow-1" placeholder="NAME / AUTO-SEARCH..." title="Type Employee Name or No to Auto-Search" autocomplete="off" style="height: 26px; font-size: 11px; background-color: #ffffff; color: #0f172a;">
                    
                    <!-- Live Search Typeahead Dropdown -->
                    <div id="staff-live-search-dropdown" class="emp-autocomplete-dropdown shadow-lg d-none" style="position: absolute; top: calc(100% + 2px); left: 0; min-width: 340px; z-index: 1055;">
                        <div id="staff-live-search-list"></div>
                    </div>
                </div>
            </div>

            <!-- Auto-Filter Hint: Compact inline helper -->
            <div class="row row-tight align-items-center mb-1">
                <div class="col-3"></div>
                <div class="col-9">
                    <div class="d-flex align-items-center px-1.5 py-0.5 rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe; font-size: 8.5px; color: #1e40af; line-height: 1.2;">
                        <i class="bi bi-info-circle-fill text-primary mr-1" style="font-size: 10px; flex-shrink: 0;"></i>
                        <span>Type <strong>Emp No</strong> or <strong>Name</strong> to auto-search, or click <strong>[...]</strong> to browse.</span>
                    </div>
                </div>
            </div>

            <!-- Row 2: Grade - Position -->
            <div class="row row-tight align-items-center mb-1">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Grade - Position</label>
                </div>
                <div class="col-9 d-flex align-items-center" style="gap: 5px;">
                    <input type="text" id="staffGrade" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly placeholder="Grade" style="width: 85px; flex: 0 0 85px; height: 26px; font-size: 10px; background-color: #f1f5f9; border-color: #cbd5e1;">
                    <span style="color: #64748b; font-weight: 800; user-select: none;">-</span>
                    <input type="text" id="staffPosition" class="form-control sap-input sap-input-readonly font-weight-bold flex-grow-1" readonly placeholder="Position / Designation" style="height: 26px; font-size: 10px; min-width: 0; background-color: #f1f5f9; border-color: #cbd5e1; text-overflow: ellipsis;">
                </div>
            </div>

            <!-- Row 3: Div-Dept-Sect-Sub -->
            <div class="row row-tight align-items-center mb-1">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Div-Dept-Sect-Sub</label>
                </div>
                <div class="col-9 d-flex align-items-center" style="gap: 4px;">
                    <input type="text" id="staffDiv" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly placeholder="DIV" style="flex: 1 1 0; min-width: 0; width: 0; height: 26px; font-size: 9.5px; padding: 2px 2px; text-overflow: ellipsis; background-color: #f1f5f9; border-color: #cbd5e1;" title="Division">
                    <span style="color: #64748b; font-weight: 800; user-select: none;">-</span>
                    <input type="text" id="staffDept" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly placeholder="DEPT" style="flex: 1 1 0; min-width: 0; width: 0; height: 26px; font-size: 9.5px; padding: 2px 2px; text-overflow: ellipsis; background-color: #f1f5f9; border-color: #cbd5e1;" title="Department">
                    <span style="color: #64748b; font-weight: 800; user-select: none;">-</span>
                    <input type="text" id="staffSect" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly placeholder="SECT" style="flex: 1 1 0; min-width: 0; width: 0; height: 26px; font-size: 9.5px; padding: 2px 2px; text-overflow: ellipsis; background-color: #f1f5f9; border-color: #cbd5e1;" title="Section">
                    <span style="color: #64748b; font-weight: 800; user-select: none;">-</span>
                    <input type="text" id="staffSub" class="form-control sap-input sap-input-readonly font-weight-bold text-center" readonly placeholder="SUB" style="flex: 1 1 0; min-width: 0; width: 0; height: 26px; font-size: 9.5px; padding: 2px 2px; text-overflow: ellipsis; background-color: #f1f5f9; border-color: #cbd5e1;" title="Sub Section">
                </div>
            </div>

            <!-- Row 4: Attend Status & Notes INLINE (HG05 Exact Match) -->
            <div class="row row-tight align-items-center mb-1">
                <div class="col-3">
                    <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Attend &amp; Note</label>
                </div>
                <div class="col-9 d-flex align-items-center" style="gap: 6px;">
                    <select id="staffAttendStatus" class="form-control sap-input font-weight-bold" style="width: 75px; flex: 0 0 75px; height: 25px; font-size: 10px; padding: 2px 4px;">
                        <option value="YES">YES</option>
                        <option value="NO">NO</option>
                    </select>
                    <input type="text" id="staffNotes" class="form-control sap-input flex-grow-1" placeholder="NOTES (OPTIONAL)..." style="height: 25px; font-size: 10px; min-width: 0;">
                </div>
            </div>

            <!-- Action Buttons Row -->
            <div class="d-flex justify-content-end align-items-center mt-0.5 pt-1 border-top" style="gap: 6px; border-color: #cbd5e1 !important;">
                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold px-2.5 py-0" id="btnClearStaff" onclick="clearStaffForm()" style="font-size: 10px; height: 24px; border-color: #94a3b8;">
                    <i class="bi bi-x-circle mr-1"></i> CLEAR
                </button>
                <button type="button" class="btn btn-sm font-weight-bold px-3 py-0" id="btnRegisterPax" onclick="submitRegistration()" title="Register or update participant" style="font-size: 10px; height: 24px; background-color: #004085; border-color: #004085; color: #ffffff;">
                    <i class="bi bi-person-plus-fill mr-1"></i> REGISTER / UPDATE
                </button>
            </div>
        </div>

        <!-- LISTVIEW: Staff Training Records (below REGISTER / UPDATE button) -->
        <div class="mt-1 d-flex flex-column border rounded flex-grow-1" id="staffHistContainer" style="border-color: #cbd5e1 !important; background-color: #ffffff; min-height: 0; flex: 1 1 auto; overflow: hidden;">
            <div class="d-flex justify-content-between align-items-center py-1 px-2 flex-shrink-0" style="background-color: #f1f5f9; border-bottom: 1px solid #cbd5e1;">
                <span class="font-weight-bold" style="font-size: 9.5px; color: #004085;">
                    <i class="bi bi-clock-history mr-1"></i> STAFF TRAINING RECORDS (<span id="lblStaffHistEmpNo" class="font-monospace text-dark">-</span>)
                </span>
                <span class="badge" id="lblStaffHistCount" style="font-size: 8.5px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd;">0 Records</span>
            </div>
            <div class="table-responsive flex-grow-1 mb-0 w-100" id="staffHistTableScroll" style="flex: 1 1 auto; overflow-y: auto; overflow-x: hidden; min-height: 0; height: 100%; max-width: 100%;">
                <table class="table table-sm sap-table w-100 mb-0" id="staffHistTable" style="table-layout: fixed;">
                    <thead class="sticky-top bg-light" style="font-size: 9px; box-shadow: 0 1px 2px rgba(0,0,0,0.06);">
                        <tr>
                            <th style="width: 78px; font-size: 9px; padding: 2px 6px;">Date</th>
                            <th style="font-size: 9px; padding: 2px 6px;">Training Title</th>
                            <th style="width: 72px; font-size: 9px; padding: 2px 6px;" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody id="staffHistTableBody" style="font-size: 9.5px;">
                        <tr>
                            <td colspan="3" class="text-center py-3 text-muted font-italic" style="font-size: 9.5px;">
                                Enter employee number above to view training records.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Listview Footer for Staff Training Records -->
            <div class="d-flex align-items-center justify-content-between px-2 py-0.5 border-top flex-shrink-0" style="background-color: #f8fafc; border-color: #cbd5e1 !important; height: 26px; min-height: 26px; font-size: 9.5px; box-sizing: border-box;">
                <div class="d-flex align-items-center" style="gap: 5px; color: #475569; font-weight: 700;">
                    <i class="bi bi-clock-history text-primary" style="font-size: 10px;"></i>
                    <span>Free Scroll Records</span>
                </div>
                <span class="badge" style="font-size: 9px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; padding: 1px 6px;">
                    <span id="lblStaffHistFooterCount">0</span> RECORDS
                </span>
            </div>
        </div>
    </div>
</div>
