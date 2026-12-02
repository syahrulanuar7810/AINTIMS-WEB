@extends('layouts.app')

@section('title', 'CR-Q - Cleanroom Qualification')

@section('program_code', 'CR-Q')

@section('styles')
<style>
    html, body {
        height: 100vh !important;
        overflow: hidden !important;
    }
    .fixed-nav-padding {
        padding-top: 53px !important; /* Navbar ~50px, leaving exactly 3px gap, matching HG05 */
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    .cleanroom-container {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 53px);
        min-height: 0;
        overflow: hidden;
        padding-left: 0px;
        padding-right: 0px;
    }
    .cleanroom-split-layout {
        display: flex;
        gap: 15px;
        flex-grow: 1;
        min-height: 0;
        height: auto;
        margin-bottom: 5px;
    }
    .cleanroom-list-panel {
        width: 32%;
        min-width: 350px;
        display: flex;
        flex-direction: column;
    }
    .cleanroom-form-panel {
        width: 68%;
        display: flex;
        flex-direction: column;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        overflow: hidden;
    }
    .scroll-container {
        flex-grow: 1;
        overflow-y: auto;
        padding-right: 5px;
    }
    
    /* SAP Style Form Styling - Pure Black background on Dark, White on Light */
    .form-paper-container {
        background-color: #000000;
        border: 1px solid var(--border-color);
        border-radius: 4px;
        padding: 20px;
    }
    [data-theme="light"] .form-paper-container {
        background-color: #ffffff;
    }
    
    /* High-density input styling (Deep Purple/Blue in dark mode) */
    .compact-input {
        background-color: #1a1c2c !important;
        border: 1px solid #475569 !important;
        color: #ffffff !important;
        font-size: 11px !important;
        padding: 2px 6px !important;
        height: 24px !important;
        border-radius: 3px !important;
        width: 100%;
        transition: border-color 0.2s ease;
    }
    .compact-input:focus {
        border-color: #ff9f43 !important;
        box-shadow: 0 0 5px rgba(255, 159, 67, 0.4) !important;
    }
    
    [data-theme="light"] .compact-input {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #000000 !important;
    }
    [data-theme="light"] .compact-input:focus {
        border-color: #047857 !important;
        box-shadow: none !important;
    }
    
    /* Table style matching physical paper */
    .paper-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 15px;
        font-size: 11px !important;
    }
    .paper-table th, .paper-table td {
        border: 1px solid var(--border-color) !important;
        padding: 4px 8px !important;
        vertical-align: middle;
    }
    .paper-table th {
        background-color: rgba(255, 255, 255, 0.05);
        font-weight: 700 !important;
        text-transform: uppercase;
        color: #991b1b;
    }
    [data-theme="light"] .paper-table th {
        background-color: #f1f5f9;
        color: #1e293b;
    }
    
    .paper-table tbody tr:hover {
        background-color: rgba(10, 110, 209, 0.25) !important;
        transition: background-color 0.15s ease;
    }
    
    .section-header-row {
        background-color: rgba(153, 27, 27, 0.1) !important;
        font-weight: 700 !important;
        color: #991b1b !important;
    }
    [data-theme="light"] .section-header-row {
        background-color: #e2e8f0 !important;
        color: #000000 !important;
    }

    /* Tabs custom styling matching Deep Obsidian theme */
    .obsidian-tabs .nav-link {
        background-color: rgba(0, 0, 0, 0.2);
        color: var(--text-muted);
        border: 1px solid var(--border-color);
        border-bottom: none;
        margin-right: 4px;
        font-weight: 700;
        text-transform: uppercase;
        border-radius: 4px 4px 0 0 !important;
        padding: 6px 12px !important;
    }
    .obsidian-tabs .nav-link:hover {
        color: #991b1b !important;
        border-color: var(--border-color);
        background-color: rgba(153, 27, 27, 0.05);
    }
    .obsidian-tabs .nav-link.active {
        background-color: #000000 !important;
        color: #991b1b !important;
        border-color: var(--border-color) var(--border-color) #000000 !important;
        text-shadow: 0 0 10px rgba(153, 27, 27, 0.4);
    }
    [data-theme="light"] .obsidian-tabs .nav-link {
        background-color: #f1f5f9;
        color: #475569;
    }
    [data-theme="light"] .obsidian-tabs .nav-link.active {
        background-color: #ffffff !important;
        color: #047857 !important;
        border-color: var(--border-color) var(--border-color) #ffffff !important;
        text-shadow: none;
    }
    
    /* Stats badge indicator styling */
    .status-panel-glow {
        display: flex;
        gap: 10px;
        margin-bottom: 12px;
    }
    .stat-pill {
        flex: 1;
        padding: 6px 10px;
        border-radius: 4px;
        border: 1px solid var(--border-color);
        background-color: var(--bg-card);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        transition: all 0.3s ease;
    }
    .stat-pill .number {
        font-size: 14px !important;
        font-weight: 700 !important;
        line-height: 1.1;
    }
    .stat-pill .label {
        font-size: 9px !important;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-top: 2px;
    }
    
    .stat-pill-ab { border-left: 3px solid #00d2ff !important; }
    .stat-pill-cd { border-left: 3px solid #16a34a !important; }
    .stat-pill-expiring { border-left: 3px solid #991b1b !important; }
    .stat-pill-expired { border-left: 3px solid #dc2626 !important; }
    
    .stat-pill-ab:hover { box-shadow: 0 0 10px rgba(0, 210, 255, 0.2); }
    .stat-pill-cd:hover { box-shadow: 0 0 10px rgba(22, 163, 74, 0.2); }
    .stat-pill-expiring:hover { box-shadow: 0 0 10px rgba(153, 27, 27, 0.2); }
    .stat-pill-expired:hover { box-shadow: 0 0 10px rgba(220, 38, 38, 0.2); }
    
    .badge-sync-success {
        background-color: #15803d !important;
        color: #ffffff !important;
        border: 1px solid #16a34a !important;
        font-size: 10px !important;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase;
        box-shadow: 0 0 10px rgba(22, 163, 74, 0.3);
    }
    
    .row-synced {
        background-color: rgba(34, 197, 94, 0.05) !important;
    }
    [data-theme="light"] .row-synced {
        background-color: #f0fdf4 !important;
    }

    /* Larger Department Badges */
    .badge-dept {
        font-size: 10px !important;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-weight: 700 !important;
        margin-top: 4px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        letter-spacing: 0.3px !important;
    }

    /* Red for missing inputs, Green for completed inputs (Doc No, Result, Date) */
    .compact-input.input-missing-red {
        border: 1.5px solid #ef4444 !important;
        background-color: rgba(220, 38, 38, 0.25) !important;
        color: #ffffff !important;
        box-shadow: 0 0 5px rgba(239, 68, 68, 0.4) !important;
    }
    [data-theme="light"] .compact-input.input-missing-red {
        border: 1.5px solid #dc2626 !important;
        background-color: #fee2e2 !important;
        color: #991b1b !important;
    }

    .compact-input.input-complete-green {
        border: 1.5px solid #16a34a !important;
        background-color: rgba(22, 163, 74, 0.25) !important;
        color: #4ade80 !important;
        box-shadow: 0 0 5px rgba(22, 163, 74, 0.3) !important;
    }
    [data-theme="light"] .compact-input.input-complete-green {
        border: 1.5px solid #16a34a !important;
        background-color: #dcfce7 !important;
        color: #15803d !important;
        font-weight: 700 !important;
    }

    /* Doc. No / Ref cell state colors */
    td.doc-cell-red {
        background-color: rgba(220, 38, 38, 0.25) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        border-color: rgba(239, 68, 68, 0.4) !important;
    }
    [data-theme="light"] td.doc-cell-red {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        font-weight: 700 !important;
        border-color: #fca5a5 !important;
    }

    td.doc-cell-green {
        background-color: rgba(22, 163, 74, 0.25) !important;
        color: #4ade80 !important;
        font-weight: 700 !important;
        border-color: rgba(22, 163, 74, 0.4) !important;
    }
    [data-theme="light"] td.doc-cell-green {
        background-color: #dcfce7 !important;
        color: #15803d !important;
        font-weight: 700 !important;
        border-color: #86efac !important;
    }
    
    /* Active vs Expired Status Badge */
    .status-badge {
        font-size: 13px !important;
        font-weight: 800 !important;
        padding: 4px 15px;
        border-radius: 4px;
        text-transform: uppercase;
        display: inline-block;
        letter-spacing: 0.5px;
        line-height: 1;
    }
    .status-active {
        background-color: rgba(22, 163, 74, 0.2) !important;
        color: #16a34a !important;
        border: 1px solid #16a34a !important;
        box-shadow: 0 0 10px rgba(22, 163, 74, 0.3);
    }
    .status-expired {
        background-color: rgba(220, 38, 38, 0.2) !important;
        color: #dc2626 !important;
        border: 1px solid #dc2626 !important;
        box-shadow: 0 0 10px rgba(220, 38, 38, 0.3);
    }
    
    /* Left Panel Employee list items */
    .emp-list-item {
        border-bottom: 1px solid var(--border-color);
        padding: 8px 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .emp-list-item:hover {
        background-color: #004085 !important;
        color: #ffffff !important;
        border-left: 3px solid #004085 !important;
    }
    .emp-list-item:hover .text-muted {
        color: #cbd5e1 !important;
    }
    .emp-list-item.active {
        background-color: var(--table-stripe);
        border-left: 3px solid #991b1b;
    }
    
    /* Document header signatures */
    .sig-box {
        border: 1px solid var(--border-color);
        padding: 8px;
        text-align: center;
        background-color: rgba(255, 255, 255, 0.02);
        border-radius: 4px;
        height: 105px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
</style>
@endsection

@section('content')
<!-- Top Panel / Greeting bar extension -->
@push('greeting_extra')
<span class="badge-sys-pill badge-program-id" style="background-color: #ff9f43 !important; color: #000000 !important; font-weight: 800;">
    <i class="bi bi-shield-check mr-1"></i> PROGRAM: CR-Q
</span>
@endpush

<div class="cleanroom-container">
    <!-- User Profile Details Header -->
    @include('layouts.user_profile_panel', [
        'code' => 'CR-Q',
        'title' => 'CLEANROOM QUALIFICATION MANAGER',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" onclick="initNewQualification()" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" onclick="enableEditMode()" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="submitQualificationForm()" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnPrint" class="sap-btn" onclick="printActiveCertificate()" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <div class="cleanroom-split-layout">
        <!-- LEFT PANEL: STAFF DIRECTORY & SUMMARY -->
        <div class="cleanroom-list-panel">
            <!-- Mini dashboard stats -->
            <div class="status-panel-glow">
                <div class="stat-pill stat-pill-ab">
                    <span class="number text-info" id="stat-ab">{{ $activeAB }}</span>
                    <span class="label">Grade A/B</span>
                </div>
                <div class="stat-pill stat-pill-cd">
                    <span class="number text-success" id="stat-cd">{{ $activeCD }}</span>
                    <span class="label">Grade C/D</span>
                </div>
                <div class="stat-pill stat-pill-expiring">
                    <span class="number text-warning" id="stat-expiring">{{ $expiringSoon }}</span>
                    <span class="label">Expiring</span>
                </div>
                <div class="stat-pill stat-pill-expired">
                    <span class="number text-danger" id="stat-expired">{{ $expired }}</span>
                    <span class="label">Expired</span>
                </div>
            </div>

            <!-- Search Panel -->
            <div class="card shadow-sm mb-2" style="background-color: var(--bg-card); border: 1px solid var(--border-color);">
                <div class="card-header py-1" style="background-color: var(--card-header-bg); border-bottom: 1px solid var(--border-color);">
                    <strong class="text-uppercase" style="font-size: 10px; color: var(--text-body);"><i class="bi bi-funnel-fill mr-1 text-primary"></i> Directory Filter</strong>
                </div>
                <div class="card-body p-2">
                    <input type="text" id="staff-search-input" class="form-control form-control-sm mb-2 text-uppercase" placeholder="SEARCH NAME / EMP NO..." style="font-size: 11px;">
                    <div class="row">
                        <div class="col-6 pr-1">
                            <select id="dept-filter-select" class="form-control form-control-sm text-uppercase" style="font-size: 10px; padding: 2px 4px; height: 26px;">
                                <option value="">ALL DEPT</option>
                                @foreach($employees->pluck('department_code')->unique() as $dept)
                                    @if(!empty(trim($dept)))
                                        <option value="{{ trim($dept) }}">{{ trim($dept) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 pl-1">
                            <select id="status-filter-select" class="form-control form-control-sm text-uppercase" style="font-size: 10px; padding: 2px 4px; height: 26px;">
                                <option value="">ALL STATUS</option>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="EXPIRED">EXPIRED</option>
                                <option value="NO RECORD">NO RECORD</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Employee List Scroll container -->
            <div class="card flex-grow-1 shadow-sm overflow-hidden" style="background-color: var(--bg-card); border: 1px solid var(--border-color);">
                <div class="card-header py-1 d-flex justify-content-between align-items-center" style="background-color: var(--card-header-bg); border-bottom: 1px solid var(--border-color);">
                    <strong class="text-uppercase" style="font-size: 10px; color: var(--text-body);"><i class="bi bi-people-fill mr-1 text-primary"></i> Staff List</strong>
                    <span class="badge badge-secondary count-badge" style="font-size: 10px;">{{ count($employees) }} STAFF</span>
                </div>
                <div class="card-body p-0 scroll-container" id="employee-list-container">
                    <!-- Populated dynamically via JavaScript pagination -->
                </div>
                <!-- Pagination Footer -->
                <div class="card-footer py-1 px-2 d-flex justify-content-between align-items-center" style="background-color: var(--card-header-bg); border-top: 1px solid var(--border-color); font-size: 11px;">
                    <button type="button" class="btn btn-xs sap-btn" id="btn-page-prev" onclick="changePage(-1)" style="min-height: 20px !important; height: 20px !important; padding: 2px 8px !important;" disabled><i class="bi bi-chevron-left"></i></button>
                    <span id="page-indicator" class="font-weight-bold text-muted" style="font-size: 10px;">PAGE 1 OF 1</span>
                    <button type="button" class="btn btn-xs sap-btn" id="btn-page-next" onclick="changePage(1)" style="min-height: 20px !important; height: 20px !important; padding: 2px 8px !important;" disabled><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL: QUALIFICATION MONITOR & ENTRY CHECKLIST -->
        <div class="cleanroom-form-panel">
            <!-- Active Status Summary Banner -->
            <div class="d-flex align-items-center justify-content-between px-3 py-2" style="background-color: var(--card-header-bg); border-bottom: 1px solid var(--border-color); min-height: 42px;">
                <div class="d-flex align-items-center flex-wrap" id="header-status-panel" style="font-size: 11px; color: var(--text-muted);">
                    <span class="font-weight-bold text-uppercase mr-1">CLEANROOM ACCESS :</span>
                    <span id="header-access-status" class="font-weight-bold text-danger">SELECT STAFF MEMBER</span>
                </div>
                <div class="d-flex align-items-center gap-2" id="portal-sync-status-indicator" style="display: none !important;">
                    <span class="badge-sync-success"><i class="bi bi-cloud-check-fill"></i> ainedu.ainmedicare.com.my SYNCED</span>
                </div>
            </div>

            <!-- Scrollable Checklist Form container -->
            <div class="card-body scroll-container p-3">
                <form id="cleanroom-qualification-form" style="display: none;">
                    @csrf
                    <input type="hidden" name="emp_no" id="form-emp-no">
                    <input type="hidden" name="prepared_by" id="form-prepared-by" value="{{ Auth::user()->EmpNo }}">

                    <div class="form-paper-container">
                        <div class="text-center mb-4">
                            <h5 class="font-weight-bold text-uppercase mb-1" style="color: #004085 !important; letter-spacing: 0.5px;">Personnel Qualification to Work in Clean Room</h5>
                            <p class="text-muted mb-0" style="font-size: 10px;">
                                This checklist serves as validation of staff competence to enter cleanrooms at AIN Medicare.
                                <span class="badge badge-info ml-2" style="font-size: 9px; padding: 2px 6px;"><i class="bi bi-info-circle-fill mr-1"></i> Doc No / Result / Date: Red when empty, Green when filled</span>
                            </p>
                        </div>

                        <!-- 1.0 Employee Information Header (Read Only from Profile) -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <table class="table table-bordered table-sm m-0" style="font-size: 10px;">
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="width: 120px; background-color: rgba(255,255,255,0.02);">NAME</td>
                                        <td><strong id="label-emp-name" style="color: var(--text-body) !important;"></strong></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">EMPLOYEE NO</td>
                                        <td id="label-emp-no"></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">DIVISION</td>
                                        <td id="label-emp-div"></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">DEPARTMENT</td>
                                        <td id="label-emp-dept"></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered table-sm m-0" style="font-size: 10px;">
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="width: 120px; background-color: rgba(255,255,255,0.02);">QUALIFY TYPE</td>
                                        <td>
                                            <select name="qualify_type" id="field-qualify-type" class="compact-input">
                                                <option value="QUALIFY">TO QUALIFY</option>
                                                <option value="RE-QUALIFY">TO RE-QUALIFY</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">SECTION</td>
                                        <td id="label-emp-sec"></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">SUB-SECTION</td>
                                        <td id="label-emp-subsec"></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-muted" style="background-color: rgba(255,255,255,0.02);">UNIT</td>
                                        <td id="label-emp-unit"></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- 2.0 Checklist Particulars -->
                        <table class="paper-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align: center;">No.</th>
                                    <th>Description of Particular</th>
                                    <th style="width: 100px;">Doc. No / Ref</th>
                                    <th style="width: 80px; text-align: center;">Grade A/B</th>
                                    <th style="width: 80px; text-align: center;">Grade C/D</th>
                                    <th style="width: 110px; text-align: center;">Result</th>
                                    <th style="width: 100px; text-align: center;">Date</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Section 1.0 -->
                                <tr class="section-header-row">
                                    <td colspan="8">1.0 HYGIENE AND CLEANLINESS</td>
                                </tr>
                                <tr id="row-1_1">
                                    <td style="text-align: center;">1.1</td>
                                    <td>Prosedur Bekerja di Bilik Bersih</td>
                                    <td id="chk-doc-cell-1_1">PO-CR-022</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.1][result]" id="chk-result-1_1" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.1][date]" id="chk-date-1_1" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.1][remarks]" id="chk-remarks-1_1" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_2">
                                    <td style="text-align: center;">1.2</td>
                                    <td>Tatacara Memasuki Bilik Bersih 'Grade C'</td>
                                    <td id="chk-doc-cell-1_2">PO-CR-010</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.2][result]" id="chk-result-1_2" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.2][date]" id="chk-date-1_2" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.2][remarks]" id="chk-remarks-1_2" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_3">
                                    <td style="text-align: center;">1.3</td>
                                    <td>Tatacara Memasuki Bilik Bersih Aseptik Di SVP</td>
                                    <td id="chk-doc-cell-1_3">mO-BBA-036</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #94a3b8;">N/A</td>
                                    <td>
                                        <select name="checklist[1.3][result]" id="chk-result-1_3" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.3][date]" id="chk-date-1_3" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.3][remarks]" id="chk-remarks-1_3" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_4">
                                    <td style="text-align: center;">1.4</td>
                                    <td>Tugas Aseptik Di Bawah Laminar Flow (SVP3)</td>
                                    <td id="chk-doc-cell-1_4">HO-LAF-065</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #94a3b8;">N/A</td>
                                    <td>
                                        <select name="checklist[1.4][result]" id="chk-result-1_4" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.4][date]" id="chk-date-1_4" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.4][remarks]" id="chk-remarks-1_4" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_5">
                                    <td style="text-align: center;">1.5</td>
                                    <td>Tatacara Memasuki Bilik Pengisian (SVP3)</td>
                                    <td id="chk-doc-cell-1_5">HO-BP-044</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #94a3b8;">N/A</td>
                                    <td>
                                        <select name="checklist[1.5][result]" id="chk-result-1_5" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.5][date]" id="chk-date-1_5" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.5][remarks]" id="chk-remarks-1_5" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_6">
                                    <td style="text-align: center;">1.6</td>
                                    <td>Basic Microbiology & Contamination Control</td>
                                    <td id="chk-doc-cell-1_6">AIN-TRN-018</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.6][result]" id="chk-result-1_6" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.6][date]" id="chk-date-1_6" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.6][remarks]" id="chk-remarks-1_6" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_7">
                                    <td style="text-align: center;">1.7</td>
                                    <td>
                                        <div>Aseptic Process Simulation (APS)</div>
                                        <span class="badge badge-dept" style="background-color: #004085 !important; color: #ffffff !important; font-size: 8.5px; padding: 2px 6px; font-weight: 700; border-radius: 3px; display: inline-flex; align-items: center; gap: 3px; margin-top: 2px;">
                                            <i class="bi bi-building"></i> VALIDATION DEPT
                                        </span>
                                    </td>
                                    <td id="chk-doc-cell-1_7">LATEST PROTOCOL</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.7][result]" id="chk-result-1_7" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.7][date]" id="chk-date-1_7" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.7][remarks]" id="chk-remarks-1_7" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_8">
                                    <td style="text-align: center;">1.8</td>
                                    <td>
                                        <div>Procedure for Environmental Monitoring</div>
                                        <span class="badge badge-dept" style="background-color: #7c3aed !important; color: #ffffff !important; font-size: 8.5px; padding: 2px 6px; font-weight: 700; border-radius: 3px; display: inline-flex; align-items: center; gap: 3px; margin-top: 2px;">
                                            <i class="bi bi-building"></i> MICROBIOLOGY LAB DEPT
                                        </span>
                                    </td>
                                    <td id="chk-doc-cell-1_8">QO-ENV-006</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.8][result]" id="chk-result-1_8" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.8][date]" id="chk-date-1_8" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.8][remarks]" id="chk-remarks-1_8" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_9">
                                    <td style="text-align: center;">1.9</td>
                                    <td>
                                        <div>Personnel Gowning Qualification</div>
                                        <span class="badge badge-dept" style="background-color: #7c3aed !important; color: #ffffff !important; font-size: 8.5px; padding: 2px 6px; font-weight: 700; border-radius: 3px; display: inline-flex; align-items: center; gap: 3px; margin-top: 2px;">
                                            <i class="bi bi-building"></i> MICROBIOLOGY LAB DEPT
                                        </span>
                                    </td>
                                    <td id="chk-doc-cell-1_9">QO-PGQ-083</td>
                                    <td style="text-align: center; color: #16a34a;">COMPLIES</td>
                                    <td style="text-align: center; color: #16a34a;">COMPLIES</td>
                                    <td>
                                        <select name="checklist[1.9][result]" id="chk-result-1_9" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="COMPLIES">COMPLIES</option>
                                            <option value="NOT COMPLIES">NOT COMPLIES</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.9][date]" id="chk-date-1_9" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.9][remarks]" id="chk-remarks-1_9" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-1_10">
                                    <td style="text-align: center;">1.10</td>
                                    <td>Medical Check Up</td>
                                    <td id="chk-doc-cell-1_10">YO-RI-001</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[1.10][result]" id="chk-result-1_10" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[1.10][date]" id="chk-date-1_10" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[1.10][remarks]" id="chk-remarks-1_10" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                
                                <!-- Section 2.0 -->
                                <tr class="section-header-row">
                                    <td colspan="8">2.0 JOB QUALIFICATION</td>
                                </tr>
                                <tr id="row-2_1">
                                    <td style="text-align: center;">2.1</td>
                                    <td>As per list of On The Job Training (OJT)</td>
                                    <td><input type="text" name="checklist[2.1][doc_no]" id="chk-doc-2_1" class="compact-input form-field-chk" placeholder="OJT Code No..."></td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[2.1][result]" id="chk-result-2_1" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[2.1][date]" id="chk-date-2_1" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[2.1][remarks]" id="chk-remarks-2_1" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>

                                <!-- Section 3.0 -->
                                <tr class="section-header-row">
                                    <td colspan="8">3.0 POLICY AND GUIDELINES</td>
                                </tr>
                                <tr id="row-3_1">
                                    <td style="text-align: center;">3.1</td>
                                    <td>Induction Training</td>
                                    <td id="chk-doc-cell-3_1">AIN-TRN-018</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[3.1][result]" id="chk-result-3_1" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[3.1][date]" id="chk-date-3_1" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[3.1][remarks]" id="chk-remarks-3_1" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-3_2">
                                    <td style="text-align: center;">3.2</td>
                                    <td>Good Manufacturing Practice & Quality Awareness</td>
                                    <td id="chk-doc-cell-3_2">AIN-TRN-018</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[3.2][result]" id="chk-result-3_2" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[3.2][date]" id="chk-date-3_2" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[3.2][remarks]" id="chk-remarks-3_2" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                                <tr id="row-3_3">
                                    <td style="text-align: center;">3.3</td>
                                    <td>QMS for Medical Device Awareness (ISO13485)</td>
                                    <td id="chk-doc-cell-3_3">AIN-TRN-018</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td style="text-align: center; color: #16a34a;">PASSED</td>
                                    <td>
                                        <select name="checklist[3.3][result]" id="chk-result-3_3" class="compact-input form-field-chk">
                                            <option value="">-- SELECT --</option>
                                            <option value="PASSED">PASSED</option>
                                            <option value="FAILED">FAILED</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </td>
                                    <td><input type="date" name="checklist[3.3][date]" id="chk-date-3_3" class="compact-input form-field-chk"></td>
                                    <td><input type="text" name="checklist[3.3][remarks]" id="chk-remarks-3_3" class="compact-input form-field-chk" placeholder="Remarks..."></td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- 3.0 Conclusion & Grade selection -->
                        <div class="card p-3 mb-3" style="background-color: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-color);">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <label class="font-weight-bold text-uppercase" style="font-size: 11px; color: #991b1b;"><i class="bi bi-award-fill mr-1"></i> Authorisation Conclusion</label>
                                    <p class="text-muted xx-small mb-0">Select the cleanroom grade classification this employee is authorized to enter.</p>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-around">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input form-field-chk" type="radio" name="grade" id="grade-ab" value="A/B">
                                            <label class="form-check-label font-weight-bold" for="grade-ab" style="font-size: 12px; color: var(--text-body) !important;">GRADE A / B</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input form-field-chk" type="radio" name="grade" id="grade-cd" value="C/D">
                                            <label class="form-check-label font-weight-bold" for="grade-cd" style="font-size: 12px; color: var(--text-body) !important;">GRADE C / D</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4.0 Form Dates & Metadata -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="xx-small font-weight-bold text-uppercase text-muted mb-1">Qualification Date</label>
                                    <input type="date" name="qualification_date" id="field-qualification-date" class="form-control form-control-sm compact-input form-field-chk" value="{{ date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="xx-small font-weight-bold text-uppercase text-muted mb-1">Estimated Expiry Date (6 Months Validity)</label>
                                    <input type="text" id="field-expiry-date-readonly" class="form-control form-control-sm compact-input" readonly placeholder="Auto-calculated...">
                                </div>
                            </div>
                        </div>

                        <!-- 5.0 Approval sign-off logs -->
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <div class="sig-box">
                                    <span class="xx-small font-weight-bold text-muted text-uppercase">Prepared By (Superior)</span>
                                    <div id="sig-prepared-val" class="font-weight-bold text-white small">-</div>
                                    <div id="sig-prepared-date" class="xx-small text-muted">-</div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <div class="sig-box">
                                    <span class="xx-small font-weight-bold text-muted text-uppercase">Verified By Microbiologist</span>
                                    <div class="form-group m-0">
                                        <input type="text" name="verified_by_microbiologist" id="field-verified-micro" class="compact-input form-field-chk" placeholder="Emp No...">
                                    </div>
                                    <div class="xx-small text-muted">Plant Microbiologist Approval</div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <div class="sig-box">
                                    <span class="xx-small font-weight-bold text-muted text-uppercase">Acknowledged By Admin/HR</span>
                                    <div class="form-group m-0">
                                        <input type="text" name="acknowledged_by_hr" id="field-ack-hr" class="compact-input form-field-chk" placeholder="Emp No...">
                                    </div>
                                    <div class="xx-small text-muted">Admin & Human Resource Division</div>
                                </div>
                            </div>
                        </div>

                    </div>
                </form>

                <!-- History Log Table -->
                <div id="qualification-history-card" class="card shadow-sm mt-3" style="display: none; background-color: var(--bg-card); border: 1px solid var(--border-color);">
                    <div class="card-header py-1" style="background-color: var(--card-header-bg); border-bottom: 1px solid var(--border-color);">
                        <strong class="text-uppercase" style="font-size: 10px; color: var(--text-body);"><i class="bi bi-clock-history mr-1 text-primary"></i> Qualification Audit History</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped m-0" style="font-size: 10.5px;">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Expiry</th>
                                        <th>Grade</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Certified By</th>
                                        <th class="text-center">Certificate</th>
                                    </tr>
                                </thead>
                                <tbody id="history-table-body">
                                    <!-- Populated dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let selectedEmpNo = null;
    let isEditMode = false;
    let activeQualificationId = null;

    const allEmployees = @json($employees);
    let filteredEmployees = [...allEmployees];
    let currentPage = 1;
    const pageSize = 10;

    // Overlay transition background blur
    const originalStartProcessing = window.startProcessing;
    const originalStopProcessing = window.stopProcessing;

    window.startProcessing = function(title, message) {
        if (typeof originalStartProcessing === 'function') {
            originalStartProcessing(title, message);
        }
        $('.cleanroom-split-layout').css({
            'filter': 'blur(3px)',
            'transition': 'filter 0.3s ease'
        });
    };

    window.stopProcessing = function() {
        if (typeof originalStopProcessing === 'function') {
            originalStopProcessing();
        }
        $('.cleanroom-split-layout').css('filter', 'none');
    };

    $(document).ready(function() {
        // Initialize list
        filterEmployeeList();

        // Staff lookup search typing keyup
        $('#staff-search-input').on('keyup', function() {
            filterEmployeeList();
        });

        // Department filter change
        $('#dept-filter-select').on('change', function() {
            filterEmployeeList();
        });

        // Status filter change
        $('#status-filter-select').on('change', function() {
            filterEmployeeList();
        });

        // Trigger dynamic auto-calculation of expiry date when qualification date is changed
        $('#field-qualification-date').on('change', function() {
            updateExpiryDatePreview();
        });

        // Trigger dynamic re-validation of column highlight when Date, Result, or Doc No changes
        $(document).on('change input', '.form-field-chk, #chk-doc-2_1', function() {
            validateChecklistRows();
        });
    });

    function filterEmployeeList() {
        const query = $('#staff-search-input').val().trim().toUpperCase();
        const dept = $('#dept-filter-select').val();
        const status = $('#status-filter-select').val();

        filteredEmployees = allEmployees.filter(emp => {
            const matchesQuery = query === '' || 
                (emp.name && emp.name.toUpperCase().includes(query)) || 
                (emp.emp_no && emp.emp_no.toUpperCase().includes(query));
            const matchesDept = dept === '' || trimString(emp.department_code) === dept;
            const matchesStatus = status === '' || emp.qualification_status === status;

            return matchesQuery && matchesDept && matchesStatus;
        });

        currentPage = 1;
        renderEmployeeList();
    }

    function trimString(str) {
        return str ? str.toString().trim() : '';
    }

    function renderEmployeeList() {
        const container = $('#employee-list-container');
        container.empty();

        const totalItems = filteredEmployees.length;
        $('.count-badge').text(`${totalItems} STAFF`);

        const totalPages = Math.ceil(totalItems / pageSize) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const start = (currentPage - 1) * pageSize;
        const end = Math.min(start + pageSize, totalItems);

        const pageItems = filteredEmployees.slice(start, end);

        if (pageItems.length === 0) {
            container.html('<div class="p-3 text-center text-muted">NO STAFF MEMBERS MATCH FILTERS</div>');
        } else {
            pageItems.forEach(emp => {
                const empNo = trimString(emp.emp_no);
                const dept = trimString(emp.department_code);
                const name = trimString(emp.name);
                const status = emp.qualification_status || 'NO RECORD';
                const grade = emp.qualification_grade || '';

                let badgeClass = 'badge-danger';
                if (status === 'ACTIVE') {
                    badgeClass = 'badge-success';
                }

                const isActiveItem = selectedEmpNo === empNo ? 'active' : '';

                const itemHtml = `
                    <div class="emp-list-item ${isActiveItem}" data-empno="${empNo}" onclick="selectEmployee('${empNo}')">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong style="font-size: 11px; color: var(--text-body);">${name}</strong>
                                <div class="text-muted" style="font-size: 10px;">EMP NO: ${empNo} | DEPT: ${dept}</div>
                            </div>
                            <span class="badge ${badgeClass}" style="font-size: 9px;">${status} ${grade ? ' - ' + grade : ''}</span>
                        </div>
                    </div>
                `;
                container.append(itemHtml);
            });
        }

        // Update indicators
        $('#page-indicator').text(`PAGE ${currentPage} OF ${totalPages}`);
        $('#btn-page-prev').prop('disabled', currentPage === 1);
        $('#btn-page-next').prop('disabled', currentPage === totalPages);
    }

    function changePage(direction) {
        currentPage += direction;
        renderEmployeeList();
    }

    function formatMalaysiaDate(dateStr) {
        if (!dateStr) return 'N/A';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const day = String(d.getDate()).padStart(2, '0');
        const months = ["JANUARY", "FEBRUARY", "MARCH", "APRIL", "MAY", "JUNE", "JULY", "AUGUST", "SEPTEMBER", "OCTOBER", "NOVEMBER", "DECEMBER"];
        const month = months[d.getMonth()];
        const year = d.getFullYear();
        return `${day} ${month}, ${year}`;
    }

    function updateExpiryDatePreview() {
        const dateVal = $('#field-qualification-date').val();
        if (dateVal) {
            const d = new Date(dateVal);
            d.setMonth(d.getMonth() + 6);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            $('#field-expiry-date-readonly').val(`${y}-${m}-${day}`);
        }
    }

    function validateChecklistRows() {
        const keys = ['1.1', '1.2', '1.3', '1.4', '1.5', '1.6', '1.7', '1.8', '1.9', '1.10', '2.1', '3.1', '3.2', '3.3'];
        keys.forEach(k => {
            const normalizedKey = k.replace('.', '_');
            const $resultInput = $(`#chk-result-${normalizedKey}`);
            const $dateInput = $(`#chk-date-${normalizedKey}`);
            const resultVal = $resultInput.val() ? $resultInput.val().trim().toUpperCase() : '';
            const dateVal = $dateInput.val() ? $dateInput.val().trim() : '';

            const isPassed = (resultVal === 'PASSED' || resultVal === 'COMPLIES' || resultVal === 'N/A');
            const isFailed = (resultVal === 'FAILED' || resultVal === 'NOT COMPLIES');

            // 1. Result input highlighting
            if (!resultVal || isFailed) {
                $resultInput.addClass('input-missing-red').removeClass('input-complete-green');
            } else if (isPassed) {
                $resultInput.removeClass('input-missing-red').addClass('input-complete-green');
            }

            // 2. Date input highlighting
            if (!dateVal || isFailed) {
                $dateInput.addClass('input-missing-red').removeClass('input-complete-green');
            } else if (isPassed && dateVal) {
                $dateInput.removeClass('input-missing-red').addClass('input-complete-green');
            }

            // 3. Doc. No / Ref column highlighting (Red on empty/fail, Green on pass)
            if (k === '2.1') {
                const $docInput = $('#chk-doc-2_1');
                const docVal = $docInput.val() ? $docInput.val().trim() : '';
                if (!docVal || !resultVal || isFailed) {
                    $docInput.addClass('input-missing-red').removeClass('input-complete-green');
                } else if (docVal && isPassed) {
                    $docInput.removeClass('input-missing-red').addClass('input-complete-green');
                }
            } else {
                const $docCell = $(`#chk-doc-cell-${normalizedKey}`);
                if (!resultVal || isFailed) {
                    $docCell.addClass('doc-cell-red').removeClass('doc-cell-green');
                } else if (isPassed) {
                    $docCell.removeClass('doc-cell-red').addClass('doc-cell-green');
                }
            }
        });
    }

    function selectEmployee(empNo) {
        selectedEmpNo = empNo;
        $('.emp-list-item').removeClass('active');
        $(`.emp-list-item[data-empno="${empNo}"]`).addClass('active');

        // Loading animation overlay
        window.startProcessing('LOADING DATA...', 'Fetching training records and qualification status...');

        $.ajax({
            url: `/api/cleanroom/employee/${empNo}`,
            method: 'GET',
            success: function(response) {
                window.stopProcessing();
                if (response.success) {
                    populateEmployeeData(response);
                } else {
                    showAlert('danger', 'Error', response.message || 'Failed to load employee details.');
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                showAlert('danger', 'Error', 'Failed to retrieve details from server.');
            }
        });
    }

    function populateEmployeeData(data) {
        const emp = data.employee;
        const activeQual = data.active_qualification;
        const history = data.history;
        const syncedData = data.portal_sync;

        // 1. Fill Profile Headers
        $('#form-emp-no').val(emp.emp_no);
        $('#label-emp-name').text(emp.name);
        $('#label-emp-no').text(emp.emp_no);
        $('#label-emp-div').text(emp.division);
        $('#label-emp-dept').text(emp.department);
        $('#label-emp-sec').text(emp.section);
        $('#label-emp-subsec').text(emp.subsection || '-');
        $('#label-emp-unit').text(emp.unit || '-');

        // Reset form classes and fields
        $('#cleanroom-qualification-form').show();
        $('.paper-table tbody tr').removeClass('row-synced');
        $('#portal-sync-status-indicator').hide();

        // Prepare Default or Synced checklist fields
        let checklistSource = syncedData;
        let activeRecordFound = false;

        if (activeQual) {
            activeRecordFound = true;
            activeQualificationId = activeQual.id;
            checklistSource = activeQual.checklist_data;
            $('#field-qualify-type').val(activeQual.qualify_type);
            $('#field-qualification-date').val(activeQual.qualification_date.split('T')[0]);
            $('#field-expiry-date-readonly').val(activeQual.expiry_date.split('T')[0]);
            
            // Signature logs
            $('#sig-prepared-val').text(activeQual.prepared_by || '-');
            $('#sig-prepared-date').text(activeQual.created_at ? activeQual.created_at.split('T')[0] : '-');
            $('#field-verified-micro').val(activeQual.verified_by_microbiologist);
            $('#field-ack-hr').val(activeQual.acknowledged_by_hr);

            // Grade radio buttons
            if (activeQual.grade === 'A/B') {
                $('#grade-ab').prop('checked', true);
            } else if (activeQual.grade === 'C/D') {
                $('#grade-cd').prop('checked', true);
            }

            // Status and Date formatting in Malaysia settings
            const expiryStr = activeQual.expiry_date.split('T')[0];
            const formattedExpiry = formatMalaysiaDate(expiryStr);
            const expiry = new Date(expiryStr);
            const today = new Date();
            today.setHours(0,0,0,0);
            
            if (expiry >= today) {
                const diffTime = Math.abs(expiry - today);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                $('#header-access-status').html(`
                    <span class="badge" style="background-color: #15803d !important; color: #ffffff !important; font-size: 10px; padding: 3px 8px; font-weight: 700; vertical-align: middle; border-radius: 4px;">ACTIVE GRADE ${activeQual.grade}</span>
                    <span class="text-muted mx-1">|</span>
                    <span class="text-muted">EXPIRATION IN : <strong style="color: var(--text-body) !important;">${formattedExpiry}</strong></span>
                    <span class="text-muted mx-1">|</span>
                    <span class="badge badge-danger ml-1" style="font-size: 10px; padding: 2px 6px; vertical-align: middle;">EXPIRES IN ${diffDays} DAYS</span>
                `);
            } else {
                $('#header-access-status').html(`
                    <span class="text-danger font-weight-bold">EXPIRED (GRADE ${activeQual.grade})</span>
                    <span class="text-muted mx-1">|</span>
                    <span class="text-muted">EXPIRATION IN : <strong style="color: var(--text-body) !important;">${formattedExpiry}</strong></span>
                    <span class="text-muted mx-1">|</span>
                    <span class="badge badge-danger ml-1" style="font-size: 10px; padding: 2px 6px; vertical-align: middle;">RETRAINING REQUIRED</span>
                `);
            }
        } else {
            // No active record, pre-fill with sync
            activeQualificationId = null;
            $('#field-qualify-type').val('QUALIFY');
            $('#field-qualification-date').val(new Date().toISOString().split('T')[0]);
            updateExpiryDatePreview();
            
            // Reset Signature logs
            $('#sig-prepared-val').text('{{ Auth::user()->EmpNo }}');
            $('#sig-prepared-date').text(new Date().toISOString().split('T')[0]);
            $('#field-verified-micro').val('');
            $('#field-ack-hr').val('');
            $('input[name="grade"]').prop('checked', false);

            $('#header-access-status').html(`
                <span class="text-danger font-weight-bold">NOT QUALIFIED (NO RECORD)</span>
            `);

            // Count how many items synced from portal
            let syncCount = 0;
            Object.keys(syncedData).forEach(k => {
                if (syncedData[k] && syncedData[k].sync) {
                    syncCount++;
                }
            });

            if (syncCount > 0) {
                $('#portal-sync-status-indicator').show();
            }
        }

        // Fill in details of the checklist rows
        Object.keys(checklistSource).forEach(k => {
            const normalizedKey = k.replace('.', '_');
            const dataItem = checklistSource[k];

            if (k === '2.1') {
                $('#chk-doc-2_1').val(dataItem.doc_no || '');
            }

            $(`#chk-result-${normalizedKey}`).val(dataItem.result || '');
            $(`#chk-date-${normalizedKey}`).val(dataItem.date ? dataItem.date.split('T')[0] : '');
            $(`#chk-remarks-${normalizedKey}`).val(dataItem.remarks || '');

            // Highlight rows that are auto-synced
            if (dataItem.sync) {
                $(`#row-${normalizedKey}`).addClass('row-synced');
            }
        });

        // Highlight checklist rows missing Date or Result in Red
        validateChecklistRows();

        // Fill history log
        $('#qualification-history-card').show();
        let historyHtml = '';
        if (history && history.length > 0) {
            history.forEach(h => {
                const isCurrentActive = h.status === 'ACTIVE' && new Date(h.expiry_date) >= new Date();
                const statusLabel = isCurrentActive ? 
                    '<span class="badge badge-success">ACTIVE</span>' : 
                    '<span class="badge badge-danger">EXPIRED</span>';

                historyHtml += `
                    <tr>
                        <td>${h.qualification_date.split('T')[0]}</td>
                        <td>${h.expiry_date.split('T')[0]}</td>
                        <td><strong>${h.grade}</strong></td>
                        <td>${h.qualify_type}</td>
                        <td>${statusLabel}</td>
                        <td>${h.prepared_by}</td>
                        <td class="text-center">
                            <a href="{{ url('/cleanroom/qualification') }}/${h.id}/print" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2"><i class="bi bi-printer"></i> Print</a>
                        </td>
                    </tr>
                `;
            });
        } else {
            historyHtml = '<tr><td colspan="7" class="text-center text-muted">NO PREVIOUS QUALIFICATION AUDITS FOUND</td></tr>';
        }
        $('#history-table-body').html(historyHtml);

        // Access controls for Form Fields
        // GAMP 5 rule: Coordinators (TND) can edit. Others are read-only.
        const userLevel = parseInt($('html').data('level')) || 1;
        
        if (userLevel >= 4) {
            $('#btnNew').prop('disabled', false);
            if (activeRecordFound) {
                // If there is an active record, lock form fields until "Edit" is clicked
                lockFormFields(true);
                $('#btnEdit').prop('disabled', false);
                $('#btnSave').prop('disabled', true);
            } else {
                // No active record, unlock fields for data entry
                lockFormFields(false);
                $('#btnEdit').prop('disabled', true);
                $('#btnSave').prop('disabled', false);
            }
        } else {
            lockFormFields(true);
            $('#btnNew').prop('disabled', true);
            $('#btnEdit').prop('disabled', true);
            $('#btnSave').prop('disabled', true);
        }

        if (activeRecordFound) {
            $('#btnPrint').prop('disabled', false);
        } else {
            $('#btnPrint').prop('disabled', true);
        }
    }

    function lockFormFields(lock) {
        $('.form-field-chk').prop('disabled', lock);
        $('#field-qualify-type').prop('disabled', lock);
        $('#field-qualification-date').prop('disabled', lock);
        $('#field-verified-micro').prop('disabled', lock);
        $('#field-ack-hr').prop('disabled', lock);
        isEditMode = !lock;
    }

    function initNewQualification() {
        lockFormFields(false);
        activeQualificationId = null;
        $('#field-qualify-type').val('QUALIFY');
        $('#field-qualification-date').val(new Date().toISOString().split('T')[0]);
        updateExpiryDatePreview();
        
        // Reset signature displays
        $('#sig-prepared-val').text('{{ Auth::user()->EmpNo }}');
        $('#sig-prepared-date').text(new Date().toISOString().split('T')[0]);
        $('#field-verified-micro').val('');
        $('#field-ack-hr').val('');
        $('input[name="grade"]').prop('checked', false);

        // Reset checklists
        $('.form-field-chk').val('');
        $('#chk-doc-2_1').val('');

        // Highlight checklist rows missing Date or Result in Red
        validateChecklistRows();

        $('#btnSave').prop('disabled', false);
        $('#btnEdit').prop('disabled', true);
        $('#btnPrint').prop('disabled', true);
        
        showAlert('info', 'New Qualification Form', 'Please complete the form and save with Electronic Signature.');
    }

    function enableEditMode() {
        lockFormFields(false);
        $('#btnSave').prop('disabled', false);
        $('#btnEdit').prop('disabled', true);
        showAlert('warning', 'Edit Mode Enabled', 'Checklist forms are unlocked. Re-verification via E-Sign is required to save.');
    }

    function printActiveCertificate() {
        if (activeQualificationId) {
            window.open(`/cleanroom/qualification/${activeQualificationId}/print`, '_blank');
        }
    }

    function submitQualificationForm() {
        // Form validations
        const gradeSelected = $('input[name="grade"]:checked').val();
        if (!gradeSelected) {
            showAlert('danger', 'Validation Error', 'Please select authorization Grade A/B or C/D.');
            return;
        }

        const microNo = $('#field-verified-micro').val().trim();
        if (!microNo) {
            showAlert('danger', 'Validation Error', 'Please enter Plant Microbiologist Employee ID for verification.');
            return;
        }

        // GAMP 5: Trigger Electronic Signature modal authentication
        showESign('Cleanroom Qualification Approval', function() {
            // E-Sign Success, submit form
            window.startProcessing('SAVING QUALIFICATION...', 'Recording credentials and calculating 6-month validity...');

            // Gather checklist data
            const checklist = {};
            const keys = ['1.1', '1.2', '1.3', '1.4', '1.5', '1.6', '1.7', '1.8', '1.9', '1.10', '2.1', '3.1', '3.2', '3.3'];
            
            keys.forEach(k => {
                const normalized = k.replace('.', '_');
                checklist[k] = {
                    result: $(`#chk-result-${normalized}`).val(),
                    date: $(`#chk-date-${normalized}`).val(),
                    remarks: $(`#chk-remarks-${normalized}`).val(),
                    sync: $(`#row-${normalized}`).hasClass('row-synced')
                };

                if (k === '2.1') {
                    checklist[k].doc_no = $('#chk-doc-2_1').val();
                }
            });

            const data = {
                _token: '{{ csrf_token() }}',
                emp_no: $('#form-emp-no').val(),
                qualify_type: $('#field-qualify-type').val(),
                grade: gradeSelected,
                qualification_date: $('#field-qualification-date').val(),
                verified_by_microbiologist: microNo,
                acknowledged_by_hr: $('#field-ack-hr').val(),
                checklist_data: checklist,
                esign_password: $('#esign-password').val() // password captured during e-sign validation
            };

            $.ajax({
                url: '{{ route("cleanroom.qualification.store") }}',
                method: 'POST',
                data: data,
                success: function(response) {
                    window.stopProcessing();
                    if (response.success) {
                        showSuccessCard('SUCCESS', response.message);
                        
                        // Update local cache status and grade
                        const localEmpIdx = allEmployees.findIndex(e => trimString(e.emp_no) === trimString(data.emp_no));
                        if (localEmpIdx !== -1) {
                            allEmployees[localEmpIdx].qualification_status = 'ACTIVE';
                            allEmployees[localEmpIdx].qualification_grade = data.grade;
                            filterEmployeeList();
                        }

                        // Update lists and refresh
                        refreshQualificationStats();
                        selectEmployee(data.emp_no);
                    } else {
                        showAlert('danger', 'Error', response.message);
                    }
                },
                error: function(xhr) {
                    window.stopProcessing();
                    showAlert('danger', 'Error', xhr.responseJSON?.message || 'Database error occurred while saving.');
                }
            });
        });
    }

    function refreshQualificationStats() {
        // Run a small query to fetch updated counts of qualifications for top cards
        $.ajax({
            url: '{{ route("cleanroom.qualification.index") }}',
            method: 'GET',
            success: function(html) {
                // Parse stats count from returned page HTML
                const $doc = $(html);
                $('#stat-ab').text($doc.find('#stat-ab').text());
                $('#stat-cd').text($doc.find('#stat-cd').text());
                $('#stat-expiring').text($doc.find('#stat-expiring').text());
                $('#stat-expired').text($doc.find('#stat-expired').text());
            }
        });
    }
</script>
@endsection
