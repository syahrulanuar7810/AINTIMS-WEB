<div class="sap-card h-100 d-flex flex-column w-100" id="cardTrainingAttendanceRecord" style="background: #ffffff !important; border: 1px solid #cbd5e1 !important; box-shadow: 0 4px 12px rgba(0,0,0,0.06) !important; border-radius: 4px !important; overflow: hidden;">
    <div class="sap-card-header d-flex justify-content-between align-items-center" style="height: 32px !important; padding: 0 12px !important; background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-people-fill text-warning mr-1"></i> TRAINING ATTENDANCE &amp; ASSESSMENT RECORD
        </h5>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="badge badge-light text-dark font-weight-bold" style="font-size: 9.5px; letter-spacing: 0.3px;">
                <i class="bi bi-eye mr-0.5"></i> AUDITOR VIEW
            </span>
        </div>
    </div>
    <div class="card-body d-flex flex-column p-2" style="background: #ffffff !important; gap: 6px; min-height: 0; overflow: hidden; flex: 1 1 auto;">
        <div class="d-flex align-items-center flex-wrap" style="gap: 5px 12px; flex-shrink: 0;">
            <div role="tablist" aria-label="Attendance record view" class="d-flex" style="gap: 5px;">
                <button type="button" id="attendanceViewTab" role="tab" aria-selected="false" aria-controls="attendanceClockView" class="btn btn-sm btn-outline-primary" style="height: 36px !important; min-height: 36px !important;" onclick="setAttendanceView('clock')">Attendance View</button>
                <button type="button" id="assessmentViewTab" role="tab" aria-selected="true" aria-controls="attendanceAssessmentView" class="btn btn-sm btn-primary" style="height: 36px !important; min-height: 36px !important;" onclick="setAttendanceView('assessment')">Session Activities</button>
            </div>
            <div id="clockViewNotes" class="small text-muted" style="display: none; line-height: 1.3;">
                <div>Recorded QR scans. Switching views does not enable or disable clocking.</div>
                <div id="clockEventsMessage" role="status">Select a training session to view clocking history.</div>
            </div>
            <div id="attendanceSyncMessage" class="small text-danger" role="status"></div>
        </div>
        <div id="attendanceClockView" role="tabpanel" aria-labelledby="attendanceViewTab" style="display: none; flex: 1 1 auto; min-height: 0; overflow: auto;">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="font-weight-bold text-success">CLOCK-IN</h6>
                    <table class="table table-sm table-striped"><thead><tr><th>EMP NO</th><th>EMPLOYEE NAME</th><th>DATE / TIME</th></tr></thead><tbody id="clockInEvents"></tbody></table>
                </div>
                <div class="col-md-6">
                    <h6 class="font-weight-bold text-primary">CLOCK-OUT</h6>
                    <table class="table table-sm table-striped"><thead><tr><th>EMP NO</th><th>EMPLOYEE NAME</th><th>DATE / TIME</th></tr></thead><tbody id="clockOutEvents"></tbody></table>
                </div>
            </div>
        </div>
        <div id="attendanceAssessmentView" role="tabpanel" aria-labelledby="assessmentViewTab" style="display: flex; flex-direction: column; gap: 6px; flex: 1 1 auto; min-height: 0; overflow: hidden;">
        <!-- TOP BANNER & CONTROLS: Combined Filters, Search, Assessment Badges & Executive PAX Summary -->
        <div class="d-flex justify-content-between align-items-center flex-nowrap" style="gap: 8px; border-bottom: 1.5px solid #004085; padding-bottom: 4px; flex-shrink: 0;">
            <!-- Left Controls: Filter Tabs, Live Search, Sync AINEdu & Assessment Badges -->
            <div class="d-flex align-items-center flex-nowrap" style="gap: 5px; min-width: 0;">
                <button type="button" class="roster-filter-tab tab-all active" id="filterTabAll" onclick="setRosterFilter('ALL')" style="height: 26px; padding: 2px 8px; font-size: 9.5px;">
                    <i class="bi bi-people-fill"></i> All <span class="filter-count-badge" id="cnt_all">0</span>
                </button>
                <button type="button" class="roster-filter-tab tab-pending" id="filterTabPending" onclick="setRosterFilter('PENDING')" style="height: 26px; padding: 2px 8px; font-size: 9.5px;">
                    <i class="bi bi-clock-history"></i> Pending <span class="filter-count-badge" id="cnt_pending">0</span>
                </button>
                <button type="button" class="roster-filter-tab tab-verified" id="filterTabVerified" onclick="setRosterFilter('VERIFIED')" style="height: 26px; padding: 2px 8px; font-size: 9.5px;">
                    <i class="bi bi-check-circle-fill"></i> Acknowledged <span class="filter-count-badge" id="cnt_verified">0</span>
                </button>
                
                <!-- Search Input within Roster -->
                <div class="d-flex align-items-center ml-1" style="position: relative;">
                    <input type="text" id="txtRosterSearch" class="form-control form-control-sm font-weight-bold" placeholder="Filter Staff No / Name..." oninput="onRosterSearchInput(this.value)" style="height: 26px; font-size: 10px; width: 165px; padding: 2px 6px; border-color: #94a3b8; border-radius: 4px;">
                </div>

                <!-- Instant Refresh Button -->
                <button type="button" class="btn btn-xs font-weight-bold ml-1 d-inline-flex align-items-center" onclick="window.refreshCurrentRoster && window.refreshCurrentRoster()" style="height: 26px; padding: 2px 8px; font-size: 9.5px; background-color: #ffffff; color: #004085; border: 1.5px solid #004085; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" title="Refresh attendance roster now">
                    <i class="bi bi-arrow-clockwise mr-1" style="font-size: 12px;"></i> Refresh
                </button>

                <!-- Dynamic Assessment Method Badges -->
                <div class="d-inline-flex align-items-center ml-2" id="assessmentMethodIndicator" style="gap: 3px;">
                    <span class="badge" style="background-color: #004085; color: #ffffff; font-size: 8.5px; font-weight: 800; padding: 4px 6px; border-radius: 3px;">
                        <i class="bi bi-check2-circle mr-0.5"></i> ATTENDANCE
                    </span>
                    <span id="pillAssessmentQuiz" class="badge" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #0284c7; font-size: 8.5px; font-weight: 800; padding: 4px 6px; border-radius: 3px; display: none;">
                        <i class="bi bi-patch-question-fill mr-0.5"></i> QUIZ
                    </span>
                    <span id="pillAssessmentOjt" class="badge" style="background-color: #ccfbf1; color: #0f766e; border: 1px solid #0d9488; font-size: 8.5px; font-weight: 800; padding: 4px 6px; border-radius: 3px; display: none;">
                        <i class="bi bi-tools mr-0.5"></i> OJT (7D)
                    </span>
                    <span id="pillAssessmentTee" class="badge" style="background-color: #f3e8ff; color: #6b21a8; border: 1px solid #7c3aed; font-size: 8.5px; font-weight: 800; padding: 4px 6px; border-radius: 3px; display: none;">
                        <i class="bi bi-award-fill mr-0.5"></i> 6M TEE
                    </span>
                    <span id="pillAssessmentNone" class="badge badge-light text-muted border" style="font-size: 8.5px; font-weight: 700; padding: 4px 6px; border-radius: 3px;">
                        <i class="bi bi-info-circle mr-0.5"></i> RECORD ONLY
                    </span>
                </div>
            </div>

            <!-- Single Executive PAX Summary Card (Target, Registered, Attendee) -->
            <div class="pax-combined-card d-flex align-items-center ml-auto flex-shrink-0" style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 4px; padding: 2px 8px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06); height: 28px; gap: 0;">
                <!-- Target Metric -->
                <div class="d-flex align-items-center pr-2" style="border-right: 1px solid #e2e8f0; gap: 4px;">
                    <i class="bi bi-bullseye text-primary" style="font-size: 11px;"></i>
                    <div class="d-flex align-items-baseline" style="gap: 3px; line-height: 1;">
                        <span class="text-muted font-weight-bold" style="font-size: 8px; text-transform: uppercase;">TARGET:</span>
                        <span id="lblTarget" class="font-weight-extrabold" style="font-size: 11.5px; color: #004085; font-family: monospace;">0</span>
                    </div>
                </div>

                <!-- Registered Metric -->
                <div class="d-flex align-items-center px-2" style="border-right: 1px solid #e2e8f0; gap: 4px;">
                    <i class="bi bi-person-check-fill text-warning" style="font-size: 11px;"></i>
                    <div class="d-flex align-items-baseline" style="gap: 3px; line-height: 1;">
                        <span class="text-muted font-weight-bold" style="font-size: 8px; text-transform: uppercase;">REGISTERED:</span>
                        <span id="lblRegistered" class="font-weight-extrabold" style="font-size: 11.5px; color: #b45309; font-family: monospace;">0</span>
                    </div>
                </div>

                <!-- Attendee Metric -->
                <div class="d-flex align-items-center pl-2" style="gap: 4px;">
                    <i class="bi bi-patch-check-fill text-success" style="font-size: 11px;"></i>
                    <div class="d-flex align-items-baseline" style="gap: 3px; line-height: 1;">
                        <span class="text-muted font-weight-bold" style="font-size: 8px; text-transform: uppercase;">ATTENDEE:</span>
                        <span id="lblActual" class="font-weight-extrabold" style="font-size: 11.5px; color: #15803d; font-family: monospace;">0</span>
                    </div>
                </div>
            </div>

            <!-- Hidden placeholders so JavaScript updates to lblAttendedCount/total_count do not fail -->
            <span id="lblAttendedCount" style="display: none;">0</span>
            <span id="total_count" style="display: none;">0</span>
        </div>

        <!-- Participant Attendance Section with FREE SCROLL (NO PAGINATION) -->
        <div class="section-container border rounded flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0 !important; background-color: #ffffff; border-color: #cbd5e1 !important; flex: 1 1 0 !important;">
            
            <!-- Free Scrollable Table Container -->
            <div class="table-responsive flex-grow-1" id="attendanceTableScrollContainer" style="overflow-y: auto; overflow-x: auto; min-height: 0; flex: 1 1 auto;">
                <table class="table table-striped table-hover border sap-table mb-0 w-100" id="attendance_table">
                    <thead class="sticky-top" style="background-color: #f1f5f9; border-bottom: 2px solid #cbd5e1; z-index: 10;">
                        <tr id="attendanceTableHeaderRow">
                            <th style="padding: 6px; width: 65px; color: #0f172a; font-weight: 800; font-size: 10px; white-space: nowrap;">EMP NO</th>
                            <th style="padding: 6px; min-width: 220px; color: #0f172a; font-weight: 800; font-size: 10px; white-space: nowrap;">EMPLOYEE NAME</th>
                            <th style="padding: 6px; width: 50px; color: #0f172a; font-weight: 800; font-size: 10px; white-space: nowrap;">DEPT</th>
                            <th class="text-center" style="padding: 6px; width: 110px; color: #0f172a; font-weight: 800; font-size: 10px; white-space: nowrap;">ATTENDANCE</th>
                            <th class="text-center" style="padding: 6px; width: 75px; color: #0f172a; font-weight: 800; font-size: 10px; white-space: nowrap;">CLOCK-IN</th>
                            <th class="text-center col-dynamic-quiz" id="th_quiz_col" style="padding: 5px; width: 135px; color: #0f172a; font-weight: 800; font-size: 10px; line-height: 1.2; white-space: nowrap; display: none;">QUIZ RESULT<br><span style="color:#004085;font-size:8px;">(PASS/FAIL &amp; MARKS)</span></th>
                            <th class="text-center col-dynamic-ojt" id="th_ojt_col" style="padding: 5px; width: 165px; color: #0f172a; font-weight: 800; font-size: 10px; line-height: 1.2; white-space: nowrap; display: none;">OJT OBSERVATION<br><span style="color:#0d9488;font-size:8px;">(7-DAY SUPERVISOR)</span></th>
                            <th class="text-center col-dynamic-tee" id="th_tee_col" style="padding: 5px; width: 165px; color: #0f172a; font-weight: 800; font-size: 10px; line-height: 1.2; white-space: nowrap; display: none;">6-MONTH TEE<br><span style="color:#6d28d9;font-size:8px;">(EFFECTIVENESS)</span></th>
                            <th class="text-center" id="th_verification_col" style="padding: 6px; width: 135px; color: #0f172a; font-weight: 800; font-size: 10px; line-height: 1.2; white-space: nowrap;">VERIFICATION &amp; ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="attendanceTableBody">
                        <tr><td colspan="9" class="text-center py-4 text-muted font-italic" style="font-size: 11px;">Select a training session on the left to view attendance list.</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Free Scroll Summary Footer (NO PAGINATION) -->
            <div class="border-top bg-light d-flex justify-content-between align-items-center flex-shrink-0" style="min-height: 52px; padding: 10px 16px !important; border-color: #cbd5e1 !important; background-color: #f8fafc !important;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <i class="bi bi-list-check text-primary" style="font-size: 16px;"></i>
                    <span id="lblRosterCountInfo" class="font-weight-bold" style="font-size: 11px; color: #334155;">Showing all participants (Free Scroll)</span>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" id="btn_verify_all_hg08" onclick="verifyAllParticipantsHG08()" class="btn font-weight-bold sap-btn-blue" style="font-size: 11.5px !important; height: 36px !important; min-height: 36px !important; padding: 0 20px !important; border-radius: 5px; display: none; text-transform: uppercase !important; letter-spacing: 0.5px; box-shadow: 0 2px 6px rgba(0, 64, 133, 0.2) !important;">
                        <i class="bi bi-patch-check-fill mr-1.5" style="font-size: 14px;"></i> ACKNOWLEDGE ALL
                    </button>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
