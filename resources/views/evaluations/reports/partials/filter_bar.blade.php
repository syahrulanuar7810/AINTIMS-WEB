<!-- Integrated Filter Panel Bar -->
<div id="hgr1-standard-filters" class="p-2 px-3 border-bottom bg-light flex-shrink-0">
    <div class="row align-items-end" id="filters-container" style="gap: 8px 0;">
        <!-- Filter Set 1: Dynamic Employee Search Filter (For Report 1, 5 & TEE Records) -->
        <div class="col-md-5 filter-field" id="field-empno">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="theme-label mb-0" id="label-empno" for="input-emp-search" style="color: #000000 !important; font-weight: 800 !important;">Search Employee Number / Name</label>
                <span class="badge badge-light border text-muted" id="badge-empno" style="font-size: 9px; font-weight: 700;">Live Search &bull; e.g. 11147</span>
            </div>
            <div class="employee-filter-row">
                <div class="position-relative employee-search-wrapper">
                    <div class="employee-search-control">
                        <span class="employee-search-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <input type="text" id="input-emp-search" class="form-control theme-input" placeholder="Type staff number (e.g. 11147) or name..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" value="">
                        <span id="btn-clear-emp-wrap" style="display: none;">
                            <button type="button" id="btn-clear-emp" title="Clear selection" aria-label="Clear selection">
                                <i class="bi bi-x-circle-fill"></i>
                            </button>
                        </span>
                    </div>
                    <input type="hidden" id="selected-empno" value="">

                    <!-- Floating Dynamic Filter Dropdown Panel -->
                    <div id="search-results-box" class="emp-search-dropdown shadow-lg"></div>
                </div>
                <!-- Selected Employee Confirmation Chip -->
                <div id="selected-emp-chip" class="mt-1" style="display: none;">
                    <div class="selected-emp-chip-box">
                        <span class="badge badge-primary font-monospace" id="chip-empno" style="background-color: #004085; font-size: 10px;"></span>
                        <span class="font-weight-bold text-dark" id="chip-empname" style="color: #000000 !important;"></span>
                        <span class="text-muted" id="chip-dept" style="font-size: 10px;"></span>
                        <i class="bi bi-check-circle-fill text-success ml-auto"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Set 2: Topic Search (For Report 2 & TEE) -->
        <div class="col-md-5 filter-field d-none" id="field-topic">
            <label class="theme-label">Training Topic / Course Title</label>
            <input type="text" id="input-topic-search" list="topics-datalist" class="form-control theme-input" placeholder="Type or select topic from list..." value="" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other">
            <datalist id="topics-datalist">
                @if(isset($availableTopics))
                    @foreach($availableTopics as $topItem)
                        <option value="{{ $topItem }}">{{ $topItem }}</option>
                    @endforeach
                @endif
            </datalist>
        </div>

        <!-- Division selector -->
        <div class="col-md-3 filter-field d-none" id="field-division">
            <label class="theme-label" id="label-division">Division</label>
            <select id="select-division" class="form-control theme-input">
                <option value="ALL">-- ALL DIVISIONS --</option>
                @foreach($divisions as $div)
                    <option value="{{ trim($div->CODE) }}">{{ trim($div->DESCRIPT ?? $div->CODE) }}</option>
                @endforeach
            </select>
        </div>

        <!-- Filter Set 3: Department Select -->
        <div class="col-md-3 filter-field d-none" id="field-dept">
            <label class="theme-label" id="label-dept">Department</label>
            <select id="select-dept" class="form-control theme-input">
                <option value="">-- Select Department --</option>
                @foreach($departments as $d)
                    <option value="{{ trim($d->CODE) }}">{{ trim($d->DESCRIPT ?? $d->CODE) }}</option>
                @endforeach
            </select>
            <small id="ojt-scope-message" class="text-danger d-none" role="alert">Please select a division or department.</small>
        </div>

        <!-- Filter Set 4: Date Range (For Report 2, 3, TEE) -->
        <div class="col-md-4 filter-field d-none" id="field-dates">
            <label class="theme-label">Date Range (From - To)</label>
            <div class="input-group">
                <input type="date" id="input-date-from" class="form-control theme-input" value="{{ date('Y-01-01') }}">
                <input type="date" id="input-date-to" class="form-control theme-input" value="{{ date('Y-m-d') }}">
            </div>
        </div>

        <!-- Filter Set 5: Category Selector (For Report 3) -->
        <div class="col-md-3 filter-field d-none" id="field-category">
            <label class="theme-label">Training Category</label>
            <select id="select-category" class="form-control theme-input">
                <option value="ALL">ALL CATEGORIES</option>
                <option value="OJT">OJT (On-Job Training)</option>
                <option value="GMP">GMP / Compliance</option>
                <option value="SAFETY">Safety &amp; Health</option>
                <option value="TECHNICAL">Technical / Operational</option>
            </select>
        </div>

        <!-- Filter Set 6: TEE Status Filter (For TEE Records) -->
        <div class="col-md-3 filter-field d-none" id="field-tee-status">
            <label class="theme-label">Evaluation Status</label>
            <select id="select-tee-status" class="form-control theme-input">
                <option value="ALL">ALL STATUSES</option>
                <option value="Evaluated">Evaluated / Completed</option>
                <option value="To Evaluate">Pending Evaluation</option>
                <option value="Overdue">Overdue</option>
            </select>
        </div>

        <!-- Filter Set 8: Section Selector (For Report 11) -->
        <div class="col-md-3 filter-field d-none" id="field-sect">
            <label class="theme-label" id="label-sect">Section</label>
            <select id="select-sect" class="form-control theme-input">
                <option value="ALL">-- ALL SECTIONS --</option>
                @if(isset($sections))
                    @foreach($sections as $sec)
                        <option value="{{ trim($sec->CODE) }}">{{ trim($sec->CODE) }}</option>
                    @endforeach
                @endif
            </select>
        </div>

        <div class="col-auto ml-auto hgr1-filter-actions sap-btn-group">
            <button type="button" id="btn-generate-report" class="sap-btn sap-btn-primary">
                <i class="bi bi-play-circle-fill"></i> Generate Report
            </button>
            <button type="button" id="btn-export-csv" class="sap-btn sap-btn-success">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </button>
            <button type="button" id="btn-reset-filters" class="sap-btn sap-btn-primary">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
            </button>
        </div>
    </div>
</div>
