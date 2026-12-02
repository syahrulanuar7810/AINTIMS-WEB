        <!-- LEFT SIDEBAR: Report Catalog Navigation (Full-Height Card) -->
        <div class="col-xl-3 col-lg-4 hgr1-col-left">
            <div class="hgr1-card">
                <!-- HG05 Gradient Card Header -->
                <div class="sap-card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important;">
                    <h5 class="sap-card-title mb-0"><i class="bi bi-folder2-open" style="color: #38bdf8;"></i> REPORT CATALOG</h5>
                    <span class="badge px-2 py-0.5 text-white font-weight-bold" style="font-size: 9.5px; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); border-radius: 3px;">{{ $canViewGmpMatrix ? 12 : 11 }} REPORTS</span>
                </div>

                <div class="p-2 border-bottom bg-light flex-shrink-0">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0"><i class="bi bi-search text-muted"></i></span>
                        </div>
                        <input type="text" id="report-search-filter" class="form-control border-left-0" placeholder="Filter reports...">
                    </div>
                </div>

                <div id="report-menu-list" class="hgr1-scroll-body">
                    <!-- Category: Individual & Session -->
                    <div class="report-group-title" style="color: #000000 !important; font-weight: 900 !important;">Individual &amp; Session Lists</div>
                    <a href="javascript:void(0)" class="report-nav-item active" data-report="emp_history">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">1. Employee Training History</div>
                            <div class="text-muted small" style="font-size: 10px;">Comprehensive Individual Transcript</div>
                        </div>
                        <span class="report-badge badge-primary">TRANSCRIPT</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="by_topic">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">2. Training by Topic</div>
                            <div class="text-muted small" style="font-size: 10px;">Participant List &amp; Attendance</div>
                        </div>
                        <span class="report-badge badge-info">PARTICIPANTS</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="by_date">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">3. Training by Date Range</div>
                            <div class="text-muted small" style="font-size: 10px;">Periodic Activity Summary</div>
                        </div>
                        <span class="report-badge badge-secondary">PERIODIC</span>
                    </a>

                    <!-- Category: Matrices & Competency -->
                    <div class="report-group-title" style="color: #000000 !important; font-weight: 900 !important;">Matrices &amp; Competency</div>
                    <a href="javascript:void(0)" class="report-nav-item" data-report="ojt_matrix">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">4. OJT Matrix by Department</div>
                            <div class="text-muted small" style="font-size: 10px;">Cross-Tab Competency Grid</div>
                        </div>
                        <span class="report-badge badge-success">CROSS-TAB</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="emp_ojt_matrix">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">5. OJT Matrix by Employee No</div>
                            <div class="text-muted small" style="font-size: 10px;">Individual Competency &amp; OJT Matrix</div>
                        </div>
                        <span class="report-badge badge-success">INDIVIDUAL</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="manpower_matrix">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">6. Manpower vs General Core Matrix</div>
                            <div class="text-muted small" style="font-size: 10px;">Department Core OJT Compliance Grid</div>
                        </div>
                        <span class="report-badge badge-primary">MANPOWER</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="transfer_gap">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">7. Staff Transfer Gap Matrix</div>
                            <div class="text-muted small" style="font-size: 10px;">Target Section Skill Gap Analysis</div>
                        </div>
                        <span class="report-badge badge-warning text-dark">TRANSFER GAP</span>
                    </a>

                    <!-- Category: Evaluations -->
                    <div class="report-group-title" style="color: #000000 !important; font-weight: 900 !important;">Evaluations &amp; Compliance</div>
                    <a href="javascript:void(0)" class="report-nav-item" data-report="tee_records">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">8. Print TEE Observation Records</div>
                            <div class="text-muted small" style="font-size: 10px;">30/90-Day Observation Sheets</div>
                        </div>
                        <span class="report-badge badge-danger">TEE REVIEW</span>
                    </a>

                    <!-- Category: OJT Curriculum & Catalogs -->
                    <div class="report-group-title" style="color: #000000 !important; font-weight: 900 !important;">OJT Curriculum &amp; Catalogs</div>
                    <a href="javascript:void(0)" class="report-nav-item" data-report="ojt_topics_division">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">9. On-Job Training Topics by Division</div>
                            <div class="text-muted small" style="font-size: 10px;">Division Curriculum Catalog</div>
                        </div>
                        <span class="report-badge badge-info">DIVISION</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="ojt_topics_dept">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">10. On-Job Training Topics by Department</div>
                            <div class="text-muted small" style="font-size: 10px;">Department Technical Matrix</div>
                        </div>
                        <span class="report-badge badge-primary">DEPARTMENT</span>
                    </a>

                    <a href="javascript:void(0)" class="report-nav-item" data-report="ojt_topics_sect">
                        <div>
                            <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">11. On-Job Training Topics by Section</div>
                            <div class="text-muted small" style="font-size: 10px;">Section Operational Curriculum</div>
                        </div>
                        <span class="report-badge badge-success">SECTION</span>
                    </a>

                    @if($canViewGmpMatrix)
                        <div class="report-group-title" style="color: #000000 !important; font-weight: 900 !important;">GMP &amp; Audit Compliances</div>
                        <a href="javascript:void(0)" class="report-nav-item" data-report="gmp_qualification_matrix">
                            <div>
                                <div class="font-weight-bold report-nav-title" style="color: #000000 !important; font-weight: 800 !important;">12. GMP Training Qualification Matrix</div>
                                <div class="text-muted small" style="font-size: 10px;">Training &amp; Competency Compliance Grid</div>
                            </div>
                            <span class="report-badge badge-success">GMP MATRIX</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
