        <div class="col-md-9 d-flex flex-column hg03-col-right" data-listing-content style="height: 100%; overflow: hidden;">
            <div class="sap-card d-flex flex-column" style="flex: 1 1 100%; height: 100%; min-height: 0; overflow: hidden;">
                <!-- Navigation Tabs (Exact HG15 Titanium Aero Glass Marble Style) -->
                <ul class="nav nav-tabs nav-tabs-master px-3 pt-2" id="topicTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active d-flex align-items-center" id="details-tab" data-toggle="tab" href="#detailsPanel" role="tab" aria-controls="detailsPanel" aria-selected="true">
                            <i class="bi bi-card-text mr-1" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.2; text-align: left;">
                                <span class="font-weight-extrabold">TRAINING DETAILS</span>
                                <span class="subtext-tab">TOPIC CONFIGURATION</span>
                            </div>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link d-flex align-items-center" id="records-history-tab" data-toggle="tab" href="#recordsHistoryPanel" role="tab" aria-controls="recordsHistoryPanel" aria-selected="false">
                            <i class="bi bi-clock-history mr-1" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.2; text-align: left;">
                                <span class="font-weight-extrabold">TRAINING RECORDS HISTORY</span>
                                <span class="subtext-tab">SESSIONS &amp; COMPLETIONS</span>
                            </div>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link d-flex align-items-center" id="title-change-tab" data-toggle="tab" href="#titleChangePanel" role="tab" aria-controls="titleChangePanel" aria-selected="false">
                            <i class="bi bi-pencil-square mr-1" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.2; text-align: left;">
                                <span class="font-weight-extrabold">CHANGE TRAINING TITLE</span>
                                <span class="subtext-tab">METADATA REVISIONS</span>
                            </div>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link d-flex align-items-center" id="migrate-tab" data-toggle="tab" href="#migratePanel" role="tab" aria-controls="migratePanel" aria-selected="false">
                            <i class="bi bi-arrow-left-right mr-1" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.2; text-align: left;">
                                <span class="font-weight-extrabold">MIGRATE TOPIC NO</span>
                                <span class="subtext-tab">TRANSFER HISTORY</span>
                            </div>
                        </a>
                    </li>
                </ul>

                <div class="tab-content card-body hg03-list-wrapper" id="topicTabsContent" style="flex: 1 1 0; min-height: 0; overflow-y: auto;">
                    
                    <!-- TAB 1: Training Details -->
                    <div class="tab-pane fade show active is-view-mode" id="detailsPanel" role="tabpanel" style="overflow-y: auto;">
                        <form id="mainTopicForm" action="{{ route('training.topics.store') }}" method="POST" autocomplete="off">
                            @csrf
                            <input type="hidden" id="formMethod" name="_method" value="POST">
                            
                            <!-- Compact Streamlined Header Bar (Inline Label and Field to maximize vertical space for Grade Mapping) -->
                            <div class="d-flex align-items-center mb-1" style="gap: 8px; background: #f8fafc; padding: 4px 8px; border-radius: 4px; border: 1px solid #e2e8f0; position: relative;">
                                <!-- Inline Topic No -->
                                <div class="d-flex align-items-center" style="flex: 0 0 260px; position: relative; gap: 6px;">
                                    <label class="mb-0 font-weight-bold" style="font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Topic No. :</label>
                                    <div class="input-group input-group-sm" style="flex: 1;">
                                        <input type="text" name="TopicNo" id="TopicNo" class="form-control form-control-sm sap-input sap-input-readonly font-weight-bold text-danger" readonly required placeholder="Topic No..." autocomplete="off" style="font-size: 11px; height: 24px; padding: 1px 6px;">
                                        <div class="input-group-append">
                                            <button type="button" id="btnTopicLookup" class="btn btn-sm btn-outline-primary py-0 px-2" title="Search Topic by No or Title" onclick="openTopicLookupModal()" style="height: 24px; font-size: 10px; line-height: 22px;"><i class="bi bi-search"></i></button>
                                        </div>
                                    </div>
                                    <!-- Auto-Suggest Dropdown for Topic Search -->
                                    <div id="topicSuggestBox" class="shadow-lg border rounded" style="display: none; position: absolute; top: calc(100% + 2px); left: 75px; width: 350px; max-height: 250px; overflow-y: auto; background: #ffffff; z-index: 1060; font-size: 11px;"></div>
                                </div>

                                <!-- Inline Topic / Description -->
                                <div class="d-flex align-items-center flex-grow-1" style="min-width: 220px; gap: 6px;">
                                    <label class="mb-0 font-weight-bold" style="font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Topic / Description :</label>
                                    <input type="text" name="Topic" id="Topic" class="form-control form-control-sm sap-input sap-input-readonly font-weight-bold" readonly required autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" data-lpignore="true" aria-autocomplete="none" style="flex: 1; font-size: 11px; height: 24px; padding: 1px 6px;">
                                </div>
                            </div>

                            <!-- Hidden inputs for backward compatibility -->
                            <input type="hidden" name="OJTCodeNo" id="OJTCodeNo" value="">
                            <input type="hidden" name="Provider" id="Provider" value="INTERNAL">
                            <input type="hidden" name="Trainer" id="Trainer" value="SUPERVISOR">

                            <!-- Hidden Assessment Method Checkboxes to maintain legacy form fields compatibility -->
                            <div style="display: none !important;">
                                <input type="checkbox" id="Eva_Paper" name="Eva_Paper">
                            </div>

                            <!-- Integrated Child Data Panels (Row 1: DIV-DEPT-SEC-SUBSECT-GRADE inline with Linked SOPs) -->
                            <div class="row row-tight mb-1.5">
                                <!-- DIV-DEPT-SEC-SUBSECT-GRADE Panel (IN_0150H) — 8 cols -->
                                <div class="col-lg-8 col-md-8">
                                    <div class="sap-card h-100 mb-0">
                                        <div class="sap-card-header py-1">
                                            <span class="sap-card-title" style="font-size: 11px; font-weight: 800; color: #004085;"><i class="bi bi-diagram-3 mr-1"></i> DIV-DEPT-SEC-SUBSECT-GRADE : <span class="badge badge-pill badge-info ml-1" style="font-size: 9px;">IN_0150H</span></span>
                                        </div>
                                        <!-- Vertical stack form matching VB6 Master -->
                                        <div class="px-2 pt-1.5 pb-1 bg-light border-bottom">
                                            <div class="row" style="margin-left: -4px; margin-right: -4px;">
                                                <!-- Left Column: Division, Department, Section, Sub-Section, Unit Code, Category (vertical stack) -->
                                                <div class="col-md-7 col-lg-7 px-1">
                                                    <!-- Division -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Division :</label>
                                                        <select id="app_div_select" class="form-control sap-input text-center font-weight-bold" style="width: 72px; height: 24px; font-size: 11px; padding: 1px 2px; color: #004085; flex-shrink: 0;" disabled>
                                                            <option value="-">—</option>
                                                            @foreach($divisions as $divItem)
                                                                <option value="{{ trim($divItem->CODE) }}" title="{{ trim($divItem->CODENAME ?? '') }}">{{ trim($divItem->CODE) }}</option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" id="app_div_name" class="form-control sap-input font-weight-bold" placeholder="DIVISION" readonly disabled style="flex: 1; min-width: 0; height: 24px; font-size: 10.5px; padding: 1px 6px; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1;">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Division" disabled onclick="$('#app_div_select').focus()">....</button>
                                                    </div>

                                                    <!-- Department -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Department :</label>
                                                        <select id="app_dept_select" class="form-control sap-input text-center font-weight-bold" style="width: 72px; height: 24px; font-size: 11px; padding: 1px 2px; color: #0f172a; flex-shrink: 0;" disabled>
                                                            <option value="-">—</option>
                                                        </select>
                                                        <input type="text" id="app_dept_name" class="form-control sap-input font-weight-bold" placeholder="DEPARTMENT" readonly disabled style="flex: 1; min-width: 0; height: 24px; font-size: 10.5px; padding: 1px 6px; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1;">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Department" disabled onclick="$('#app_dept_select').focus()">....</button>
                                                    </div>

                                                    <!-- Section -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Section :</label>
                                                        <select id="app_sec_select" class="form-control sap-input text-center font-weight-bold" style="width: 72px; height: 24px; font-size: 11px; padding: 1px 2px; color: #0f172a; flex-shrink: 0;" disabled>
                                                            <option value="-">—</option>
                                                        </select>
                                                        <input type="text" id="app_sec_name" class="form-control sap-input font-weight-bold" placeholder="SECTION" readonly disabled style="flex: 1; min-width: 0; height: 24px; font-size: 10.5px; padding: 1px 6px; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1;">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Section" disabled onclick="$('#app_sec_select').focus()">....</button>
                                                    </div>

                                                    <!-- Sub-Section -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Sub-Section :</label>
                                                        <select id="app_subsec_select" class="form-control sap-input text-center font-weight-bold" style="width: 72px; height: 24px; font-size: 11px; padding: 1px 2px; color: #475569; flex-shrink: 0;" disabled>
                                                            <option value="-">—</option>
                                                        </select>
                                                        <input type="text" id="app_subsec_name" class="form-control sap-input font-weight-bold" placeholder="SUB-SECTION" readonly disabled style="flex: 1; min-width: 0; height: 24px; font-size: 10.5px; padding: 1px 6px; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1;">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Sub-Section" disabled onclick="$('#app_subsec_select').focus()">....</button>
                                                    </div>

                                                    <!-- Unit Code -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Unit Code :</label>
                                                        <select id="app_unit_select" class="form-control sap-input text-center font-weight-bold" style="width: 72px; height: 24px; font-size: 11px; padding: 1px 2px; color: #475569; flex-shrink: 0;" disabled>
                                                            <option value="-">—</option>
                                                        </select>
                                                        <input type="text" id="app_unit_name" class="form-control sap-input font-weight-bold" placeholder="UNIT" readonly disabled style="flex: 1; min-width: 0; height: 24px; font-size: 10.5px; padding: 1px 6px; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1;">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Unit" disabled onclick="$('#app_unit_select').focus()">....</button>
                                                    </div>

                                                    <!-- Category (Moved from Header into Stack matching VB6) -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 82px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Category :</label>
                                                        <select name="Category" id="Category" class="form-control sap-input font-weight-bold" disabled style="flex: 1; height: 24px; font-size: 11px; padding: 1px 4px; color: #004085;">
                                                            <option value="OJT">OJT</option>
                                                            <option value="GMP">GMP</option>
                                                            <option value="General">General</option>
                                                            <option value="Quality">Quality</option>
                                                            <option value="Engineering">Engineering</option>
                                                            <option value="Labiratory">Labiratory</option>
                                                            <option value="Micro Biology">Micro Biology</option>
                                                            <option value="Chemical">Chemical</option>
                                                            <option value="Computer">Computer</option>
                                                            <option value="ISO">ISO</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <!-- Right Column: Position, Grade, OJT Code No, Eff. Date, Add & Remove buttons -->
                                                <div class="col-md-5 col-lg-5 px-1 border-left" style="border-color: #e2e8f0 !important;">
                                                    <!-- Position -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 80px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Position :</label>
                                                        <select id="app_position_select" class="form-control sap-input font-weight-bold" style="flex: 1; min-width: 0; height: 24px; font-size: 11px; padding: 1px 3px; color: #0369a1;" disabled onchange="onPositionSelectChange()">
                                                            <option value="">— Position —</option>
                                                            @foreach($positions as $pos)
                                                                @php
                                                                    $posTrimmed = trim($pos);
                                                                    $gradeVal = $positionGradeMap[$posTrimmed] ?? '';
                                                                @endphp
                                                                <option value="{{ $posTrimmed }}" data-grade="{{ $gradeVal }}">{{ $posTrimmed }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold btn-org-lookup" style="height: 24px; width: 24px; padding: 0 !important; font-size: 9px; line-height: 22px; color: #004085; background: #ffffff; border-color: #94a3b8; flex-shrink: 0;" title="Browse Position" disabled onclick="$('#app_position_select').focus()">....</button>
                                                    </div>

                                                    <!-- Grade -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 80px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Grade :</label>
                                                        <input type="text" id="app_grade_input" class="form-control sap-input text-center font-weight-bold" placeholder="—" readonly disabled style="flex: 1; height: 24px; font-size: 11px; padding: 1px 4px; color: #004085; background-color: #f1f5f9; border: 1px solid #cbd5e1;" title="Staff Grade auto-filled from Position Master (SY_0140)">
                                                    </div>

                                                    <!-- OJT Code No -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 80px; font-size: 10px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">OJT Code No :</label>
                                                        <select id="app_ojt_input" class="form-control sap-input font-weight-bold text-danger" style="flex: 1; height: 24px; font-size: 9.5px; padding: 1px 3px;" disabled>
                                                            <option value="">-</option>
                                                        </select>
                                                    </div>

                                                    <!-- Eff. Date -->
                                                    <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                        <label class="mb-0 text-right font-weight-bold" style="width: 80px; font-size: 10.5px; color: #0f172a; white-space: nowrap; flex-shrink: 0;">Eff. Date :</label>
                                                        <input type="date" id="app_effdate_input" class="form-control sap-input font-weight-bold" style="flex: 1; height: 24px; font-size: 11px; padding: 1px 4px; color: #004085;" disabled>
                                                    </div>

                                                    <!-- Add & Remove Buttons -->
                                                    <div class="d-flex justify-content-end align-items-center mt-2 pt-1" style="gap: 8px;">
                                                        <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3" id="btnAddAppDirect" disabled onclick="addPositionFromInlineRow()" style="height: 25px; font-size: 10.5px; line-height: 1; min-width: 65px;">
                                                            Add
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger font-weight-bold px-3" id="btnRemoveAppDirect" disabled onclick="removeSelectedPosition()" style="height: 25px; font-size: 10.5px; line-height: 1; min-width: 65px;">
                                                            Remove
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- Optional Breadcrumb hint in compact footnote -->
                                            <div id="orgScopeHint" style="font-size: 10px; color: #475569; font-weight: 600; min-height: 16px; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 3px; display: none;" title="Selected organization breadcrumb"></div>
                                        </div>
                                        <div class="p-2 pt-1.5 flex-grow-1" style="min-height: 0;">
                                            <div class="sap-scroll-panel" style="height: 180px; min-height: 180px; max-height: 180px; overflow-y: auto;">
                                                <table class="table sap-table mb-0" id="tableApp">
                                                    <thead>
                                                        <tr>
                                                            <th style="font-size: 11px; width:32px; text-align:center; padding:4px 2px;">No</th>
                                                            <th style="font-size: 11px; width:44px; text-align:center; padding:4px 2px;">Div</th>
                                                            <th style="font-size: 11px; width:48px; text-align:center; padding:4px 2px;">Dept</th>
                                                            <th style="font-size: 11px; width:52px; text-align:center; padding:4px 2px;">Sect</th>
                                                            <th style="font-size: 11px; width:52px; text-align:center; padding:4px 2px;">Sub</th>
                                                            <th style="font-size: 11px; width:44px; text-align:center; padding:4px 2px;">Unit</th>
                                                            <th style="font-size: 11px; padding:4px 4px;">Position</th>
                                                            <th style="font-size: 11px; width:65px; text-align:center; padding:4px 2px; color:#004085;">Grade</th>
                                                            <th style="font-size: 11px; color:#dc2626; width:135px; padding:4px 4px;">OJT Code No</th>
                                                            <th style="font-size: 11px; width:90px; text-align:center; padding:4px 2px;">Effective Date</th>
                                                            <th style="width: 26px; text-align: center; padding:4px 2px;"></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="positionTableBody">
                                                        <tr><td colspan="11" class="text-center text-muted py-3" style="font-size: 11px;">No OJT positions mapped. Click <strong>Add</strong> above to begin.</td></tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Linked SOPs (QA_0070) — 4 cols, inline with Position & Org Scope -->
                                <div class="col-lg-4 col-md-4">
                                    <div class="sap-card h-100 mb-0">
                                        <div class="sap-card-header d-flex justify-content-between align-items-center py-1">
                                            <span class="sap-card-title" style="font-size: 11px;"><i class="bi bi-file-earmark-text mr-1"></i> LINKED SOPS <span class="badge badge-light ml-1" style="font-size: 9px; font-weight: 800; color: #004085; padding: 2px 5px;">QA_0070</span></span>
                                        </div>
                                        <div class="px-2 pt-1 pb-1 bg-light border-bottom" style="position: relative;">
                                            <div class="d-flex align-items-center" style="gap: 4px;">
                                                <div style="flex: 1 1 auto; position: relative;">
                                                    <input type="text" id="direct_sop_input" class="form-control sap-input font-weight-bold" placeholder="Search SOP No or Title..." style="font-size: 11px; height: 26px; padding: 2px 6px;" disabled autocomplete="off">
                                                    <div id="sopSearchDropdown" style="display:none; position:absolute; top:27px; left:0; right:0; background:#fff; border:1px solid #cbd5e1; border-radius:4px; box-shadow:0 4px 12px rgba(0,0,0,0.15); z-index:9999; max-height:180px; overflow-y:auto; font-size:11px;"></div>
                                                </div>
                                                <!-- Square 3-dotted lookup button (Attachment standard) -->
                                                <div style="flex: 0 0 auto;">
                                                    <button type="button" class="btn btn-outline-secondary font-weight-bold" id="btnOpenSopLookupModal" disabled onclick="openSopLookupModal()" style="font-size: 11px; height: 26px; width: 28px; padding: 0 !important; line-height: 24px; text-align: center; border-color: #94a3b8; color: #004085; background: #ffffff;" title="Browse SOP/Document Master List (QA_0070)">...</button>
                                                </div>
                                                <div style="flex: 0 0 auto;">
                                                    <button type="button" class="btn btn-primary font-weight-bold px-2 py-0.5" id="btnAddSopDirect" disabled onclick="addSopFromDirectInput()" style="font-size: 10px; height: 26px; line-height: 1;"><i class="bi bi-plus-lg"></i> Add</button>
                                                </div>
                                            </div>
                                            <!-- Matching height alignment spacing -->
                                            <div style="font-size: 11px; color: #1e293b; font-weight: 700; min-height: 16px; margin-top: 3px; line-height: 1.3;"><i class="bi bi-check2-circle text-success mr-1"></i> Active standard operating procedures</div>
                                        </div>
                                        <div class="p-2 pt-1.5 flex-grow-1" style="min-height: 0;">
                                            <div class="sap-scroll-panel" style="height: 180px; min-height: 180px; max-height: 180px; overflow-y: auto;">
                                                <table class="table sap-table mb-0" id="tableSop">
                                                    <thead>
                                                        <tr>
                                                            <th style="font-size: 11px; width: 80px; padding: 4px 4px;">SOP No</th>
                                                            <th style="font-size: 11px; padding: 4px 4px;">SOP Title / Description</th>
                                                            <th style="width: 55px; font-size: 11px; text-align: center; padding: 4px 2px;" title="Document Revision">Revision</th>
                                                            <th style="width: 95px; font-size: 11px; text-align: center; padding: 4px 2px;" title="Effective Date">Effective Date</th>
                                                            <th style="width: 24px; font-size: 11px; text-align: center; padding: 4px 1px;"></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr><td colspan="5" class="text-center text-muted py-2" style="font-size: 11px;">No linked SOPs.</td></tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ROW 2: 3 Columns (Col 1: Evaluation Methods; Col 2: Retraining Frequency; Col 3: Trainer) -->
                            <div class="row row-tight mb-1.5">
                                <!-- Col 1: Evaluation Methods Card -->
                                <div class="col-lg-4 col-md-4">
                                    <div class="sap-card mb-0" style="height: 195px; min-height: 195px;">
                                        <div class="sap-card-header py-1">
                                            <span class="sap-card-title" style="font-size: 11px;"><i class="bi bi-journal-check"></i> Evaluation Methods</span>
                                        </div>
                                        <div class="p-2" style="font-size: 10.5px; padding: 6px 10px !important;">
                                            <!-- Setup Reminder Notice for New Topics -->
                                            <div id="evalMethodsSaveReminder" class="d-flex align-items-center mb-1.5" style="background: #fffbeb; border: 1px solid #fde68a; border-left: 3px solid #b45309; border-radius: 4px; padding: 3px 8px !important; gap: 6px;">
                                                <i class="bi bi-exclamation-triangle-fill" style="color: #b45309; font-size: 11px; flex-shrink: 0;"></i>
                                                <div style="font-size: 9px; color: #0f172a; line-height: 1.25; flex: 1;">
                                                    <strong style="color: #b45309;">Notice:</strong> Save newly created topics before configuring Quiz or OJT Criteria.
                                                </div>
                                            </div>

                                            <table style="width: 100%; border-collapse: collapse;">
                                                <!-- 1. Not Required -->
                                                <tr style="height: 25px;">
                                                    <td style="vertical-align: middle; width: 46%;">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" name="Eva_NR" value="1" class="custom-control-input" id="Eva_NR" disabled onchange="window.handleEvaNRChange()">
                                                            <label class="custom-control-label font-weight-bold mb-0 text-danger" for="Eva_NR" style="font-size: 11px; white-space: nowrap;">Not Required</label>
                                                        </div>
                                                    </td>
                                                    <td style="vertical-align: middle; width: 54%; padding-left: 4px;">
                                                        <span style="font-size: 10.5px; font-weight: 600; color: #64748b; font-style: italic;"><i class="bi bi-dash-circle mr-1"></i> None</span>
                                                    </td>
                                                </tr>
                                                <!-- 2. Practical Test -->
                                                <tr style="height: 25px;">
                                                    <td style="vertical-align: middle; width: 46%;">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" name="evaluations[]" value="PRACTICAL" class="custom-control-input" id="eva_prac" disabled onchange="if(this.checked) $('#Eva_NR').prop('checked', false);">
                                                            <label class="custom-control-label font-weight-bold mb-0" for="eva_prac" style="font-size: 11px; white-space: nowrap;">Practical Test</label>
                                                        </div>
                                                    </td>
                                                    <td style="vertical-align: middle; width: 54%; padding-left: 4px;">
                                                        <!-- Empty -->
                                                    </td>
                                                </tr>
                                                <!-- 3. Paper Test -->
                                                <tr style="height: 25px;">
                                                    <td style="vertical-align: middle; width: 46%;">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" name="evaluations[]" value="WRITTEN" class="custom-control-input" id="eva_write" disabled onchange="window.syncEvaPaperCheckboxes()">
                                                            <label class="custom-control-label font-weight-bold mb-0" for="eva_write" style="font-size: 11px; white-space: nowrap;">Paper Test</label>
                                                        </div>
                                                    </td>
                                                    <td style="vertical-align: middle; width: 54%; padding-left: 4px;">
                                                        <button type="button" id="btnSetupHandoutQuiz" class="sap-btn sap-btn-success w-100 font-weight-bold" onclick="goToHandoutQuizSetup()" disabled style="height: 22px !important; min-height: 22px !important; font-size: 10px !important; padding: 2px 6px !important; line-height: 1.15 !important; white-space: nowrap; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.3px;"><i class="bi bi-gear-fill mr-1"></i> Setup QUIZ</button>
                                                    </td>
                                                </tr>
                                                <!-- 4. On Job Observation -->
                                                <tr style="height: 25px;">
                                                    <td style="vertical-align: middle; width: 46%;">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" name="evaluations[]" value="ON-JOB" class="custom-control-input" id="eva_ojt" disabled onchange="if(this.checked) $('#Eva_NR').prop('checked', false); window.updateSetupButtonState();">
                                                            <label class="custom-control-label font-weight-bold mb-0" for="eva_ojt" style="font-size: 10.5px; white-space: nowrap;">On Job Observ.</label>
                                                        </div>
                                                    </td>
                                                    <td style="vertical-align: middle; width: 54%; padding-left: 4px;">
                                                        <button type="button" id="btnSetupOjtChecklist" class="sap-btn sap-btn-success w-100 font-weight-bold" onclick="goToOjtChecklistSetup()" disabled style="height: 22px !important; min-height: 22px !important; font-size: 10px !important; padding: 2px 4px !important; line-height: 1.15 !important; white-space: nowrap; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.3px;" title="Setup OJT Observation Criteria"><i class="bi bi-gear-fill mr-1"></i> OJT CRITERIA</button>
                                                    </td>
                                                </tr>
                                                <!-- 5. 6 Month TEE (Training Effectiveness Evaluation) -->
                                                <tr style="height: 25px;">
                                                    <td style="vertical-align: middle; width: 46%;">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" name="evaluations[]" value="TEE" class="custom-control-input" id="eva_tee" disabled onchange="if(this.checked) $('#Eva_NR').prop('checked', false);">
                                                            <label class="custom-control-label font-weight-bold mb-0" for="eva_tee" style="font-size: 10.5px; white-space: nowrap; color: #004085;">6 Month TEE</label>
                                                        </div>
                                                    </td>
                                                    <td style="vertical-align: middle; width: 54%; padding-left: 4px;">
                                                        <span class="badge" style="font-size: 9px; font-weight: 700; background: #e0f2fe; color: #004085; border: 1px solid #bae6fd; padding: 2px 7px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;"><i class="bi bi-clock-history"></i> F-Y-020 (6M)</span>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Col 2: Retraining Frequency -->
                                <div class="col-lg-4 col-md-4">
                                    <div class="sap-card mb-0 d-flex flex-column" style="height: 195px; min-height: 195px;">
                                        <div class="sap-card-header py-1 d-flex justify-content-between align-items-center">
                                            <span class="sap-card-title" style="font-size: 11px;"><i class="bi bi-clock-history"></i> Retraining Frequency</span>
                                            <span id="activeFreqIndicator" class="badge font-weight-bold" style="font-size: 9.5px; padding: 2px 6px; background-color: #004085; color: #ffffff; display: none;"></span>
                                        </div>
                                        <div class="p-2 flex-grow-1" style="font-size: 11.5px; padding: 8px 10px !important;">
                                            <div class="form-group mb-2">
                                                <label class="mb-0.5 d-block" style="font-size: 10px; font-weight: 800; color: #004085; letter-spacing: 0.3px;">
                                                    FREQUENCY INTERVAL
                                                </label>
                                                <select id="frequencySelect" name="frequencies[]" class="form-control sap-input font-weight-bold" disabled style="font-size: 11px; height: 26px; padding: 2px 6px; color: #0f172a;">
                                                    <option value="">-- Choose Frequency --</option>
                                                    <option value="WR">When Required (WR)</option>
                                                    <option value="6_MONTHS">6 Months (Observation / Refresher)</option>
                                                    <option value="YEARLY">Yearly (12 Months)</option>
                                                    <option value="LIFETIME">Lifetime / Initial Only</option>
                                                    <option value="2YEAR">2 Years</option>
                                                    <option value="3YEAR">3 Years</option>
                                                    <option value="4YEAR">4 Years</option>
                                                    <option value="5YEAR">5 Years</option>
                                                </select>
                                            </div>
                                            <div class="mt-2.5 pt-1.5 border-top">
                                                <label class="mb-1 d-block text-muted" style="font-size: 9px; font-weight: 700; letter-spacing: 0.3px;">
                                                    RECORDED (IN_0150C):
                                                </label>
                                                <div id="freqBadgeContainer" class="d-flex flex-wrap align-items-center" style="gap: 3px; min-height: 20px;">
                                                    <!-- Dynamic frequency tags from IN_0150C -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Col 3: Trainer (With clean p-2 padding wrapper to prevent overlapping lines) -->
                                <div class="col-lg-4 col-md-4">
                                    <div class="sap-card mb-0 d-flex flex-column" style="height: 195px; min-height: 195px;">
                                        <div class="sap-card-header d-flex justify-content-between align-items-center py-1">
                                            <span class="sap-card-title" style="font-size: 11px;"><i class="bi bi-people"></i> Trainer</span>
                                            <button type="button" class="btn btn-xs btn-primary font-weight-bold px-2 py-0.5" id="btnAddTrainer" disabled onclick="showAddTrainerModal()" style="font-size: 10px; height: 22px;"><i class="bi bi-plus-lg"></i> Add</button>
                                        </div>
                                        <div class="p-2 flex-grow-1 d-flex flex-column" style="min-height: 0;">
                                            <div class="sap-scroll-panel flex-grow-1" style="height: 142px; max-height: 142px; overflow-y: auto;">
                                                <table class="table sap-table mb-0" id="tableTrainer">
                                                    <thead>
                                                        <tr>
                                                            <th style="font-size: 11px; width: 75px; padding: 4px 4px;">Emp No</th>
                                                            <th style="font-size: 11px; padding: 4px 4px;">Trainer Name</th>
                                                            <th style="width: 26px; text-align: center; padding: 4px 1px;"></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr><td colspan="3" class="text-center text-muted py-2" style="font-size: 11px;">No trainers linked.</td></tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ROW 3: Grade Mapping Full Row (Horizontally formatted across entire column 2) -->
                            <div class="row row-tight mb-0">
                                <div class="col-12">
                                    <div class="sap-card mb-0 grade-floating-card" id="gradeMappingCard" style="border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.06);">
                                        <div class="sap-card-header py-1 d-flex justify-content-between align-items-center" style="cursor: pointer; background: #f8fafc;" onclick="toggleGradeMinimizeMaximize()">
                                            <div class="d-flex align-items-center" style="gap: 8px;">
                                                <i class="bi bi-person-badge text-primary" style="font-size: 12px;"></i>
                                                <span class="sap-card-title mb-0" style="font-size: 11px; font-weight: 800; color: #004085;">Grade Mapping</span>
                                                <span id="gradeSummaryBadge" class="badge font-weight-bold" style="font-size: 9.5px; padding: 2px 7px; background-color: #64748b; color: #ffffff;">No Grades</span>
                                                <span class="text-muted d-none d-md-inline" style="font-size: 10px; font-weight: 600;">(Available Staff Grades G1 – G12 Series)</span>
                                            </div>
                                            <div class="d-flex align-items-center" style="gap: 6px;">
                                                <div class="d-flex" style="gap: 3px;">
                                                    <button type="button" class="btn btn-xs py-0 px-2 font-weight-bold" id="btnGradeSelectAll" onclick="event.stopPropagation(); selectAllGrades(true)" disabled style="font-size: 9px; height: 20px; line-height: 18px; color: #004085; background: #e0f2fe; border: 1px solid #bae6fd;" title="Select All Grades">All</button>
                                                    <button type="button" class="btn btn-xs py-0 px-2 font-weight-bold" id="btnGradeClearAll" onclick="event.stopPropagation(); selectAllGrades(false)" disabled style="font-size: 9px; height: 20px; line-height: 18px; color: #dc2626; background: #fee2e2; border: 1px solid #fecaca;" title="Clear All Grades">None</button>
                                                </div>
                                                <!-- Toggle Button Group HIDE / SHOW -->
                                                <div class="btn-group btn-group-toggle grade-toggle-group" id="gradeToggleGroup" role="group" aria-label="Grade Mapping Visibility" style="box-shadow: 0 1px 2px rgba(0,0,0,0.06); border-radius: 4px; overflow: hidden; border: 1px solid #cbd5e1;">
                                                    <button type="button" class="btn btn-xs grade-toggle-btn active" id="btnGradeHide" onclick="event.stopPropagation(); toggleGradeVisibility('hide');" title="Hide Grade Mapping">
                                                        <i class="bi bi-eye-slash-fill mr-1" style="font-size: 8.5px;"></i>HIDE
                                                    </button>
                                                    <button type="button" class="btn btn-xs grade-toggle-btn" id="btnGradeShow" onclick="event.stopPropagation(); toggleGradeVisibility('show');" title="Show Grade Mapping">
                                                        <i class="bi bi-eye-fill mr-1" style="font-size: 8.5px;"></i>SHOW
                                                    </button>
                                                </div>
                                                <input type="hidden" id="selGradeVisibility" value="hide">
                                            </div>
                                        </div>
                                        
                                        <!-- Card Body: Completely hidden when minimized, opens horizontally across full width -->
                                        <div class="card-body p-2" id="gradeCardBody" style="display: none; font-size: 11px; background: #ffffff; border-top: 1px solid #e2e8f0; padding: 4px 12px !important;">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 4px 10px; font-size: 11px;">
                                                @php
                                                    $allAvailableGrades = [
                                                        'G1' => ['label' => 'G1', 'full' => 'GRADE 1'],
                                                        'G1A' => ['label' => 'G1A', 'full' => 'GRADE 1A'],
                                                        'G1B' => ['label' => 'G1B', 'full' => 'GRADE 1B'],
                                                        'G1C' => ['label' => 'G1C', 'full' => 'GRADE 1C'],
                                                        'G2' => ['label' => 'G2', 'full' => 'GRADE 2'],
                                                        'G2A' => ['label' => 'G2A', 'full' => 'GRADE 2A'],
                                                        'G2B' => ['label' => 'G2B', 'full' => 'GRADE 2B'],
                                                        'G2C' => ['label' => 'G2C', 'full' => 'GRADE 2C'],
                                                        'G3' => ['label' => 'G3', 'full' => 'GRADE 3'],
                                                        'G3A' => ['label' => 'G3A', 'full' => 'GRADE 3A'],
                                                        'G3B' => ['label' => 'G3B', 'full' => 'GRADE 3B'],
                                                        'G4' => ['label' => 'G4', 'full' => 'GRADE 4'],
                                                        'G5' => ['label' => 'G5', 'full' => 'GRADE 5'],
                                                        'G6' => ['label' => 'G6', 'full' => 'GRADE 6'],
                                                        'G7' => ['label' => 'G7', 'full' => 'GRADE 7'],
                                                        'G8' => ['label' => 'G8', 'full' => 'GRADE 8'],
                                                        'G9' => ['label' => 'G9', 'full' => 'GRADE 9'],
                                                        'G10' => ['label' => 'G10', 'full' => 'GRADE 10'],
                                                        'G11' => ['label' => 'G11', 'full' => 'GRADE 11'],
                                                        'G12' => ['label' => 'G12', 'full' => 'GRADE 12'],
                                                    ];
                                                @endphp
                                                @foreach($allAvailableGrades as $gKey => $gInfo)
                                                <div class="custom-control custom-checkbox grade-chk-item" style="min-width: 44px;" title="{{ $gInfo['full'] }}">
                                                    <input type="checkbox" name="grades[]" value="{{ $gKey }}" class="custom-control-input grade-input" id="grade_{{ strtolower($gKey) }}" disabled>
                                                    <label class="custom-control-label font-weight-bold mb-0 grade-label" for="grade_{{ strtolower($gKey) }}" style="font-size: 11px; color: #64748b; cursor: default;">{{ $gInfo['label'] }}</label>
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </form>
                    </div>

                    <!-- TAB 2: Training Records History -->
                    <div class="tab-pane fade" id="recordsHistoryPanel" role="tabpanel">
                        <div class="sap-card mb-0" style="border: 1.5px solid #cbd5e1; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); background: #ffffff;">
                            <!-- Header Bar (Expanded Height & Prominent High-Contrast Badges) -->
                            <div class="tr-card-header flex-wrap py-2 px-3 flex-shrink-0" style="gap: 8px; background: linear-gradient(135deg, #004085 0%, #002752 100%);">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <span class="sap-card-title mr-2" style="font-size: 13.5px !important; font-weight: 800; color: #ffffff !important; letter-spacing: 0.5px;">
                                        <i class="bi bi-clock-history mr-1.5 text-warning" style="font-size: 16px;"></i> TRAINING RECORDS HISTORY
                                    </span>
                                    <span class="badge" id="trTopicRefBadge" style="background-color: #000000; color: #ffffff; font-size: 11.5px; font-weight: 800; padding: 4px 10px; border: 1px solid #64748b; border-radius: 4px;">
                                        Topic: <span id="trTopicCodeText" class="text-warning font-weight-extrabold">—</span>
                                    </span>
                                    <span class="badge ml-1" id="trTotalCountBadge" style="background-color: #000000 !important; color: #ffffff !important; font-size: 11.5px !important; font-weight: 800; padding: 4px 10px; border-radius: 4px; border: 1px solid #64748b;">
                                        0 Records
                                    </span>
                                </div>

                                <!-- Instant Search Filter Input -->
                                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                    <div class="input-group input-group-sm" style="width: 260px;">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text py-0 px-2" style="background:#0f172a; color:#cbd5e1; border-color:#475569; border-right:0; height:32px; font-size:11px;"><i class="bi bi-search"></i></span>
                                        </div>
                                        <input type="text" id="trSearchFilterInput" class="form-control" placeholder="Search records..." onkeyup="filterTrainingRecords()" style="font-size: 12px; height: 32px; padding: 2px 8px; border-left:0; border-color:#475569; background:#ffffff; color:#0f172a; font-weight:600;">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-xs py-0 px-2" onclick="$('#trSearchFilterInput').val(''); filterTrainingRecords();" title="Clear search" style="height:32px; border:1px solid #475569; border-left:0; background:#0f172a; color:#cbd5e1;"><i class="bi bi-x" style="font-size:14px;"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Body Area: Vertical Tabs on Left + Tables on Right -->
                            <div class="p-3 tr-card-body-wrap" style="background: #f8fafc;">
                                <div class="d-flex flex-row" style="gap: 12px; align-items: stretch; height: 100%;">
                                    <!-- LEFT: Vertical Tabs Navigation (Exact HG15 Titanium Aero Glass / Obsidian Style) -->
                                    <div class="tr-vertical-nav" style="width: 230px; flex-shrink: 0;">
                                        <button type="button" class="btn-tr-toggle active w-100" id="btnTrSessionsTab" onclick="switchTrRecordView('sessions')">
                                            <i class="bi bi-calendar3" style="font-size: 16px; line-height: 1; flex-shrink: 0;"></i>
                                            <div class="tab-text-container" style="line-height: 1.2; text-align: left; flex: 1 1 auto; min-width: 0;">
                                                <span class="font-weight-extrabold">TRAINING SESSIONS</span>
                                                <span class="subtext-tab">SESSIONS LOG</span>
                                            </div>
                                            <span class="tr-count-badge" id="trSessionsBadgeCount">0</span>
                                        </button>
                                        <button type="button" class="btn-tr-toggle w-100" id="btnTrCompletionsTab" onclick="switchTrRecordView('completions')">
                                            <i class="bi bi-people-fill" style="font-size: 16px; line-height: 1; flex-shrink: 0;"></i>
                                            <div class="tab-text-container" style="line-height: 1.2; text-align: left; flex: 1 1 auto; min-width: 0;">
                                                <span class="font-weight-extrabold">EMPLOYEE COMPLETIONS</span>
                                                <span class="subtext-tab">COMPETENCY LOG</span>
                                            </div>
                                            <span class="tr-count-badge" id="trCompletionsBadgeCount">0</span>
                                        </button>
                                    </div>

                                    <!-- RIGHT: Tables with Generous Viewport Height (Expanded to Full Page Height) -->
                                    <div class="flex-grow-1 tr-tables-container" style="min-width: 0; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 6px; overflow: hidden;">
                                        <!-- Panel 1: Training Sessions (HR_0026) -->
                                        <div id="trSessionsPanel" class="sap-scroll-panel" style="overflow-y: auto;">
                                            <table class="table sap-table mb-0" id="tableTrSessions">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 11px; width: 95px; padding: 5px 6px;">TRS No</th>
                                                        <th style="font-size: 11px; padding: 5px 6px;">Training Title</th>
                                                        <th style="font-size: 11px; width: 95px; text-align: center; padding: 5px 4px;">Date</th>
                                                        <th style="font-size: 11px; width: 90px; text-align: center; padding: 5px 4px;">Time</th>
                                                        <th style="font-size: 11px; width: 130px; padding: 5px 4px;">Venue</th>
                                                        <th style="font-size: 11px; width: 140px; padding: 5px 4px;">Trainer</th>
                                                        <th style="font-size: 11px; width: 90px; text-align: center; padding: 5px 4px;" title="Actual / Target Participants">Attendees</th>
                                                        <th style="font-size: 11px; width: 75px; text-align: center; padding: 5px 4px;">Status</th>
                                                        <th style="width: 42px; text-align: center; padding: 5px 2px;">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tableTrSessionsBody">
                                                    <tr>
                                                        <td colspan="9" class="text-center text-muted py-4" style="font-size: 11.5px;">
                                                            <i class="bi bi-info-circle mr-1"></i> Select a training topic from the left panel to load training sessions.
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Panel 2: Trainee Competency History (HR_0020) -->
                                        <div id="trCompletionsPanel" class="sap-scroll-panel" style="display: none; overflow-y: auto;">
                                            <table class="table sap-table mb-0" id="tableTrCompletions">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 11px; width: 75px; padding: 5px 6px;">Emp No</th>
                                                        <th style="font-size: 11px; width: 180px; padding: 5px 6px;">Employee Name</th>
                                                        <th style="font-size: 11px; width: 110px; padding: 5px 4px;">Dept / Sec</th>
                                                        <th style="font-size: 11px; width: 95px; text-align: center; padding: 5px 4px;">Training Date</th>
                                                        <th style="font-size: 11px; width: 100px; padding: 5px 4px;">SOP No</th>
                                                        <th style="font-size: 11px; width: 140px; padding: 5px 4px;">Trainer</th>
                                                        <th style="font-size: 11px; width: 110px; padding: 5px 4px;">Venue</th>
                                                        <th style="font-size: 11px; width: 60px; text-align: center; padding: 5px 2px;" title="Observation / Retraining Period (Months)">Period</th>
                                                        <th style="font-size: 11px; width: 90px; text-align: center; padding: 5px 4px;">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tableTrCompletionsBody">
                                                    <tr>
                                                        <td colspan="9" class="text-center text-muted py-4" style="font-size: 11.5px;">
                                                            <i class="bi bi-info-circle mr-1"></i> Select a training topic from the left panel to load employee completion records.
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: Change Training Title and Date -->
                    <div class="tab-pane fade" id="titleChangePanel" role="tabpanel">
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="bi bi-info-circle-fill mr-1"></i> Use this utility to officially update a Training Title. All updates are logged permanently inside the GAMP 5 audit trail (`IN_0151`).
                        </div>
                        <form id="titleChangeForm">
                            @csrf
                            <div class="row">
                                <div class="col-md-4 mb-2">
                                    <label class="sap-label">Current Topic No</label>
                                    <input type="text" id="txtOldTopicNo" name="TopicNo" class="form-control sap-input sap-input-readonly" readonly required>
                                </div>
                                <div class="col-md-8 mb-2">
                                    <label class="sap-label">Current Title</label>
                                    <input type="text" id="txtOldTopicDesc" class="form-control sap-input sap-input-readonly" readonly>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-2">
                                    <label class="sap-label">New Title</label>
                                    <input type="text" id="txtNewTopicDesc" name="NewTopic" class="form-control sap-input" placeholder="Type the official new training description..." required autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" aria-autocomplete="none">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">Requested By Employee ID</label>
                                    <input type="text" id="txtRequestedID" name="RequestedBy" class="form-control sap-input" placeholder="e.g. 1042@ROSLIZA" required>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">Effective Date</label>
                                    <input type="date" id="txtEffDate" name="EffDate" class="form-control sap-input" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="sap-label">Justification / Change Reason</label>
                                    <input type="text" id="txtReason" name="Reason" class="form-control sap-input" placeholder="Type reason for changing the topic description..." required>
                                </div>
                            </div>
                            
                            <div class="text-right mb-3">
                                <button type="button" class="sap-btn sap-btn-primary" onclick="submitTitleChange()"><i class="bi bi-pencil-square"></i> Change Title</button>
                            </div>
                        </form>

                        <div class="sap-card">
                            <div class="sap-card-header py-1">
                                <span class="sap-card-title" style="font-size: 11.5px;"><i class="bi bi-clock-history"></i> Change History Logs (IN_0151)</span>
                            </div>
                            <div class="sap-scroll-panel" style="max-height: 200px;">
                                <table class="table sap-table mb-0" id="tableTitleLogs">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">Seq</th>
                                            <th>Old Description</th>
                                            <th>New Description</th>
                                            <th>Justification</th>
                                            <th>Requested By</th>
                                            <th>Change By</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr><td colspan="7" class="text-center text-muted py-2">No historical logs found.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: Migrate Topic Number -->
                    <div class="tab-pane fade" id="migratePanel" role="tabpanel">
                        <div class="alert py-2.5 px-3 small mb-3 font-weight-bold" style="background-color: #dc2626 !important; border: 1px solid #b91c1c !important; color: #ffffff !important; border-radius: 4px; box-shadow: 0 2px 4px rgba(220, 38, 38, 0.25);">
                            <i class="bi bi-exclamation-triangle-fill mr-1.5" style="color: #ffffff !important; font-size: 13px;"></i>
                            <span style="color: #ffffff !important; font-weight: 800;">WARNING:</span>
                            <span style="color: #ffffff !important; font-weight: 600;"> This utility migrates all applicabilities, grades, frequencies, SOPs, trainers, and all employee training records (<code style="color: #ffffff !important; background: rgba(0, 0, 0, 0.25); padding: 1px 4px; border-radius: 3px; font-weight: 700;">HR_0020</code> / <code style="color: #ffffff !important; background: rgba(0, 0, 0, 0.25); padding: 1px 4px; border-radius: 3px; font-weight: 700;">HR_0026</code>) from the current topic number to a target topic number. Once completed, the original topic is purged.</span>
                        </div>

                        <form id="migrateForm">
                            @csrf
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">Source Topic No (Current)</label>
                                    <input type="text" id="txtCurr_TopicNo" name="CurrTopicNo" class="form-control sap-input sap-input-readonly font-weight-bold" readonly required>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">Source Description</label>
                                    <input type="text" id="txtCurr_Desc" class="form-control sap-input sap-input-readonly" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">Target Topic No (Destination)</label>
                                    <select id="txtNew_TopicNo" name="NewTopicNo" class="form-control sap-input" onchange="populateTargetDesc()">
                                        <option value="">-- Select Existing Target Topic --</option>
                                        @foreach($topics as $t)
                                            <option value="{{ trim($t->TopicNo) }}" data-desc="{{ trim($t->Topic) }}">{{ trim($t->TopicNo) }} - {{ trim($t->Topic) }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 10px;">Select an existing topic to merge into, OR specify/generate a new topic number beside.</small>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="sap-label">New Topic Number</label>
                                    <div class="input-group">
                                        <input type="text" id="txtManual_NewTopicNo" name="ManualNewTopicNo" class="form-control sap-input font-weight-bold text-danger" placeholder="e.g. TR3582" style="text-transform: uppercase;" oninput="onManualTopicInput()">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-sm btn-primary px-3 font-weight-bold d-flex align-items-center" id="btnGenerateTopicNo" onclick="generateNextTopicNo()" style="background-color: #004085; border-color: #004085; color: #ffffff; height: 31px; font-size: 11px;">
                                                <i class="bi bi-magic mr-1"></i> Generate
                                            </button>
                                        </div>
                                    </div>
                                    <small class="text-muted" style="font-size: 10px;">Click Generate to auto-assign the next sequential TR number via SY_0040, or type a custom number.</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-2">
                                    <label class="sap-label">Target Description</label>
                                    <input type="text" id="txtNew_Desc" name="NewDesc" class="form-control sap-input font-weight-bold" placeholder="Destination topic description..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" aria-autocomplete="none">
                                </div>
                            </div>

                            <div class="text-right mb-3 mt-2">
                                <button type="button" class="sap-btn sap-btn-danger" onclick="submitMigration()"><i class="bi bi-arrow-left-right"></i> Execute Migration</button>
                            </div>
                        </form>

                        <div class="sap-card">
                            <div class="sap-card-header py-1">
                                <span class="sap-card-title" style="font-size: 11.5px;"><i class="bi bi-list-check"></i> Migration Progress Checklist</span>
                            </div>
                            <div class="p-3">
                                <div class="migrate-step">
                                    <span class="step-title">1) Organizational Applicability (IN_0150B)</span>
                                    <span id="lbl2" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">2) Retraining Frequencies (IN_0150C)</span>
                                    <span id="lbl3" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">3) Evaluation Criteria (IN_0150D)</span>
                                    <span id="lbl4" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">4) Grade checklist Matrix (IN_0150E)</span>
                                    <span id="lbl5" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">5) Reference SOP list (IN_0150F)</span>
                                    <span id="lbl6" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">6) Trainer assignments (IN_0150G)</span>
                                    <span id="lbl7" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">7) Training history records (HR_0020)</span>
                                    <span id="lbl8" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                                <div class="migrate-step">
                                    <span class="step-title">8) Purge master data records (IN_0150A)</span>
                                    <span id="lbl1" class="sap-badge sap-badge-warning">PENDING</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
