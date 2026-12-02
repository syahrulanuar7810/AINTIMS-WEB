        <!-- COLUMN 1: Session Selector (Left, Width 3/12) -->
        <div class="col-md-3">
            <div class="sap-card">
                <div class="sap-card-header">
                    <h5 class="sap-card-title mb-0"><i class="bi bi-search text-primary"></i> Filter Sessions</h5>
                </div>
                <div class="card-body p-2">
                    <!-- Filters Area (Comfortable Inline Single-Line Label + Input Layout) -->
                    <div class="mb-2 rounded bg-white" style="border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03); padding: 10px 12px !important;">
                        <!-- Row 1: Start Date & End Date -->
                        <div class="row row-tight mb-2">
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 60px; color: #475569;">Start Date:</label>
                                <input type="date" id="filterSDate" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" value="" onchange="performFilter()">
                            </div>
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 54px; color: #475569;">End Date:</label>
                                <input type="date" id="filterEDate" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" value="" onchange="performFilter()">
                            </div>
                        </div>

                        <!-- Row 2: Training Type & Session Status -->
                        <div class="row row-tight mb-2">
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 60px; color: #475569;">Type:</label>
                                <select id="filterType" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" onchange="performFilter()">
                                    <option value="">ALL TYPES</option>
                                    <option value="OJT">OJT</option>
                                    <option value="INTERNAL">INTERNAL</option>
                                    <option value="EXTERNAL">EXTERNAL</option>
                                </select>
                            </div>
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 54px; color: #475569;">Status:</label>
                                <select id="filterStatus" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" onchange="performFilter()">
                                    <option value="">ALL STATUSES</option>
                                    <option value="OPEN">OPEN / ACTIVE</option>
                                    <option value="CLOSED">CLOSED</option>
                                    <option value="CANCEL">CANCEL</option>
                                    <option value="POSTPONED">POSTPONED</option>
                                </select>
                            </div>
                        </div>

                        <!-- Row 3: Divisyen & Section -->
                        <div class="row row-tight mb-2">
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 60px; color: #475569;">Division:</label>
                                <select id="filterDiv" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" onchange="performFilter()">
                                    <option value="">ALL</option>
                                    @foreach($divisions as $d)
                                        <option value="{{ trim($d->CODE) }}">{{ trim($d->CODE) }} - {{ trim($d->CODENAME) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 54px; color: #475569;">Section:</label>
                                <select id="filterSect" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" onchange="performFilter()">
                                    <option value="">ALL</option>
                                    @foreach($sections as $s)
                                        <option value="{{ trim($s->CODE) }}">{{ trim($s->CODE) }} - {{ trim($s->CODENAME) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Row 4: Department -->
                        <div class="row row-tight mb-2">
                            <div class="col-12 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 60px; color: #475569;">Department:</label>
                                <select id="filterDept" class="form-control sap-input py-0 px-1" style="font-size: 10.5px; height: 26px; flex: 1;" onchange="performFilter()">
                                    <option value="">ALL DEPTS</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ trim($dept->CODE) }}">{{ trim($dept->CODE) }} - {{ trim($dept->CODENAME) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Row 5: Search & Filter Button -->
                        <div class="row row-tight">
                            <div class="col-8 d-flex align-items-center" style="gap: 6px;">
                                <label class="sap-label mb-0 text-nowrap font-weight-bold" style="font-size: 10px; min-width: 60px; color: #475569;">Search:</label>
                                <input type="text" id="filterOjtNo" name="filter_ojt_search_no_autofill" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')" class="form-control sap-input dynamic-search-input py-0 px-2" style="font-size: 10.5px; height: 26px; flex: 1;" placeholder="OJT CODE NO. or Title..." onkeydown="if(event.key==='Enter') performFilter()">
                            </div>
                            <div class="col-4">
                                <button class="btn btn-primary btn-sm btn-block font-weight-bold btn-hg07-filter" id="btnFilterSessions" onclick="performFilter()"><i class="bi bi-funnel-fill"></i> Filter</button>
                            </div>
                        </div>
                    </div>

                    <!-- Scrollable Session list group -->
                    <div class="ht07-list-wrapper border rounded" style="border-color: #cbd5e1 !important; margin-bottom: 4px;">
                        <div class="list-group list-group-flush" id="sessionList">
                            <!-- Dynamically loaded -->
                        </div>
                    </div>

                    <!-- Pagination Panel (HG06 standard) -->
                    <div class="p-2 border-top bg-light d-flex align-items-center justify-content-between mb-1" style="font-size: 10px; border-color: #cbd5e1 !important; flex-shrink: 0;">
                        <span id="lblSessionPageSummary" class="font-weight-bold text-muted" style="font-size: 9.5px; text-transform: uppercase;">Showing 1 to 8 sessions</span>
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <ul class="pagination pagination-sm mb-0 justify-content-center" id="sessionPaginationLinks" style="gap: 2px;">
                            </ul>
                            <span id="lblSessionPageBadge" class="badge font-weight-bold text-white px-2" style="font-size: 9px; border-radius: 3px; background-color: #004085 !important;">Page 1 of 1</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
