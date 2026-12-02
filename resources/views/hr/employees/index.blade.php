@extends('layouts.app')

@section('title', 'AD01 - Staff Master Maintenance')

@section('program_code', 'AD01')

@section('styles')
<style>
    /* High contrast, high density layout style */
    .employee-split-layout {
        display: flex;
        gap: 15px;
        height: calc(100vh - 140px);
    }
    .employee-list-panel {
        width: 35%;
        min-width: 380px;
        display: flex;
        flex-direction: column;
    }
    .employee-form-panel {
        width: 65%;
        display: flex;
        flex-direction: column;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 6px;
    }
    .scroll-container {
        flex-grow: 1;
        overflow-y: auto;
        padding-right: 5px;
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
        color: #ff9f43 !important;
        border-color: var(--border-color);
        background-color: rgba(255, 159, 67, 0.05);
    }
    .obsidian-tabs .nav-link.active {
        background-color: #000000 !important;
        color: #ff9f43 !important;
        border-color: var(--border-color) var(--border-color) #000000 !important;
        text-shadow: 0 0 10px rgba(255, 159, 67, 0.4);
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
    .tab-content-container {
        background-color: #000000;
        border: 1px solid var(--border-color);
        border-radius: 0 0 6px 6px;
        padding: 15px;
        flex-grow: 1;
    }
    [data-theme="light"] .tab-content-container {
        background-color: #ffffff;
    }
    /* Dense form structure styling */
    .form-group-dense {
        margin-bottom: 8px;
    }
    .form-group-dense label {
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 2px;
        display: block;
    }
    /* Orange glow for card borders in settings/maintenance view */
    .card-glow-orange {
        border-color: rgba(255, 159, 67, 0.3) !important;
    }
    .card-glow-orange:hover {
        border-color: #ff9f43 !important;
        box-shadow: 0 0 15px rgba(255, 159, 67, 0.25) !important;
    }
    .form-section-title {
        border-bottom: 1px dashed var(--border-color);
        padding-bottom: 4px;
        margin-bottom: 12px;
        color: #ff9f43;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px !important;
    }
    [data-theme="light"] .form-section-title {
        color: #047857;
    }
    .badge-level-indicator {
        background-color: #f59e0b;
        color: #000;
        font-size: 11px;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 4px;
        text-transform: uppercase;
    }
    /* DataTable compact height fixes */
    table.dataTable tbody td {
        padding: 4px 8px !important;
        font-size: 11px !important;
        vertical-align: middle;
    }
    table.dataTable thead th {
        padding: 6px 8px !important;
        font-size: 11px !important;
    }
</style>
@endsection

@section('content')
<!-- Top Panel / Greeting bar extension -->
@push('greeting_extra')
<span class="badge-sys-pill badge-program-id" style="background-color: #f59e0b !important; color: #000000 !important; font-weight: 800;">
    <i class="bi bi-person-workspace mr-1"></i> PROGRAM: AD01
</span>
@endpush

<div class="container-fluid px-2">
    @include('layouts.user_profile_panel', [
        'code' => 'AD01',
        'title' => 'STAFF MASTER MAINTENANCE',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" onclick="document.getElementById(\'btn-add-new\').click()"><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="document.getElementById(\'employee-form\').submit()"><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])
    <div class="employee-split-layout">
        
        <!-- LEFT PANEL: Scrollable Employee Grid -->
        <div class="employee-list-panel">
            <div class="card card-glow-orange h-100 mb-0 d-flex flex-column">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 font-weight-bold text-uppercase"><i class="bi bi-people-fill mr-2"></i>Staff Directory</h6>
                    @if(in_array($level, [2, 3, 4]))
                        <button type="button" class="btn btn-xs btn-orange-glow" id="btn-add-new">
                            <i class="bi bi-plus-lg mr-1"></i>New Staff
                        </button>
                    @endif
                </div>
                <div class="card-body p-2 d-flex flex-column" style="overflow: hidden;">
                    <!-- Filter Section -->
                    <div class="row no-gutters mb-2">
                        <div class="col-6 pr-1">
                            <input type="text" id="grid-search" class="form-control compact-input w-100" placeholder="SEARCH ID/NAME/IC...">
                        </div>
                        <div class="col-3 px-1">
                            <select id="grid-status-filter" class="form-control compact-input w-100">
                                <option value="Active">ACTIVE</option>
                                <option value="Resigned">RESIGNED</option>
                            </select>
                        </div>
                        <div class="col-3 pl-1">
                            <select id="grid-dept-filter" class="form-control compact-input w-100">
                                <option value="">ALL DEPTS</option>
                                @foreach($departments as $dept)
                                    <option value="{{ trim($dept->CODE) }}">{{ trim($dept->CODE) }} - {{ trim($dept->CODENAME) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Scrollable Datagrid -->
                    <div class="table-responsive flex-grow-1" style="overflow-y: auto;">
                        <table id="employee-table" class="table table-striped table-bordered table-hover w-100 mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 25%">ID</th>
                                    <th>NAME</th>
                                    <th style="width: 25%">DEPT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Loaded dynamically via DataTable AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL: Structured Tabbed Form -->
        <div class="employee-form-panel">
            <form id="employee-form" class="h-100 d-flex flex-column mb-0">
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">
                
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 font-weight-bold text-uppercase" id="form-title">
                        <i class="bi bi-person-lines-fill mr-2"></i>Create Employee Profile
                    </h6>
                    <span class="badge-level-indicator">
                        ACCESS LEVEL: {{ sprintf('%02d', $level) }}
                    </span>
                </div>
                
                <div class="card-body p-3 d-flex flex-column flex-grow-1" style="overflow: hidden;">
                    
                    <!-- Navigation Tabs -->
                    <ul class="nav nav-tabs obsidian-tabs border-bottom-0" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-general" data-toggle="tab" href="#content-general" role="tab">General Info</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-job" data-toggle="tab" href="#content-job" role="tab">Job Mapping</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-finance" data-toggle="tab" href="#content-finance" role="tab">Statutory / Bank</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-contact" data-toggle="tab" href="#content-contact" role="tab">Emergency</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-others" data-toggle="tab" href="#content-others" role="tab">Others</a>
                        </li>
                    </ul>
                    
                    <!-- Tab Content Container -->
                    <div class="tab-content tab-content-container flex-grow-1 scroll-container d-flex flex-column">
                        
                        <!-- TAB 1: General Info -->
                        <div class="tab-pane fade show active" id="content-general" role="tabpanel">
                            <div class="form-section-title">Core Identification</div>
                            <div class="row">
                                <div class="col-md-3 form-group-dense">
                                    <label>Staff No *</label>
                                    <input type="text" name="EmpNo" id="form-EmpNo" class="form-control compact-input" required max="30">
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Full Name *</label>
                                    <input type="text" name="EmpName" id="form-EmpName" class="form-control compact-input" required max="100">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Preferred Name *</label>
                                    <input type="text" name="prefername" id="form-prefername" class="form-control compact-input" required max="50">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3 form-group-dense">
                                    <label>Gender *</label>
                                    <select name="gender" id="form-gender" class="form-control compact-input" required>
                                        <option value="">SELECT</option>
                                        <option value="MALE">MALE</option>
                                        <option value="FEMALE">FEMALE</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Birth Date</label>
                                    <input type="date" name="birthdate" id="form-birthdate" class="form-control compact-input">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>NRIC No *</label>
                                    <input type="text" name="icnew" id="form-icnew" class="form-control compact-input" required max="30">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Old NRIC No</label>
                                    <input type="text" name="icold" id="form-icold" class="form-control compact-input" max="30">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Employment Details</div>
                            <div class="row">
                                <div class="col-md-3 form-group-dense">
                                    <label>Join Date *</label>
                                    <input type="date" name="JoinDate" id="form-JoinDate" class="form-control compact-input" required>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Probation (Months)</label>
                                    <select name="probation" id="form-probation" class="form-control compact-input">
                                        <option value="0">0 (NONE)</option>
                                        <option value="1">1 MONTH</option>
                                        <option value="2">2 MONTHS</option>
                                        <option value="3">3 MONTHS</option>
                                        <option value="6">6 MONTHS</option>
                                        <option value="12">12 MONTHS</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Confirm Status</label>
                                    <select name="ConfirmStatus" id="form-ConfirmStatus" class="form-control compact-input">
                                        <option value="PROBATION">PROBATION</option>
                                        <option value="CONFIRMED">CONFIRMED</option>
                                        <option value="TEMPORARY">TEMPORARY</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Confirm Date</label>
                                    <input type="date" name="ConfirmDate" id="form-ConfirmDate" class="form-control compact-input">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group-dense">
                                    <label>Retire Age</label>
                                    <input type="number" name="retireage" id="form-retireage" class="form-control compact-input" min="40" max="75">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Retire Date</label>
                                    <input type="date" name="retire" id="form-retire" class="form-control compact-input">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Employment Status</label>
                                    <select name="status" id="form-status" class="form-control compact-input">
                                        <option value="ACTIVE">ACTIVE</option>
                                        <option value="RESIGNED">RESIGNED</option>
                                        <option value="SUSPENDED">SUSPENDED</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Resign Date</label>
                                    <input type="date" name="Resign" id="form-Resign" class="form-control compact-input">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12 form-group-dense">
                                    <label>Resignation Reason</label>
                                    <input type="text" name="reason" id="form-reason" class="form-control compact-input" max="250">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Travel Credentials</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Passport / Visa No</label>
                                    <input type="text" name="passport" id="form-passport" class="form-control compact-input" max="50">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Passport Expiry</label>
                                    <input type="date" name="passdate" id="form-passdate" class="form-control compact-input">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Work Permit No</label>
                                    <input type="text" name="wpermit" id="form-wpermit" class="form-control compact-input" max="50">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Permit Expiry</label>
                                    <input type="date" name="permitdate" id="form-permitdate" class="form-control compact-input">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: Job Mappings -->
                        <div class="tab-pane fade" id="content-job" role="tabpanel">
                            <div class="form-section-title">Organizational Hierarchy</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Division</label>
                                    <select name="DivCode" id="form-DivCode" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($divisions as $div)
                                            <option value="{{ $div->CODE }}">{{ $div->CODE }} - {{ $div->CODENAME }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Department</label>
                                    <select name="Post" id="form-Post" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->CODE }}">{{ $dept->CODE }} - {{ $dept->CODENAME }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Section</label>
                                    <select name="seccode" id="form-seccode" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($sections as $sec)
                                            <option value="{{ $sec->CODE }}">{{ $sec->CODE }} - {{ $sec->CODENAME }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Sub-Section</label>
                                    <select name="subseccode" id="form-subseccode" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($subsections as $sub)
                                            <option value="{{ $sub->CODE }}">{{ $sub->CODE }} - {{ $sub->CODENAME }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Unit</label>
                                    <select name="UnitCode" id="form-UnitCode" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($units as $unit)
                                            <option value="{{ $unit->CODE }}">{{ $unit->CODE }} - {{ $unit->CODENAME }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Work Schedule Group (GrpCode)</label>
                                    <input type="text" name="grpcode" id="form-grpcode" class="form-control compact-input" max="30">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Job Level & Direct Supervisor</div>
                            <div class="row">
                                <div class="col-md-6 form-group-dense">
                                    <label>Job Position Title (PostCode)</label>
                                    <input type="text" name="postcode" id="form-postcode" class="form-control compact-input" max="50">
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Direct Supervisor</label>
                                    <select name="supercode" id="form-supercode" class="form-control compact-input">
                                        <option value="">SELECT</option>
                                        @foreach($supervisors as $sup)
                                            <option value="{{ $sup->EmpNo }}">{{ $sup->EmpNo }} - {{ $sup->EmpName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group-dense">
                                    <label>Job Grade</label>
                                    <input type="text" name="Grade" id="form-Grade" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>OT Category Code</label>
                                    <input type="text" name="gradecode" id="form-gradecode" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Salary Mode</label>
                                    <select name="salarymode" id="form-salarymode" class="form-control compact-input">
                                        <option value="MONTHLY">MONTHLY</option>
                                        <option value="DAILY">DAILY</option>
                                        <option value="HOURLY">HOURLY</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group-dense">
                                    <label>Branch Code</label>
                                    <input type="text" name="branchcode" id="form-branchcode" class="form-control compact-input" max="30">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Access Hardware</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Primary Attendance Reader</label>
                                    <select name="AReader" id="form-AReader" class="form-control compact-input">
                                        <option value="">NONE</option>
                                        @foreach($readers as $reader)
                                            <option value="{{ $reader->DoorName }}">{{ $reader->DoorName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Secondary Reader</label>
                                    <select name="AReader2" id="form-AReader2" class="form-control compact-input">
                                        <option value="">NONE</option>
                                        @foreach($readers as $reader)
                                            <option value="{{ $reader->DoorName }}">{{ $reader->DoorName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Tertiary Reader</label>
                                    <select name="AReader3" id="form-AReader3" class="form-control compact-input">
                                        <option value="">NONE</option>
                                        @foreach($readers as $reader)
                                            <option value="{{ $reader->DoorName }}">{{ $reader->DoorName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: Statutory & Finance -->
                        <div class="tab-pane fade" id="content-finance" role="tabpanel">
                            <div class="form-section-title">Government Statutory Accounts</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>EPF Account No</label>
                                    <input type="text" name="epfno" id="form-epfno" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>SOCSO Account No</label>
                                    <input type="text" name="socsono" id="form-socsono" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Income Tax (LHDN) No</label>
                                    <input type="text" name="misccode5" id="form-misccode5" class="form-control compact-input" max="30">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Payroll & Banking</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Bank Name</label>
                                    <input type="text" name="Bank" id="form-Bank" class="form-control compact-input" max="50">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Bank Account Number</label>
                                    <input type="text" name="AccountNo" id="form-AccountNo" class="form-control compact-input" max="50">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Salary Group Mapping</label>
                                    <input type="text" name="SalaryGroup" id="form-SalaryGroup" class="form-control compact-input" max="30">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: Emergency Contacts -->
                        <div class="tab-pane fade" id="content-contact" role="tabpanel">
                            <div class="form-section-title">Address & Personal Contact Info</div>
                            <div class="row">
                                <div class="col-md-8 form-group-dense">
                                    <label>Residential Address</label>
                                    <input type="text" name="homeadd" id="form-homeadd" class="form-control compact-input" max="150">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Post Code</label>
                                    <input type="text" name="homecode" id="form-homecode" class="form-control compact-input" max="10">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Handphone Number</label>
                                    <input type="text" name="handphone" id="form-handphone" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>House Phone Number</label>
                                    <input type="text" name="housephone" id="form-housephone" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Email Address</label>
                                    <input type="email" name="Email" id="form-Email" class="form-control compact-input email-field" max="100">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Primary Emergency Contact Person</div>
                            <div class="row">
                                <div class="col-md-6 form-group-dense">
                                    <label>Contact Full Name</label>
                                    <input type="text" name="contname" id="form-contname" class="form-control compact-input" max="100">
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Relationship Status</label>
                                    <input type="text" name="contrelate" id="form-contrelate" class="form-control compact-input" max="50">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Contact Handphone</label>
                                    <input type="text" name="conthphone" id="form-conthphone" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Contact House Phone</label>
                                    <input type="text" name="conthouse" id="form-conthouse" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Contact Office Phone</label>
                                    <input type="text" name="contoffice" id="form-contoffice" class="form-control compact-input" max="30">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 5: Others -->
                        <div class="tab-pane fade" id="content-others" role="tabpanel">
                            <div class="form-section-title">Medical History Tracking</div>
                            <div class="row">
                                <div class="col-md-6 form-group-dense">
                                    <label>Medical Checkup Done?</label>
                                    <select name="MedicalCheckUp" id="form-MedicalCheckUp" class="form-control compact-input">
                                        <option value="NO">NO</option>
                                        <option value="YES">YES</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Medical Checkup Date</label>
                                    <input type="date" name="MedicalDate" id="form-MedicalDate" class="form-control compact-input">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Military & Parade Requirements</div>
                            <div class="row">
                                <div class="col-md-6 form-group-dense">
                                    <label>Parade Attending Required?</label>
                                    <select name="Parade" id="form-Parade" class="form-control compact-input">
                                        <option value="NO">NO</option>
                                        <option value="YES">YES</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Parade Effective Date</label>
                                    <input type="date" name="ParadeEffectiveDt" id="form-ParadeEffectiveDt" class="form-control compact-input">
                                </div>
                            </div>

                            <div class="form-section-title mt-3">Demographics</div>
                            <div class="row">
                                <div class="col-md-4 form-group-dense">
                                    <label>Race / Ethnicity Code</label>
                                    <select name="ethniccode" id="form-ethniccode" class="form-control compact-input">
                                        <option value="MALAY">MALAY</option>
                                        <option value="CHINESE">CHINESE</option>
                                        <option value="INDIAN">INDIAN</option>
                                        <option value="OTHERS">OTHERS</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Religion Code</label>
                                    <select name="misccode1" id="form-misccode1" class="form-control compact-input">
                                        <option value="ISLAM">ISLAM</option>
                                        <option value="BUDDHISM">BUDDHISM</option>
                                        <option value="HINDUISM">HINDUISM</option>
                                        <option value="CHRISTIAN">CHRISTIAN</option>
                                        <option value="OTHERS">OTHERS</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group-dense">
                                    <label>Marital Status</label>
                                    <select name="marital" id="form-marital" class="form-control compact-input">
                                        <option value="SINGLE">SINGLE</option>
                                        <option value="MARRIED">MARRIED</option>
                                        <option value="DIVORCED">DIVORCED</option>
                                        <option value="WIDOWED">WIDOWED</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 form-group-dense">
                                    <label>Nationality</label>
                                    <input type="text" name="nationcode" id="form-nationcode" class="form-control compact-input" max="30">
                                </div>
                                <div class="col-md-6 form-group-dense">
                                    <label>Highest Education Code</label>
                                    <input type="text" name="acadcode" id="form-acadcode" class="form-control compact-input" max="30">
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                
                <!-- Action Footer -->
                <div class="card-footer py-2 px-3 border-top d-flex justify-content-end bg-card" style="gap: 10px;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" id="btn-reset">
                        Reset Form
                    </button>
                    @if($level === 4)
                        <button type="button" class="btn btn-glow-red" id="btn-delete" style="display: none;">
                            Delete Staff
                        </button>
                    @endif
                    @if(in_array($level, [2, 3, 4]))
                        <button type="submit" class="btn btn-glow-orange" id="btn-save">
                            Save Changes
                        </button>
                    @endif
                </div>
            </form>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let employeeTable;
    let currentEmpNo = null;
    const isWriteAllowed = {{ in_array($level, [2, 3, 4]) ? 'true' : 'false' }};
    const isEditAllowed = {{ in_array($level, [3, 4]) ? 'true' : 'false' }};
    const isDeleteAllowed = {{ ($level === 4) ? 'true' : 'false' }};

    // Initialize Employee datagrid
    employeeTable = $('#employee-table').DataTable({
        processing: true,
        serverSide: false, // Use client-side processing for fast list filters
        ajax: {
            url: '{{ route("hr.employees.index") }}',
            data: function(d) {
                d.search_val = $('#grid-search').val();
                d.status_filter = $('#grid-status-filter').val();
                d.dept_filter = $('#grid-dept-filter').val();
            }
        },
        columns: [
            { data: 'EmpNo', name: 'EmpNo' },
            { data: 'EmpName', name: 'EmpName' },
            { data: 'Post', name: 'Post' } // DeptCode
        ],
        dom: 'rtp', // Hide default search bar to use ours
        pageLength: 15,
        order: [[0, 'asc']],
        language: {
            paginate: {
                previous: '<i class="bi bi-chevron-left"></i>',
                next: '<i class="bi bi-chevron-right"></i>'
            }
        }
    });

    // Custom filtering events
    $('#grid-search').on('keyup', function() {
        employeeTable.ajax.reload();
    });
    $('#grid-status-filter, #grid-dept-filter').on('change', function() {
        employeeTable.ajax.reload();
    });

    // Handle clicking new staff button
    $('#btn-add-new').click(function() {
        resetForm();
        $('#form-title').html('<i class="bi bi-person-lines-fill mr-2"></i>Create Employee Profile');
        $('#form-method').val('POST');
        $('#form-EmpNo').prop('readonly', false);
        $('#btn-delete').hide();
        $('#btn-save').text('Create Staff').show();
        currentEmpNo = null;
        
        // Active first tab
        $('#tab-general').tab('show');
    });

    // Handle clicking a row in the datagrid
    $('#employee-table tbody').on('click', 'tr', function() {
        const data = employeeTable.row(this).data();
        if (!data) return;

        resetForm();
        currentEmpNo = data.EmpNo;
        
        // Highlight active row
        $('#employee-table tbody tr').removeClass('active-row');
        $(this).addClass('active-row');

        // Fetch employee details via AJAX
        window.startProcessing('LOADING STAFF PROFILE...', 'Retrieving records from mirror tables...');
        $.ajax({
            url: `/hr/employees/${currentEmpNo}`,
            method: 'GET',
            success: function(emp) {
                window.stopProcessing();
                populateForm(emp);
                
                // Toggle mode to Edit
                $('#form-title').html(`<i class="bi bi-person-lines-fill mr-2"></i>Edit Profile: ${emp.EmpNo}`);
                $('#form-method').val('PUT');
                $('#form-EmpNo').prop('readonly', true);
                
                // Show delete button only if Level 4
                if (isDeleteAllowed) {
                    $('#btn-delete').show();
                } else {
                    $('#btn-delete').hide();
                }

                // Show/hide save button based on edit rights
                if (isEditAllowed) {
                    $('#btn-save').text('Save Changes').show();
                    enableFormInputs(true);
                } else {
                    $('#btn-save').hide();
                    enableFormInputs(false); // Lock it completely for Read-only
                }
            },
            error: function(xhr) {
                window.stopProcessing();
                showAlert('danger', 'Error', 'Failed to retrieve profile: ' + (xhr.responseJSON?.error || 'System error'));
            }
        });
    });

    // Form submit save action
    $('#employee-form').on('submit', function(e) {
        e.preventDefault();

        const method = $('#form-method').val();
        const actionText = method === 'POST' ? 'Create Staff Record' : 'Update Staff Profile';
        
        // Force uppercase for non-email fields before validation check
        $('#employee-form input:not(.email-field), #employee-form select, #employee-form textarea').each(function() {
            if ($(this).val()) {
                $(this).val($(this).val().toString().toUpperCase());
            }
        });

        // Prompt E-Signature for Compliance
        window.showESign(actionText, function() {
            window.startProcessing('SAVING RECORDS...', 'Synchronizing local databases & remote legacy SQL Server...');
            
            const formData = $('#employee-form').serialize();
            const url = method === 'POST' ? '{{ route("hr.employees.store") }}' : `/hr/employees/${currentEmpNo}`;

            $.ajax({
                url: url,
                method: 'POST', // Laravel routes require POST with _method spoofing
                data: formData,
                success: function(res) {
                    window.stopProcessing();
                    showSuccessCard('Profile Saved', res.success || 'Profile updated successfully.');
                    employeeTable.ajax.reload(null, false); // Reload without losing paging
                    
                    if (method === 'POST') {
                        resetForm();
                    }
                },
                error: function(xhr) {
                    window.stopProcessing();
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        const errors = xhr.responseJSON.errors;
                        let errorMsg = 'Validation errors:<br>';
                        Object.keys(errors).forEach(key => {
                            errorMsg += `- ${errors[key][0]}<br>`;
                        });
                        showAlert('warning', 'Validation Failed', errorMsg);
                    } else {
                        showAlert('danger', 'Save Error', xhr.responseJSON?.error || 'Failed to save changes.');
                    }
                }
            });
        });
    });

    // Delete Staff Action (Level 04 only)
    $('#btn-delete').click(function() {
        if (!currentEmpNo) return;

        window.showConfirm(
            'Confirm Deletion',
            `Are you sure you want to delete employee ${currentEmpNo}? This action is soft-deleted locally but will mark the legacy SQL record as Resigned.`,
            function() {
                window.showESign('Delete Staff Profile', function() {
                    window.startProcessing('DELETING PROFILE...', 'Syncing termination statuses across servers...');
                    
                    $.ajax({
                        url: `/hr/employees/${currentEmpNo}`,
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'DELETE',
                            esign_purpose: 'Delete Staff Profile'
                        },
                        success: function(res) {
                            window.stopProcessing();
                            showSuccessCard('Profile Deleted', res.success || 'Profile removed successfully.');
                            resetForm();
                            employeeTable.ajax.reload();
                        },
                        error: function(xhr) {
                            window.stopProcessing();
                            showAlert('danger', 'Deletion Error', xhr.responseJSON?.error || 'Failed to delete employee profile.');
                        }
                    });
                });
            }
        );
    });

    // Reset button clicked
    $('#btn-reset').click(function() {
        if (currentEmpNo) {
            // Re-click the active row to restore
            $(`#employee-table tbody tr.active-row`).click();
        } else {
            resetForm();
        }
    });

    // Helper functions
    function resetForm() {
        $('#employee-form')[0].reset();
        $('#employee-form input[type="hidden"]:not([name="_token"]):not(#form-method)').remove();
        $('#employee-form select').val('').trigger('change');
        $('#form-gender').val('');
        $('#form-probation').val('0');
        $('#form-ConfirmStatus').val('PROBATION');
        $('#form-status').val('ACTIVE');
        $('#form-MedicalCheckUp').val('NO');
        $('#form-Parade').val('NO');
        $('#form-EmpNo').prop('readonly', false);
        enableFormInputs(isWriteAllowed);
        
        // Hide delete
        $('#btn-delete').hide();
        $('#employee-table tbody tr').removeClass('active-row');
    }

    function populateForm(emp) {
        Object.keys(emp).forEach(key => {
            const $el = $(`[name="${key}"]`);
            if ($el.length) {
                if ($el.is('select')) {
                    $el.val(emp[key]).trigger('change');
                } else if ($el.attr('type') === 'date') {
                    // format date to YYYY-MM-DD
                    if (emp[key]) {
                        const dateVal = emp[key].substring(0, 10);
                        $el.val(dateVal);
                    } else {
                        $el.val('');
                    }
                } else {
                    $el.val(emp[key]);
                }
            }
        });
    }

    function enableFormInputs(enabled) {
        $('#employee-form input:not(#form-EmpNo), #employee-form select, #employee-form textarea').prop('disabled', !enabled);
    }

    // Initialize page with write locks if read-only
    if (!isWriteAllowed) {
        resetForm();
        enableFormInputs(false);
        $('#btn-save').hide();
    }
});
</script>
@endsection
