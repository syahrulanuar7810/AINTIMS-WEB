<!-- Card 2.2: Participants Frame (Symmetrical 3-Row Aligned Grid) -->
<div class="frame-box" style="flex: 0 0 auto; position: relative !important; z-index: 1040 !important; overflow: visible !important; padding: 6px 10px 5px 10px; margin-top: 4px;">
    <span class="frame-legend"><i class="bi bi-person-bounding-box mr-1"></i> Participants :</span>
    
    <div style="display: grid; grid-template-columns: 1.35fr 1.15fr 0.85fr 0.75fr; gap: 4px 12px; width: 100%;">
        
        <!-- ================= ROW 1 ================= -->
        <!-- Col 1: Emp. No-Name -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Emp. No-Name :</label>
            <div class="input-group input-group-sm flex-grow-1 position-relative">
                <input type="text" id="cboEmpNo" name="EmpNo" class="form-control theme-input input-pure-yellow font-weight-bold" placeholder="EMP NO..." autocomplete="off" style="width: 75px; max-width: 85px; flex-shrink: 0;" title="Type Employee No or Name to Auto-Search">
                <div class="input-group-append">
                    <button type="button" class="btn btn-sm btn-outline-dark px-1 py-0" onclick="openEmployeeSearch()" title="Browse Directory" style="height: 25px;"><i class="bi bi-three-dots"></i></button>
                </div>
                <input type="text" id="txtEmpName" class="form-control theme-input ml-1 font-weight-bold flex-grow-1" placeholder="NAME / SEARCH..." autocomplete="off" value="" style="background-color: #ffffff; color: #0f172a;" title="Type Employee Name or No to Auto-Search">
                <div id="emp-live-search-dropdown" class="emp-autocomplete-dropdown shadow-lg d-none" style="position: absolute; top: calc(100% + 2px); left: 0; min-width: 320px; z-index: 1055;">
                    <div id="emp-live-search-list"></div>
                </div>
            </div>
        </div>

        <!-- Col 2: Grade / Position -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Grade / Pos :</label>
            <div class="d-flex align-items-center flex-grow-1" style="gap: 4px;">
                <input type="text" id="txtGrade" class="form-control theme-input theme-input-readonly text-center font-weight-bold" style="width: 45px; min-width: 45px; flex-shrink: 0;" readonly value="-" title="Grade">
                <input type="text" id="txtPosition" class="form-control theme-input theme-input-readonly flex-grow-1 font-weight-bold" readonly value="-" title="Position / Designation">
            </div>
        </div>

        <!-- Col 3: Employment Status -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Emp Status :</label>
            <input type="text" id="txtEStatus" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="-" title="Employment Status">
        </div>

        <!-- Col 4: Resigned Status -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 72px; min-width: 72px; flex-shrink: 0;">Resigned :</label>
            <input type="text" id="txtResignStatus" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="NO" title="Resigned Status">
        </div>

        <!-- ================= ROW 2 ================= -->
        <!-- Col 1: Division -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Division :</label>
            <input type="text" id="txtDivision" class="form-control theme-input theme-input-readonly flex-grow-1 font-weight-bold" readonly value="-" title="Division">
        </div>

        <!-- Col 2: Section -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Section :</label>
            <input type="text" id="txtSection" class="form-control theme-input theme-input-readonly flex-grow-1 font-weight-bold" readonly value="-" title="Section">
        </div>

        <!-- Col 3: Join Date -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Join Date :</label>
            <input type="text" id="txtJDate" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="-" title="Join Date">
        </div>

        <!-- Col 4: Resigned Date -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 72px; min-width: 72px; flex-shrink: 0;">Resign Date :</label>
            <input type="text" id="txtResignDt" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="-" title="Resigned Date">
        </div>

        <!-- ================= ROW 3 ================= -->
        <!-- Col 1: Department -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Department :</label>
            <input type="text" id="txtDepartment" class="form-control theme-input theme-input-readonly flex-grow-1 font-weight-bold" readonly value="-" title="Department">
        </div>

        <!-- Col 2: Sub-Section -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Sub-Section :</label>
            <input type="text" id="txtSubSection" class="form-control theme-input theme-input-readonly flex-grow-1 font-weight-bold" readonly value="-" title="Sub-Section">
        </div>

        <!-- Col 3: Confirmed Date -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 75px; min-width: 75px; flex-shrink: 0;">Confirmed :</label>
            <input type="text" id="txtConfirmDt" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="-" title="Confirmed Date">
        </div>

        <!-- Col 4: Unit Code -->
        <div class="form-row-dense mb-0">
            <label class="lbl-dense mb-0" style="width: 72px; min-width: 72px; flex-shrink: 0;">Unit Code :</label>
            <input type="text" id="txtUnitCode" class="form-control theme-input theme-input-readonly flex-grow-1 text-center font-weight-bold" readonly value="-" title="Unit Code">
        </div>

    </div>
</div>
