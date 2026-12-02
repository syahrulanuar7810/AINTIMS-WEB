@extends('layouts.app')

@php($embedded = request()->boolean('embedded'))

@section('title', 'GMP Training Qualification Matrix')

@section('styles')
<style>
    /* Force Light Mode style rules */
    body {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    .matrix-container {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05) !important;
    }

    .theme-label { 
        color: #475569 !important; 
        font-weight: 700; 
        text-transform: uppercase; 
        font-size: 0.7rem; 
        letter-spacing: 0.5px; 
    }
    
    .theme-input { 
        background-color: #ffffff !important; 
        color: #0f172a !important; 
        border: 1px solid #cbd5e1 !important; 
        height: 40px;
        font-size: 11px;
    }
    
    .theme-input:focus {
        border-color: #ff9f43 !important;
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.2) !important;
    }

    .matrix-wrapper {
        position: relative;
        max-height: 600px;
        overflow: auto;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px;
        background-color: #ffffff !important;
        margin-top: 15px;
    }

    .matrix-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        margin-bottom: 0;
    }

    .matrix-table th, .matrix-table td {
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0 !important;
        border-right: 1px solid #e2e8f0 !important;
        white-space: nowrap;
        text-align: center;
        vertical-align: middle;
        font-size: 11px;
        color: #1e293b !important;
    }

    /* Sticky Top Row (Headers) */
    .matrix-table thead th {
        position: sticky;
        top: 0;
        background-color: #f8fafc !important;
        z-index: 10;
        border-bottom: 2px solid #cbd5e1 !important;
        color: #0f172a !important;
        font-weight: 800;
    }

    /* Sticky First Column (Employee Name / Details) */
    .matrix-table td.sticky-col, .matrix-table th.sticky-col {
        position: sticky;
        left: 0;
        background-color: #f8fafc !important;
        z-index: 5;
        border-right: 2px solid #cbd5e1 !important;
        text-align: left;
        font-weight: 700;
        color: #0f172a !important;
    }

    /* Sticky Top-Left Cell */
    .matrix-table th.sticky-col {
        z-index: 15;
        background-color: #f1f5f9 !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }

    /* Table row mouse hover selection (HG08 Standard) */
    .matrix-table tbody tr:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    .matrix-table tbody tr:hover td.sticky-col {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    .matrix-table tbody tr:hover td .text-muted-row {
        color: #004085 !important;
    }

    /* Status badges & dots */
    .cell-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .cell-badge:hover {
        transform: scale(1.2);
    }

    .badge-qualified {
        background-color: rgba(34, 197, 94, 0.1);
        border: 1.5px solid #22c55e;
        color: #15803d;
        box-shadow: 0 0 6px rgba(34, 197, 94, 0.2);
    }
    .badge-evaluated {
        background-color: rgba(234, 179, 8, 0.1);
        border: 1.5px solid #eab308;
        color: #a16207;
        box-shadow: 0 0 6px rgba(234, 179, 8, 0.2);
    }
    .badge-pending {
        background-color: rgba(0, 64, 133, 0.1);
        border: 1.5px solid #004085;
        color: #004085;
        box-shadow: 0 0 6px rgba(0, 64, 133, 0.2);
    }
    .badge-overdue {
        background-color: rgba(239, 68, 68, 0.1);
        border: 1.5px solid #ef4444;
        color: #b91c1c;
        box-shadow: 0 0 6px rgba(239, 68, 68, 0.2);
    }
    .badge-na {
        color: #94a3b8;
        border: 1.5px dashed #cbd5e1;
        cursor: default;
    }
    .badge-na:hover {
        transform: none;
    }

    .legend-box {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        background: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        padding: 10px 15px;
        border-radius: 6px;
        margin-top: 15px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 600;
        color: #334155 !important;
    }

    /* Force Light Mode on integrated Panel Headers */
    .sap-panel-container {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05) !important;
    }
    .sap-panel-title {
        color: #0f172a !important;
    }
    .sap-panel-header {
        border-bottom: 2.5px solid #ff9f43 !important;
        background-color: #f8fafc !important;
    }

    /* Print styling overrides */
    @media print {
        body {
            background: #ffffff !important;
            color: #000000 !important;
        }
        .matrix-container, .matrix-wrapper {
            background: #ffffff !important;
            border: none !important;
            box-shadow: none !important;
        }
        .matrix-table th, .matrix-table td {
            border: 1px solid #000000 !important;
            color: #000000 !important;
            background: #ffffff !important;
        }
        .matrix-table thead th, .matrix-table td.sticky-col {
            background-color: #f1f5f9 !important;
            color: #000000 !important;
            position: static !important;
        }
        .legend-box, #btn-print-matrix, .search-container {
            display: none !important;
        }
    }
    .fixed-nav-padding {
        padding-top: 60px !important;
    }

    @if($embedded)
    nav.navbar {
        display: none !important;
    }
    .fixed-nav-padding {
        padding: 0 !important;
    }
    .matrix-container {
        margin-bottom: 0;
    }
    @media print {
        .matrix-embedded-actions {
            display: none !important;
        }
    }
    @endif

    /* Executive SAP Action Button Styling (HG12 Standard - matching Export CSV) */
    html body .sap-btn,
    html body #btn-generate-matrix {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        padding: 6px 18px !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
        height: 40px !important;
        line-height: 1 !important;
        cursor: pointer !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1) !important;
    }

    html body .sap-btn i,
    html body #btn-generate-matrix i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
        font-size: 13px !important;
    }

    /* On Mouse Hover: Hollow, Dark Blue Border, Dark Blue Text, Soft Glow Shadow */
    html body .sap-btn:hover:not(:disabled),
    html body #btn-generate-matrix:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        text-decoration: none !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }

    html body .sap-btn:hover:not(:disabled) i,
    html body #btn-generate-matrix:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Close / Danger button styling override */
    html body .sap-btn-danger {
        background-color: #dc2626 !important;
        border-color: #dc2626 !important;
        color: #ffffff !important;
    }

    html body .sap-btn-danger:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #dc2626 !important;
        color: #dc2626 !important;
        box-shadow: 0 0 10px rgba(220, 38, 38, 0.35) !important;
    }

    html body .sap-btn-danger:hover:not(:disabled) i {
        color: #dc2626 !important;
    }
</style>
@endsection

@section('content')
<div class="row justify-content-center" style="margin-top: 0px !important;">
    <div class="col-xl-12">
        
        @if(!$embedded)
        @include('layouts.user_profile_panel', [
            'code' => 'HG12',
            'title' => 'GMP Training Qualification Matrix (Competency Grid)',
            'buttons' => '
                <button type="button" id="btn-export-csv" class="sap-btn"><i class="bi bi-file-earmark-spreadsheet"></i> Export CSV</button>
                <button type="button" id="btn-print-matrix" class="sap-btn"><i class="bi bi-printer"></i> Print / PDF</button>
                <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])
        @endif

        <!-- Filters Section -->
        <div class="matrix-container">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
                <h6 class="text-dark font-weight-bold mb-0 d-flex align-items-center">
                    <i class="bi bi-funnel-fill mr-2 text-warning"></i> Report Configuration &amp; Filter Parameters
                </h6>
                @if($embedded)
                    <div class="matrix-embedded-actions d-flex flex-wrap" style="gap: 6px;">
                        <button type="button" id="btn-export-csv" class="sap-btn"><i class="bi bi-file-earmark-spreadsheet"></i> Export CSV</button>
                        <button type="button" id="btn-print-matrix" class="sap-btn"><i class="bi bi-printer"></i> Print / PDF</button>
                    </div>
                @endif
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <label class="theme-label">Division / Dept / Section *</label>
                    <select id="filter-dept" class="form-control theme-input">
                        <option value="">-- Select Division, Department, or Section --</option>
                        @foreach($hierarchy as $div)
                            <optgroup label="📂 {{ $div['code'] }} — {{ $div['name'] }} ({{ $div['total_staff'] }} staff)">
                                <option value="DIV:{{ $div['code'] }}">👉 ALL {{ $div['code'] }} (Entire Division — {{ $div['total_staff'] }} staff)</option>
                                @foreach($div['departments'] as $d)
                                    <option value="{{ $d['code'] }}">&nbsp;&nbsp;&nbsp;&nbsp;📁 {{ $d['code'] }} - {{ $d['name'] }} ({{ $d['staff_count'] }} staff)</option>
                                    @foreach($d['sections'] as $s)
                                        <option value="SEC:{{ $s['code'] }}">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;↳ {{ $s['code'] }} - {{ $s['name'] }} ({{ $s['staff_count'] }} staff)</option>
                                    @endforeach
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="theme-label">Topic Category</label>
                    <select id="filter-category" class="form-control theme-input">
                        <option value="">All Categories</option>
                        <option value="OJT">On-Job Training (OJT)</option>
                        <option value="CLASSROOM">Classroom</option>
                        <option value="GMP">GMP Compulsory</option>
                        <option value="SAFETY">Safety</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="theme-label">Date From (Optional)</label>
                    <input type="date" id="filter-date-from" class="form-control theme-input" value="">
                </div>
                <div class="col-md-2">
                    <label class="theme-label">Date To (Optional)</label>
                    <input type="date" id="filter-date-to" class="form-control theme-input" value="">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" id="btn-generate-matrix" class="sap-btn w-100 font-weight-bold">
                        <i class="bi bi-play-circle-fill mr-1"></i> Generate Grid
                    </button>
                </div>
            </div>

            <!-- Legend and Info -->
            <div class="legend-box mt-4">
                <div class="legend-item">
                    <span class="cell-badge badge-qualified"><i class="bi bi-check-lg" style="font-size: 11px;"></i></span>
                    <span>Qualified (Verified by TND)</span>
                </div>
                <div class="legend-item">
                    <span class="cell-badge badge-evaluated"><i class="bi bi-clock-history" style="font-size: 11px;"></i></span>
                    <span>Trained (Evaluation Completed, Pending TND verification)</span>
                </div>
                <div class="legend-item">
                    <span class="cell-badge badge-pending"><i class="bi bi-hourglass-split" style="font-size: 11px;"></i></span>
                    <span>In-Training (Session attended, evaluation pending)</span>
                </div>
                <div class="legend-item">
                    <span class="cell-badge badge-overdue"><i class="bi bi-exclamation-triangle-fill" style="font-size: 11px;"></i></span>
                    <span>Overdue / Expired (Required but overdue)</span>
                </div>
                <div class="legend-item">
                    <span class="cell-badge badge-na"><i class="bi bi-dash" style="font-size: 11px;"></i></span>
                    <span>N/A (Not Required)</span>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div id="loading-spinner" class="text-center py-5 d-none">
                <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem;">
                    <span class="sr-only">Generating grid...</span>
                </div>
                <h6 class="mt-3 text-dark">Compiling compliance matrix data...</h6>
                <p class="text-muted small">Aggregating attendance, quiz attempts, and evaluation signatures</p>
            </div>

            <!-- Table Container -->
            <div id="matrix-table-container" class="d-none">
                <div class="matrix-wrapper">
                    <table class="matrix-table" id="matrix-table">
                        <thead>
                            <tr id="matrix-headers">
                                <th class="sticky-col">Employee Details</th>
                                <!-- Dynamic columns inserted via JavaScript -->
                            </tr>
                        </thead>
                        <tbody id="matrix-body">
                            <!-- Dynamic rows inserted via JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- GAMP 5 Compliance Validation Bar -->
                <div class="mt-3 p-3 rounded" style="background: #f8fafc; border: 1.5px solid #22c55e; display: flex; align-items: center; justify-content: space-between;">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <i class="bi bi-shield-check text-success" style="font-size: 24px;"></i>
                        <div>
                            <div class="font-weight-bold text-dark small">GAMP 5 COMPLIANT ELECTRONIC COMPETENCY LOG</div>
                            <div class="text-muted small" style="font-size: 10px;">Generated from verified transaction logs. Attributable and traceable signatures.</div>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-success px-3 py-1 font-weight-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px; background-color: #22c55e; color: #ffffff;">E-SIGN VERIFIED</span>
                    </div>
                </div>
            </div>
            
            <div id="no-data-msg" class="text-center py-5 text-muted">
                <i class="bi bi-grid-3x3-gap mb-3" style="font-size: 3.5rem; color: #94a3b8;"></i>
                <h5 class="text-dark">No Matrix Generated</h5>
                <p class="small">Select a department and click date parameters to generate the qualification matrix.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Training Assessment & Qualification Details -->
<div class="modal fade" id="modalAssessmentDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 8px; overflow: hidden; background: #ffffff;">
            <div class="modal-header py-2.5 px-3" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px;">
                    <i class="bi bi-patch-check-fill mr-2 text-warning"></i> Training Assessment &amp; Qualification Record
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background: #ffffff; color: #0f172a; font-size: 11.5px;">
                <!-- Status Banner -->
                <div class="d-flex align-items-center justify-content-between p-2 mb-3 rounded" style="background: #f8fafc; border: 1.5px solid #cbd5e1;">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span style="font-weight: 800; font-size: 11px; text-transform: uppercase; color: #475569;">Qualification Status:</span>
                        <div id="modalStatusBadge"></div>
                    </div>
                    <div class="text-muted small" style="font-size: 10px;">
                        <i class="bi bi-shield-check text-success"></i> GAMP 5 Attributable Record
                    </div>
                </div>

                <div class="row">
                    <!-- Left Column: Staff & Module -->
                    <div class="col-md-6 mb-2">
                        <div class="card border rounded h-100 p-2" style="background: #f8fafc;">
                            <div class="font-weight-bold text-dark border-bottom pb-1 mb-2" style="font-size: 11px; text-transform: uppercase;">
                                <i class="bi bi-person-badge text-primary mr-1"></i> Staff Information
                            </div>
                            <table class="table table-sm table-borderless mb-0" style="font-size: 11px;">
                                <tr>
                                    <td class="font-weight-bold text-muted p-1" style="width: 90px;">Name:</td>
                                    <td class="font-weight-bold text-dark p-1" id="modalEmpName">-</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-muted p-1">Emp No:</td>
                                    <td class="font-weight-bold text-primary p-1" id="modalEmpNo" style="font-family: monospace;">-</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-muted p-1">Designation:</td>
                                    <td class="text-dark p-1" id="modalJobTitle">-</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Right Column: Training Module Details -->
                    <div class="col-md-6 mb-2">
                        <div class="card border rounded h-100 p-2" style="background: #f8fafc;">
                            <div class="font-weight-bold text-dark border-bottom pb-1 mb-2" style="font-size: 11px; text-transform: uppercase;">
                                <i class="bi bi-book text-primary mr-1"></i> Training Module
                            </div>
                            <table class="table table-sm table-borderless mb-0" style="font-size: 11px;">
                                <tr>
                                    <td class="font-weight-bold text-muted p-1" style="width: 90px;">Topic No:</td>
                                    <td class="font-weight-bold text-danger p-1" id="modalTopicNo" style="font-family: monospace;">-</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-muted p-1">Title:</td>
                                    <td class="font-weight-bold text-dark p-1" id="modalTopicTitle">-</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-muted p-1">SOP No:</td>
                                    <td class="font-weight-bold text-dark p-1" id="modalSopNo" style="font-family: monospace;">-</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Training Assessment Breakdown (Quiz + Observation Criteria) -->
                <div class="card border rounded p-2 mt-2" style="background: #ffffff;">
                    <div class="font-weight-bold text-dark border-bottom pb-1 mb-2" style="font-size: 11px; text-transform: uppercase;">
                        <i class="bi bi-clipboard-data text-primary mr-1"></i> Training Assessment Criteria Breakdown
                    </div>
                    
                    <div class="row">
                        <!-- Assessment 1: Attendance -->
                        <div class="col-md-4 mb-2">
                            <div class="p-2 border rounded" style="background: #f8fafc; height: 100%;">
                                <div class="font-weight-bold text-muted mb-1" style="font-size: 10px; text-transform: uppercase;">
                                    <i class="bi bi-calendar-check text-primary mr-1"></i> Attendance &amp; Session
                                </div>
                                <div class="small">
                                    <div>Date: <strong id="modalDateAttended">-</strong></div>
                                    <div class="mt-0.5">Trainer: <strong id="modalTrainer">-</strong></div>
                                </div>
                            </div>
                        </div>

                        <!-- Assessment 2: Written / Online Quiz -->
                        <div class="col-md-4 mb-2">
                            <div class="p-2 border rounded" style="background: #f8fafc; height: 100%;">
                                <div class="font-weight-bold text-muted mb-1" style="font-size: 10px; text-transform: uppercase;">
                                    <i class="bi bi-patch-question text-success mr-1"></i> Quiz Assessment
                                </div>
                                <div class="small" id="modalQuizStatus">
                                    <span class="text-muted"><i class="bi bi-dash-circle"></i> No attempt</span>
                                </div>
                            </div>
                        </div>

                        <!-- Assessment 3: On-Job Observation / TEE -->
                        <div class="col-md-4 mb-2">
                            <div class="p-2 border rounded" style="background: #f8fafc; height: 100%;">
                                <div class="font-weight-bold text-muted mb-1" style="font-size: 10px; text-transform: uppercase;">
                                    <i class="bi bi-eye text-info mr-1"></i> On-Job Criteria &amp; Sign-off
                                </div>
                                <div class="small">
                                    <div id="modalOjtStatus"><span class="text-muted">Pending</span></div>
                                    <div class="mt-0.5" style="font-size: 10px;">Evaluator: <strong id="modalEvaluator">-</strong></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 border-top d-flex justify-content-between align-items-center" style="background: #f8fafc;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" id="modalPrintBtn" class="btn btn-sm btn-primary font-weight-bold px-3 d-flex align-items-center" style="font-size: 11px; height: 30px;">
                        <i class="bi bi-printer-fill mr-1.5"></i> TEE / Print
                    </button>
                    <span id="modalTeeAvailabilityBadge" class="badge font-weight-bold" style="font-size: 9.5px; padding: 4px 7px;"></span>
                </div>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold px-3" data-dismiss="modal" style="font-size: 11px; height: 30px;">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Dialog Box: No TEE Record Alert (Executive Light Standard) -->
<div class="modal fade" id="modalNoTeeDialog" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 480px;">
        <div class="modal-content shadow-lg" style="border: 2px solid #004085; border-radius: 8px; background: #ffffff; overflow: hidden;">
            <div class="modal-header py-2.5 px-3" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; color: #ffffff;">
                    <i class="bi bi-exclamation-circle-fill text-warning mr-2"></i> TEE Record Not Available
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3.5 text-dark" style="font-size: 11.5px; background: #ffffff; color: #0f172a;">
                <div class="d-flex align-items-start mb-3">
                    <div class="mr-3 text-warning" style="font-size: 2.2rem; line-height: 1;">
                        <i class="bi bi-file-earmark-x"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark mb-1" style="font-size: 13px;">No TEE Evaluation Record Found</div>
                        <div class="text-muted" style="line-height: 1.45; font-size: 11.5px;">
                            Staff member <strong class="text-dark" id="dlgEmpName">-</strong> (<span class="text-primary font-weight-bold" id="dlgEmpNo">-</span>) does not have a registered <strong>Training Effectiveness Evaluation (TEE)</strong> form for topic <strong class="text-danger" id="dlgTopicNo">-</strong>.
                        </div>
                    </div>
                </div>

                <div class="p-2.5 rounded border" style="background: #f8fafc; border: 1.5px solid #cbd5e1 !important; font-size: 11px;">
                    <div class="mb-1"><span class="text-muted font-weight-bold">Topic Title:</span> <span class="font-weight-bold text-dark" id="dlgTopicTitle">-</span></div>
                    <div class="mb-1"><span class="text-muted font-weight-bold">Matrix Status:</span> <span id="dlgStatusBadge">-</span></div>
                    <div class="text-muted small mt-2 pt-2 border-top" style="font-size: 10px; line-height: 1.45; color: #475569;">
                        <i class="bi bi-shield-check text-success mr-1"></i> <strong>GAMP 5 &amp; SOP Guidelines:</strong> TEE evaluation records are initiated for formal programs requiring post-training observation (minimum 6 months). In-house or general orientation topics are qualified via session attendance and quiz assessment.
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 border-top d-flex justify-content-end" style="background: #f8fafc;">
                <button type="button" class="btn btn-sm btn-primary font-weight-bold px-4" data-dismiss="modal" style="font-size: 11px; height: 30px; background-color: #004085; border-color: #004085;">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let matrixData = null;

    $('#filter-dept, #filter-category, #filter-date-from, #filter-date-to').on('change', function() {
        generateMatrix();
    });

    $('#btn-generate-matrix').on('click', function() {
        generateMatrix();
    });

    $('#btn-print-matrix').on('click', function() {
        window.print();
    });

    $('#btn-export-csv').on('click', function() {
        if (!matrixData || !matrixData.grid || matrixData.grid.length === 0) {
            alert('No matrix data available to export.');
            return;
        }

        let csvContent = "data:text/csv;charset=utf-8,";
        // Header row
        let headers = ["Employee No", "Employee Name", "Job Title"];
        matrixData.topics.forEach(function(topic) {
            let tLabel = typeof topic === 'object' ? (topic.code + ' - ' + topic.title) : topic;
            headers.push('"' + tLabel.replace(/"/g, '""') + '"');
        });
        csvContent += headers.join(",") + "\n";

        // Rows
        matrixData.grid.forEach(function(row) {
            let line = [
                '"' + row.empno + '"',
                '"' + row.name + '"',
                '"' + row.job_title + '"'
            ];
            matrixData.topics.forEach(function(topic) {
                let tCode = typeof topic === 'object' ? topic.code : topic;
                let tLabel = typeof topic === 'object' ? topic.label : topic;
                let cell = row.cells[tCode] || row.cells[tLabel] || row.cells[topic];
                let cellText = cell ? cell.status : 'NA';
                if (cell && cell.quiz_score) {
                    cellText += ' (Quiz: ' + (cell.quiz_score === 'Passed' ? 'Passed' : cell.quiz_score + '%') + ')';
                }
                if (cell && cell.ojt_status) {
                    cellText += ' (OJT: ' + cell.ojt_status + ')';
                }
                line.push('"' + cellText.replace(/"/g, '""') + '"');
            });
            csvContent += line.join(",") + "\n";
        });

        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "GMP_Training_Matrix_" + $('#filter-dept').val() + ".csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });

    function generateMatrix() {
        let dept = $('#filter-dept').val();
        let category = $('#filter-category').val();
        let dateFrom = $('#filter-date-from').val();
        let dateTo = $('#filter-date-to').val();

        if (!dept) {
            $('#matrix-table-container').addClass('d-none');
            $('#no-data-msg').removeClass('d-none');
            return;
        }

        $('#no-data-msg').addClass('d-none');
        $('#matrix-table-container').addClass('d-none');
        $('#loading-spinner').removeClass('d-none');

        $.ajax({
            url: "{{ route('api.training.gmp_matrix_data') }}",
            type: 'GET',
            data: {
                dept: dept,
                category: category,
                date_from: dateFrom,
                date_to: dateTo
            },
            success: function(response) {
                matrixData = response;
                $('#loading-spinner').addClass('d-none');

                if (!response.employees || response.employees.length === 0 || !response.topics || response.topics.length === 0) {
                    $('#no-data-msg').removeClass('d-none').find('p').text('No training topics or active employees found for this configuration.');
                    return;
                }

                $('#matrix-table-container').removeClass('d-none');

                // Generate Headers
                let $headersRow = $('#matrix-headers');
                $headersRow.html('<th class="sticky-col" style="min-width: 220px;">Employee Details</th>');
                response.topics.forEach(function(topic) {
                    let tCode = typeof topic === 'object' ? topic.code : topic;
                    let tTitle = typeof topic === 'object' ? topic.title : topic;
                    let sopNo = typeof topic === 'object' ? (topic.sop_no || '-') : '-';
                    let isComp = typeof topic === 'object' ? topic.is_compulsory : false;

                    let headerHtml = `
                        <div class="d-flex flex-column align-items-center" style="min-width: 140px; max-width: 170px;">
                            <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                <span class="badge ${isComp ? 'badge-danger' : 'badge-primary'}" style="font-family: monospace; font-size: 10px; font-weight: 800; padding: 2px 5px;">${tCode}</span>
                                ${isComp ? '<span class="badge badge-warning text-dark font-weight-bold" style="font-size: 8px;">COMPULSORY</span>' : ''}
                            </div>
                            <div style="font-size: 11px; line-height: 1.25; font-weight: 800; color: #0f172a; white-space: normal; text-align: center;" title="${tTitle}">
                                ${tTitle}
                            </div>
                            ${sopNo && sopNo !== '-' ? `<div class="mt-1 small" style="font-size: 9.5px; font-weight: 700; color: #004085; font-family: monospace;"><i class="bi bi-file-earmark-text"></i> ${sopNo}</div>` : ''}
                        </div>
                    `;
                    $headersRow.append('<th style="vertical-align: top; padding: 8px 6px;">' + headerHtml + '</th>');
                });

                // Generate Rows
                let $tableBody = $('#matrix-body');
                $tableBody.empty();

                response.grid.forEach(function(row) {
                    let $tr = $('<tr>');
                    
                    // First sticky column
                    $tr.append(`
                        <td class="sticky-col">
                            <div class="font-weight-bold" style="color: #0f172a; font-size: 11.5px;">${row.name}</div>
                            <div class="small text-muted-row" style="font-size: 10px; opacity: 0.85; color: #475569;">No: <strong>${row.empno}</strong> | Title: ${row.job_title}</div>
                        </td>
                    `);

                    // Topic columns
                    response.topics.forEach(function(topic) {
                        let tCode = typeof topic === 'object' ? topic.code : topic;
                        let tLabel = typeof topic === 'object' ? topic.label : topic;
                        let cell = row.cells[tCode] || row.cells[tLabel] || row.cells[topic] || { status: 'NA' };
                        
                        let cellHtml = '';
                        let statusIcon = '';
                        let badgeClass = 'badge-na';

                        if (cell.status === 'QUALIFIED') {
                            badgeClass = 'badge-qualified';
                            statusIcon = '<i class="bi bi-check-lg" style="font-size: 12px;"></i>';
                        } else if (cell.status === 'EVALUATED') {
                            badgeClass = 'badge-evaluated';
                            statusIcon = '<i class="bi bi-clock-history" style="font-size: 11px;"></i>';
                        } else if (cell.status === 'IN_TRAINING') {
                            badgeClass = 'badge-pending';
                            statusIcon = '<i class="bi bi-hourglass-split" style="font-size: 11px;"></i>';
                        } else if (cell.status === 'OVERDUE') {
                            badgeClass = 'badge-overdue';
                            statusIcon = '<i class="bi bi-exclamation-triangle-fill" style="font-size: 11px;"></i>';
                        } else {
                            badgeClass = 'badge-na';
                            statusIcon = '<i class="bi bi-dash" style="font-size: 11px;"></i>';
                        }

                        // Assessment Chips (Quiz score & OJT observation status)
                        let chipsHtml = '';
                        if (cell.quiz_score) {
                            let qDisplay = cell.quiz_score === 'Passed' ? 'Quiz: Passed' : 'Quiz: ' + cell.quiz_score + '%';
                            chipsHtml += `<div class="mt-1"><span class="badge badge-light border text-dark font-weight-bold" style="font-size: 8.5px; padding: 1px 4px; border-radius: 3px;" title="Quiz Assessment Score"><i class="bi bi-patch-question text-primary"></i> ${qDisplay}</span></div>`;
                        }
                        if (cell.ojt_status) {
                            chipsHtml += `<div class="mt-1"><span class="badge badge-light border text-primary font-weight-bold" style="font-size: 8.5px; padding: 1px 4px; border-radius: 3px;" title="OJT Observation Criteria"><i class="bi bi-clipboard-check text-success"></i> ${cell.ojt_status}</span></div>`;
                        }

                        let cellKey = `${row.empno}_${tCode}`.replace(/[^a-zA-Z0-9_-]/g, '_');
                        window._matrixCellMap = window._matrixCellMap || {};
                        window._matrixCellMap[cellKey] = {
                            empno: row.empno,
                            empname: row.name,
                            jobtitle: row.job_title,
                            topicNo: tCode,
                            topicTitle: cell.topic_title || tCode,
                            sopNo: cell.sop_no || '-',
                            status: cell.status,
                            quizScore: cell.quiz_score || '',
                            ojtStatus: cell.ojt_status || '',
                            dateAttended: cell.date_attended || '',
                            trainer: cell.trainer || '',
                            evaluator: cell.evaluator || '',
                            refnum: cell.refnum || '',
                            teid: cell.teid || ''
                        };

                        cellHtml = `
                            <div class="d-flex flex-column align-items-center justify-content-center matrix-cell-btn" 
                                 data-cell-key="${cellKey}"
                                 style="min-height: 48px; cursor: pointer;" 
                                 title="Click to view assessment &amp; qualification details">
                                <span class="cell-badge ${badgeClass}">
                                    ${statusIcon}
                                </span>
                                ${chipsHtml}
                            </div>
                        `;

                        $tr.append($('<td>').html(cellHtml));
                    });

                    $tableBody.append($tr);
                });
            },
            error: function(err) {
                $('#loading-spinner').addClass('d-none');
                $('#no-data-msg').removeClass('d-none').find('p').text('Error fetching report data. Please check log files.');
                console.error(err);
            }
        });
    }

    let currentRecord = null;

    $(document).off('click', '.matrix-cell-btn').on('click', '.matrix-cell-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const key = $(this).data('cell-key');
        if (window._matrixCellMap && window._matrixCellMap[key]) {
            openAssessmentModal(window._matrixCellMap[key]);
        }
    });

    $('#modalPrintBtn').off('click').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        if (currentRecord && currentRecord.teid && currentRecord.teid !== 'null' && currentRecord.teid !== '' && currentRecord.teid !== 'undefined') {
            const printUrl = `{{ url('/evaluations') }}/${currentRecord.teid}/print`;
            window.open(printUrl, '_blank');
        } else {
            $('#dlgEmpName').text(currentRecord ? currentRecord.empname : 'Staff');
            $('#dlgEmpNo').text(currentRecord ? currentRecord.empno : '-');
            $('#dlgTopicNo').text(currentRecord ? currentRecord.topicNo : '-');
            $('#dlgTopicTitle').text(currentRecord ? currentRecord.topicTitle : '-');

            let statusBadge = '';
            let st = currentRecord ? currentRecord.status : '';
            if (st === 'QUALIFIED') {
                statusBadge = '<span class="badge badge-success px-2 py-0.5 font-weight-bold"><i class="bi bi-check-lg mr-1"></i> QUALIFIED</span>';
            } else if (st === 'EVALUATED') {
                statusBadge = '<span class="badge badge-warning px-2 py-0.5 font-weight-bold"><i class="bi bi-clock-history mr-1"></i> EVALUATED</span>';
            } else if (st === 'IN_TRAINING') {
                statusBadge = '<span class="badge badge-info px-2 py-0.5 font-weight-bold"><i class="bi bi-hourglass-split mr-1"></i> IN-TRAINING</span>';
            } else if (st === 'OVERDUE') {
                statusBadge = '<span class="badge badge-danger px-2 py-0.5 font-weight-bold"><i class="bi bi-exclamation-triangle-fill mr-1"></i> OVERDUE</span>';
            } else {
                statusBadge = '<span class="badge badge-secondary px-2 py-0.5 font-weight-bold">NOT REQUIRED / N/A</span>';
            }
            $('#dlgStatusBadge').html(statusBadge);

            $('#modalNoTeeDialog').modal('show');
        }
    });

    $('#modalNoTeeDialog').on('show.bs.modal', function () {
        setTimeout(function() {
            $('.modal-backdrop').last().css('z-index', 1085);
        }, 0);
    });

    $('#modalNoTeeDialog').on('hidden.bs.modal', function () {
        if ($('#modalAssessmentDetail').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });

    function openAssessmentModal(data) {
        currentRecord = data;

        $('#modalEmpName').text(data.empname || '-');
        $('#modalEmpNo').text(data.empno || '-');
        $('#modalJobTitle').text(data.jobtitle || '-');
        $('#modalTopicNo').text(data.topicNo || '-');
        $('#modalTopicTitle').text(data.topicTitle || '-');
        $('#modalSopNo').text(data.sopNo && data.sopNo !== '-' ? data.sopNo : 'N/A');

        let statusBadge = '';
        if (data.status === 'QUALIFIED') {
            statusBadge = '<span class="badge badge-success px-2 py-1 font-weight-bold"><i class="bi bi-check-lg mr-1"></i> QUALIFIED (VERIFIED)</span>';
        } else if (data.status === 'EVALUATED') {
            statusBadge = '<span class="badge badge-warning px-2 py-1 font-weight-bold"><i class="bi bi-clock-history mr-1"></i> EVALUATED (PENDING SIGNATURE)</span>';
        } else if (data.status === 'IN_TRAINING') {
            statusBadge = '<span class="badge badge-info px-2 py-1 font-weight-bold"><i class="bi bi-hourglass-split mr-1"></i> IN-TRAINING</span>';
        } else if (data.status === 'OVERDUE') {
            statusBadge = '<span class="badge badge-danger px-2 py-1 font-weight-bold"><i class="bi bi-exclamation-triangle-fill mr-1"></i> OVERDUE</span>';
        } else {
            statusBadge = '<span class="badge badge-secondary px-2 py-1 font-weight-bold">NOT REQUIRED / N/A</span>';
        }
        $('#modalStatusBadge').html(statusBadge);

        $('#modalDateAttended').text(data.dateAttended || 'Not recorded');
        $('#modalTrainer').text(data.trainer || 'N/A');

        // Quiz details
        if (data.quizScore) {
            $('#modalQuizStatus').html(`<span class="text-success font-weight-bold"><i class="bi bi-check-circle-fill"></i> Completed: ${data.quizScore === 'Passed' ? 'Passed' : data.quizScore + '%'}</span>`);
        } else {
            $('#modalQuizStatus').html('<span class="text-muted"><i class="bi bi-dash-circle"></i> No quiz attempt recorded</span>');
        }

        // OJT Observation criteria
        if (data.ojtStatus) {
            $('#modalOjtStatus').html(`<span class="text-primary font-weight-bold"><i class="bi bi-clipboard-check-fill"></i> ${data.ojtStatus}</span>`);
        } else {
            $('#modalOjtStatus').html('<span class="text-muted"><i class="bi bi-dash-circle"></i> On-job evaluation criteria pending</span>');
        }

        // TEE Sign-off
        if (data.evaluator) {
            $('#modalEvaluator').text(data.evaluator);
        } else {
            $('#modalEvaluator').text('N/A');
        }

        // Update TEE Availability Badge & Button state
        if (data.teid && data.teid !== 'null' && data.teid !== '' && data.teid !== 'undefined') {
            $('#modalTeeAvailabilityBadge')
                .removeClass('badge-light text-muted border')
                .addClass('badge-success')
                .html(`<i class="bi bi-patch-check-fill mr-1"></i> TEE Record: ${data.refnum || ('#' + data.teid)}`);
            $('#modalPrintBtn')
                .removeClass('btn-secondary')
                .addClass('btn-primary')
                .attr('title', 'Click to open TEE evaluation form printout in new tab');
        } else {
            $('#modalTeeAvailabilityBadge')
                .removeClass('badge-success')
                .addClass('badge-light text-muted border')
                .html('<i class="bi bi-dash-circle mr-1"></i> No TEE Record');
            $('#modalPrintBtn')
                .removeClass('btn-primary')
                .addClass('btn-secondary')
                .attr('title', 'No TEE record found - Click to view evaluation notice');
        }

        $('#modalAssessmentDetail').modal('show');
    }

    window.showAssessmentDetail = function(arg1, arg2, arg3, arg4, arg5, arg6, arg7, arg8, arg9, arg10, arg11, arg12, arg13, arg14) {
        if (typeof arg1 === 'object' && arg1 !== null) {
            openAssessmentModal(arg1);
        } else {
            openAssessmentModal({
                empno: arg1,
                empname: arg2,
                jobtitle: arg3,
                topicNo: arg4,
                topicTitle: arg5,
                sopNo: arg6,
                status: arg7,
                quizScore: arg8,
                ojtStatus: arg9,
                dateAttended: arg10,
                trainer: arg11,
                evaluator: arg12,
                refnum: arg13,
                teid: arg14
            });
        }
    };
});
</script>
@endsection
