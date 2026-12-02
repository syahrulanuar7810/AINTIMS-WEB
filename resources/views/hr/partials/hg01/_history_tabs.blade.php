                <!-- Card 2.3: Multi-View Tabbed Grid (Updated Training by Topic / by Emp No) -->
                <div class="hg01-card" style="flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; overflow: hidden; position: relative; z-index: 5;">
                    <!-- Master Hub Tab Bar -->
                    <div style="background: #f8fafc; border-bottom: 2px solid #004085; padding: 4px 8px; flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                        <div class="d-flex align-items-center" style="gap: 8px; min-width: 0; flex: 1 1 auto;">
                            <ul class="nav nav-tabs nav-tabs-master" id="recordViewTabs" role="tablist" style="flex-shrink: 0;">
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link active d-flex align-items-center justify-content-between" id="tab-btn-topic" href="javascript:void(0)" onclick="switchRecordTab('topic')">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <i class="bi bi-clock-history" style="font-size: 17px; line-height: 1;"></i>
                                            <div class="tab-text-container" style="line-height: 1.15; text-align: left;">
                                                <span class="font-weight-extrabold">UPDATED TRAINING</span>
                                                <span class="subtext-tab">BY TOPIC</span>
                                            </div>
                                        </div>
                                        <div class="tab-scope-badge d-flex align-items-center">
                                            <span class="scope-tag">TOPIC</span>
                                            <span id="badge-topic-number" class="scope-val font-monospace">-</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link d-flex align-items-center justify-content-between" id="tab-btn-emp" href="javascript:void(0)" onclick="switchRecordTab('emp')">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <i class="bi bi-person-lines-fill" style="font-size: 17px; line-height: 1;"></i>
                                            <div class="tab-text-container" style="line-height: 1.15; text-align: left;">
                                                <span class="font-weight-extrabold">UPDATED TRAINING</span>
                                                <span class="subtext-tab">BY EMP NO</span>
                                            </div>
                                        </div>
                                        <div class="tab-scope-badge d-flex align-items-center">
                                            <span class="scope-tag">STAFF</span>
                                            <span id="badge-staff-number" class="scope-val font-monospace">-</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>

                            <!-- Repositioned Workflow Tips (Beside 'Updated Training by empno') with HG05 See-Through Jade Styling -->
                            <div id="hg01-flow-hint-container" class="d-flex align-items-center ml-2" style="gap: 8px; min-width: 0;">
                                <div id="hg01-flow-hint-wrap" class="d-inline-flex align-items-center" style="min-width: 0;">
                                    <div id="hg01-flow-hint" class="see-through-jade-tip" title="Interactive Workflow Guidance — Slides every 3 seconds">
                                        <i id="hg01-flow-hint-icon" class="bi bi-lightbulb-fill flex-shrink-0" style="font-size: 12px; color: #34d399 !important;"></i>
                                        <div id="hg01-flow-hint-slider" style="display: inline-block; position: relative; overflow: hidden; vertical-align: middle;">
                                            <span id="hg01-flow-hint-text" style="display: inline-block; transition: opacity 0.25s ease, transform 0.25s ease; color: #ffffff;">
                                                <strong style="color: #6ee7b7; text-transform: uppercase;">WORKFLOW STEP:</strong> Click <button type="button" class="hg01-hint-btn-new" onclick="triggerNewMode()"><i class="bi bi-file-earmark-plus mr-1"></i>NEW</button> to register training records for TND Verification
                                            </span>
                                        </div>
                                        <span id="hg01-hint-slide-dot" class="badge ml-1" style="background: rgba(255,255,255,0.2); color: #ffffff; border: 1px solid rgba(255,255,255,0.35); font-size: 8.5px; padding: 1px 4px; border-radius: 4px; font-family: monospace;" title="Guidance Step 1 of 2">1/2</span>
                                    </div>
                                </div>

                                <!-- Option to Show/Hide Workflow Tips -->
                                <label class="d-flex align-items-center mb-0 text-nowrap" style="font-size: 9.5px; cursor: pointer; font-weight: 800; color: #0f172a; user-select: none;" title="Show or Hide Workflow Tips">
                                    <input type="checkbox" id="chkToggleWorkflowTips" onchange="toggleWorkflowTips(this.checked)" checked style="cursor: pointer; margin-right: 4px; accent-color: #059669;">
                                    <span>Tips</span>
                                </label>
                            </div>
                        </div>
                        <span id="active-tab-count-badge" class="badge font-monospace mr-1" style="font-size: 11px; font-weight: 800; padding: 5px 12px; background: #0f172a; color: #38bdf8; border: 1.5px solid #0284c7; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.15); letter-spacing: 0.5px; flex-shrink: 0;">0 RECORDS</span>
                    </div>

                    <!-- Pane 1: Updated Training by Topic -->
                    <div id="pane-topic-history" style="flex: 1 1 auto; min-height: 0; height: 100%; display: flex; flex-direction: column; overflow: hidden;">
                        <!-- Executive Empty Guidance Banner (Topic History) -->
                        <div id="banner-topic-empty-hint" class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: #f0f9ff; border-bottom: 1.5px solid #b9e6fe; color: #004085; font-size: 11.5px; font-weight: 700; flex: 0 0 auto;">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <i class="bi bi-info-circle-fill text-primary" style="font-size: 15px;"></i>
                                <span id="banner-topic-empty-text">Please Select Training Topic For History</span>
                            </div>
                            <span class="badge" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 10px; font-weight: 700; padding: 3px 8px; letter-spacing: 0.5px;">CATALOG SELECTION REQUIRED</span>
                        </div>

                        <div class="scroll-table-container" style="flex: 1 1 auto; min-height: 0; height: 100%; overflow-x: auto !important; overflow-y: auto !important;">
                            <table class="table table-bordered table-hover mb-0 theme-table" id="tbl-topic-history" style="width: 100%; min-width: 100%;">
                                <thead class="theme-thead">
                                    <tr>
                                        <th style="width: 30px; min-width: 28px; text-align: center; padding: 4px 2px;">NO</th>
                                        <th style="width: 76px; min-width: 72px; text-align: center; white-space: nowrap;">DATE</th>
                                        <th style="width: 65px; min-width: 60px; text-align: center; white-space: nowrap;">EMP NO</th>
                                        <th style="min-width: 120px; max-width: 180px; text-align: left;">EMP NAME</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">TOPIC NO</th>
                                        <th style="min-width: 160px; max-width: 260px; text-align: left;">TRAINING TITLE</th>
                                        <th style="width: 82px; min-width: 72px; text-align: center; white-space: nowrap;">SOP NO</th>
                                        <th style="min-width: 125px; max-width: 210px; text-align: left;">TRAINER NAME</th>
                                        <th style="min-width: 85px; max-width: 130px; text-align: left;">VENUE</th>
                                        <th style="width: 76px; min-width: 70px; text-align: center; white-space: nowrap;">STATUS</th>
                                        <th style="width: 65px; min-width: 58px; text-align: center; white-space: nowrap;">CATEGORY</th>
                                        <th style="width: 40px; min-width: 34px; text-align: center; white-space: nowrap;">NOD</th>
                                        <th style="width: 70px; min-width: 62px; text-align: right; white-space: nowrap;">COST (MYR)</th>
                                        <th style="width: 55px; min-width: 48px; text-align: center; white-space: nowrap;">PERIOD (M)</th>
                                        <th style="width: 75px; min-width: 68px; text-align: center; white-space: nowrap;">TEE STATUS</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">CREATED BY</th>
                                        <th style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap;">CREATED DATE</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">UPDATED BY</th>
                                        <th style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap;">UPDATED DATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="19" class="text-center py-5 font-weight-bold" style="background: #ffffff; color: #004085;">
                                            <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                                <div style="width: 48px; height: 48px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                                    <i class="bi bi-card-checklist" style="font-size: 24px; color: #0284c7;"></i>
                                                </div>
                                                <span style="font-size: 13.5px; font-weight: 800; color: #004085; letter-spacing: 0.3px;">
                                                    Please Select Training Topic For History
                                                </span>
                                                <span class="text-secondary mt-1 font-weight-bold" style="font-size: 11px;">
                                                    Select an OJT Topic or Skill Training Session from the left catalog to view attendance logs.
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pane 2: Updated Training by Emp No -->
                    <div id="pane-emp-history" style="flex: 1 1 auto; min-height: 0; height: 100%; display: none; flex-direction: column; overflow: hidden;">
                        <!-- Executive Empty Guidance Banner (Employee History) -->
                        <div id="banner-emp-empty-hint" class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: #f0f9ff; border-bottom: 1.5px solid #b9e6fe; color: #004085; font-size: 11.5px; font-weight: 700; flex: 0 0 auto;">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <i class="bi bi-person-exclamation text-primary" style="font-size: 15px;"></i>
                                <span id="banner-emp-empty-text">Please Select or Enter Employee Number Training For History</span>
                            </div>
                            <span class="badge" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 10px; font-weight: 700; padding: 3px 8px; letter-spacing: 0.5px;">EMPLOYEE SELECTION REQUIRED</span>
                        </div>

                        <div class="scroll-table-container" style="flex: 1 1 auto; min-height: 0; height: 100%; overflow-x: auto !important; overflow-y: auto !important;">
                            <table class="table table-bordered table-hover mb-0 theme-table" id="tbl-employee-history" style="width: 100%; min-width: 100%;">
                                <thead class="theme-thead">
                                    <tr>
                                        <th style="width: 30px; min-width: 28px; text-align: center; padding: 4px 2px;">NO</th>
                                        <th style="width: 76px; min-width: 72px; text-align: center; white-space: nowrap;">DATE</th>
                                        <th style="width: 65px; min-width: 60px; text-align: center; white-space: nowrap;">EMP NO</th>
                                        <th style="min-width: 120px; max-width: 180px; text-align: left;">EMP NAME</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">TOPIC NO</th>
                                        <th style="min-width: 160px; max-width: 260px; text-align: left;">TRAINING TITLE</th>
                                        <th style="width: 82px; min-width: 72px; text-align: center; white-space: nowrap;">SOP NO</th>
                                        <th style="min-width: 125px; max-width: 210px; text-align: left;">TRAINER NAME</th>
                                        <th style="min-width: 85px; max-width: 130px; text-align: left;">VENUE</th>
                                        <th style="width: 76px; min-width: 70px; text-align: center; white-space: nowrap;">STATUS</th>
                                        <th style="width: 65px; min-width: 58px; text-align: center; white-space: nowrap;">CATEGORY</th>
                                        <th style="width: 40px; min-width: 34px; text-align: center; white-space: nowrap;">NOD</th>
                                        <th style="width: 70px; min-width: 62px; text-align: right; white-space: nowrap;">COST (MYR)</th>
                                        <th style="width: 55px; min-width: 48px; text-align: center; white-space: nowrap;">PERIOD (M)</th>
                                        <th style="width: 75px; min-width: 68px; text-align: center; white-space: nowrap;">TEE STATUS</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">CREATED BY</th>
                                        <th style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap;">CREATED DATE</th>
                                        <th style="width: 68px; min-width: 62px; text-align: center; white-space: nowrap;">UPDATED BY</th>
                                        <th style="width: 85px; min-width: 76px; text-align: center; white-space: nowrap;">UPDATED DATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="19" class="text-center py-5 font-weight-bold" style="background: #ffffff; color: #004085;">
                                            <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                                <div style="width: 48px; height: 48px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                                    <i class="bi bi-person-bounding-box" style="font-size: 24px; color: #0284c7;"></i>
                                                </div>
                                                <span style="font-size: 13.5px; font-weight: 800; color: #004085; letter-spacing: 0.3px;">
                                                    Please Select or Enter Employee Number Training For History
                                                </span>
                                                <span class="text-secondary mt-1 font-weight-bold" style="font-size: 11px;">
                                                    Enter an Employee Number above (e.g. C2535) or select a participant to inspect their training records.
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bottom Footer Toolbar (Matches Left Column Footer Height 44px with 5px Top/Bottom Inside Padding) -->
                    <div class="hg01-card-footer" style="flex: 0 0 auto; height: 44px !important; min-height: 44px !important; background: #f8fafc; border-top: 1.5px solid #cbd5e1; padding: 5px 16px !important; display: flex; align-items: center; justify-content: space-between; font-size: 11px; box-sizing: border-box !important;">
                        <!-- Left: Info Tips -->
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <i class="bi bi-info-circle-fill text-primary" style="font-size: 16px;"></i>
                            <span class="text-secondary font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">Double-click row to load into details &amp; update</span>
                        </div>

                        <!-- Right: Historical Scope Indicator -->
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="badge" style="background-color: #f1f5f9; color: #004085; border: 1.5px solid #cbd5e1; font-weight: 800; font-size: 11px; padding: 4px 12px; border-radius: 4px;">
                                <i class="bi bi-clock-history mr-1"></i> ATTENDANCE HISTORY
                            </span>
                        </div>
                    </div>

                </div>
