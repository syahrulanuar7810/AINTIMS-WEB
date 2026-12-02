@extends('layouts.app')

@section('title', 'HG05 - TRAINING SESSION REGISTRATION')

@section('program_code', 'HG05')

@section('styles')
<style>
    /* SYSTEM-SPECIFIC COMPACT OVERRIDES */
    body { overflow: hidden; background: var(--bg-body) !important; }

    /* Eliminate Top Gap - Restored to original project standard */
    .reconstructed-container {
        padding-top: 5px !important; 
        padding-left: 15px !important;  
        padding-right: 15px !important;
        min-height: calc(100vh - 105px);
        display: flex;
        flex-direction: column;
    }

    .row-main-layout { display: flex; flex-direction: column; gap: 10px; flex-grow: 1; min-height: 0; }
    .top-op-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; min-height: 0; flex: 1; }

    /* Optimized Column Distribution */
    .left-op-column { display: flex; flex-direction: column; gap: 10px; min-width: 0; min-height: 0; }
    .right-op-column { display: flex; flex-direction: column; gap: 10px; min-width: 0; min-height: 0; }
    .training-setup-card { flex: 1; min-height: 0; display: flex; flex-direction: column; }
    .training-setup-card .card-body { flex: 1; min-height: 0; display: flex; flex-direction: column; }

    /* Glassmorphism & Floating Effects */
    .card {
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3) !important;
        transition: transform 0.3s ease, box-shadow 0.3s ease !important;
    }
    
    [data-theme="light"] .card {
        background: rgba(255, 255, 255, 0.7) !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08) !important;
    }

    [data-theme="light"] .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12) !important;
    }

    /* Standard Card Header for Glass look */
    [data-theme="light"] .card-header {
        background: rgba(255, 255, 255, 0.5) !important;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
    }

    /* Fix Overlapping Icons - Anchored strictly INSIDE the field */
    .date-input-wrapper { position: relative; width: 100%; display: flex; align-items: center; }
    .date-input-wrapper .compact-input { 
        width: 100% !important; 
        padding-right: 25px !important; 
    }
    .date-input-wrapper i { 
        position: absolute; 
        right: 8px; 
        color: #ff9f43; 
        font-size: 0.75rem; 
        pointer-events: none; 
        z-index: 10; 
    }
    
    /* Force hide browser icons */
    .compact-input::-webkit-calendar-picker-indicator {
        display: none !important;
        -webkit-appearance: none;
    }

    /* Duration Inline Fix */
    .duration-row {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 6px !important;
        width: 100%;
    }

    /* High Density Grid - Balanced for one screen */
    .setup-grid {
        display: grid;
        grid-template-columns: 85px 1fr;
        row-gap: 5px;
        column-gap: 10px;
        align-items: center;
        padding-bottom: 5px;
    }
    
    /* Card Padding Standardization */
    .card-body { padding: 10px 12px !important; }
    .main-card { margin-bottom: 6px !important; }

    /* Attendance List Scroll */
    .attendance-scroll-area { 
        flex-grow: 1;
        overflow-y: auto; 
        background-color: rgba(0,0,0,0.3); 
        border-radius: 4px; 
        min-height: 0;
    }
    [data-theme="light"] .attendance-scroll-area { background-color: #f8fafc; border: 1px solid #e2e8f0; }

    [data-theme="light"] .attendance-scroll-area table { color: #000000 !important; }
    [data-theme="light"] .attendance-scroll-area table td { color: #000000 !important; }

    /* Forcibly widen Search Input to match Full Name */
    .search-wrapper {
        position: relative;
        width: 100% !important;
        display: block !important;
    }
    #employee_search_explorer {
        width: 100% !important;
        display: block !important;
    }
    
    .search-overlay {
        z-index: 1000; 
        background-color: var(--bg-card); 
        border: 1px solid #ff9f43; 
        max-height: 150px; 
        overflow-y: auto;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }

    /* Custom Blue Buttons with Black Font & Glow */
    .btn-blue-glow {
        background-color: #00d2ff !important;
        color: #000000 !important;
        border: 1px solid #00b8e6 !important;
        font-weight: 800 !important;
        transition: all 0.3s ease !important;
    }
    .btn-blue-glow:hover {
        background-color: #00d2ff !important;
        color: #000000 !important;
        box-shadow: 0 0 15px rgba(0, 210, 255, 0.8) !important;
        transform: translateY(-1px);
    }
    /* Light Mode Accent Overrides: Orange to Dark Blue */
    [data-theme="light"] .text-warning { color: #004085 !important; }
    [data-theme="light"] .btn-outline-warning { 
        color: #004085 !important; 
        border-color: #004085 !important; 
    }
    [data-theme="light"] .btn-outline-warning:hover { 
        background-color: #004085 !important; 
        color: #ffffff !important; 
    }
    [data-theme="light"] #employee_search_explorer.border-warning {
        border-color: #004085 !important;
    }

    /* Attendance Count Badge Scaling */
    .badge-count-sys {
        font-size: 11px !important;
        padding: 4px 10px !important;
        font-weight: 800 !important;
        border-radius: 4px !important;
    }
    [data-theme="dark"] .badge-count-sys {
        background-color: #ff9f43 !important; /* Vibrant Orange */
        color: #000000 !important;           /* Black text color for high contrast and readability */
    }
    [data-theme="light"] .badge-count-sys {
        background-color: #004085 !important;
        color: #ffffff !important;
    }

    .training-table-area {
        margin-top: 8px;
        border: 1px solid rgba(108, 117, 125, 0.35);
        border-radius: 4px;
        overflow: auto;
        flex: 1;
        min-height: 180px;
        background-color: rgba(0,0,0,0.22);
    }
    [data-theme="light"] .training-table-area { background-color: #f8fafc; }
    .training-table-area th,
    .training-table-area td {
        padding: 5px 7px !important;
        font-size: 10px !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }
    .training-table-area thead th {
        position: sticky;
        top: 0;
        z-index: 4;
        background-color: #11141d;
        color: #cbd5e1 !important;
        border-bottom: 1px solid rgba(108, 117, 125, 0.45) !important;
    }
    [data-theme="light"] .training-table-area thead th {
        background-color: #e2e8f0;
        color: #0f172a !important;
    }
    .status-mini {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 46px;
        min-height: 17px;
        padding: 1px 6px;
        border-radius: 3px;
        font-size: 9px !important;
        font-weight: 800 !important;
    }
    .status-open-mini { background: rgba(14, 165, 233, 0.18); color: #0ea5e9; }
    .status-closed-mini { background: rgba(239, 68, 68, 0.16); color: #ef4444; }

    .sap-btn-group { display: flex; gap: 8px; }
    
    .sap-btn {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-body);
        font-weight: 600;
        font-size: 11.5px;
        padding: 4px 14px;
        border-radius: 4px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase !important;
        height: 28px !important;
        line-height: 1 !important;
    }
    
    .sap-btn:hover {
        background-color: #ff9f43;
        color: #000000;
        border-color: #ff9f43;
        text-decoration: none;
        box-shadow: 0 0 10px rgba(255, 159, 67, 0.4);
    }
    
    .sap-btn:disabled {
        border-color: var(--border-color) !important;
        color: var(--text-muted) !important;
        background-color: rgba(0, 0, 0, 0.05) !important;
        cursor: not-allowed;
    }
    
    .sap-btn-primary { background-color: #ff9f43; color: #000000; border-color: #ff9f43; }
    .sap-btn-primary:hover { background-color: #e08e3a; color: #000000; }
    .sap-btn-danger { border-color: #dc2626; color: #dc2626; }
    .sap-btn-danger:hover { background-color: #dc2626; color: #ffffff; }
    
    @media (max-width: 1100px) {
        body { overflow: auto; }
        .top-op-grid { grid-template-columns: 1fr; }
        .reconstructed-container { min-height: auto; }
    }

    /* Highlight dynamic search textboxes with 2pt navy blue border */
    #TName, #Venue {
        border: 2pt solid #004085 !important;
    }
</style>
@endsection


@section('content')
@php
    $userLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
    $isRestrictedStaff = ($userLevelNum <= 2 || $userLevelNum == 5); 
@endphp

<div class="reconstructed-container">
    @include('layouts.user_profile_panel', [
        'code' => 'HG05',
        'title' => 'TRAINING SESSION REGISTRATION',
        'buttons' => '
            <button type="button" id="btnRegister" class="sap-btn" disabled><i class="bi bi-person-check-fill"></i> Register</button>
            <button type="button" id="btnNew" class="sap-btn" onclick="document.getElementById(\'btn_generate_trs\').click()"><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="document.getElementById(\'training-form\').submit()"><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <form action="{{ route('training.session.store') }}" method="POST" id="training-form" class="h-100">
        @csrf
        <div class="row-main-layout h-100">
            <div class="top-op-grid">
                <div class="left-op-column">
                    <!-- 1. Setup Card -->
                    <div class="card shadow-sm main-card mb-0 training-setup-card">
                    <div class="card-header py-1">
                        <h6 class="m-0 font-weight-bold text-uppercase">
                            <i class="bi bi-info-circle mr-1 text-info"></i> 1. {{ __('ui.training_setup') }}
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="setup-grid">                            
                            <div class="col-label-sys">TRS / PAX</div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" class="compact-input text-warning w-trs" id="TRS" name="TRS" value="{{ $generatedTRS }}" readonly>
                                <button class="btn btn-outline-warning btn-xs ml-1" type="button" id="btn_generate_trs" style="height: 22px;">NEW</button>
                                <span class="text-muted ml-auto mr-1" style="font-size: 9px;">PAX:</span>
                                <input type="number" class="compact-input w-pax" id="Target" name="Target" value="{{ old('Target', $isRestrictedStaff ? 1 : 0) }}" required {{ $isRestrictedStaff ? 'readonly' : '' }}>
                            </div>

                            <div class="col-label-sys">OJT TOPIC</div>
                            <div class="d-flex gap-2">
                                <select class="compact-input text-warning" id="OJTNo" name="OJTNo" style="width: 140px;">
                                    <option value="">- General/None -</option>
                                    @foreach($ojtTopics as $ojt)
                                        <option value="{{ trim($ojt->TopicNo) }}" data-title="{{ trim($ojt->Topic) }}" data-category="{{ trim($ojt->Category) }}" data-trainer="{{ trim($ojt->Trainer) }}">{{ trim($ojt->TopicNo) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" class="compact-input flex-fill dynamic-search-input" id="TName" name="TName" required placeholder="Course title..." value="{{ old('TName') }}">
                            </div>

                            <div class="col-label-sys">DURATION</div>
                            <div class="duration-row">
                                <div class="date-input-wrapper">
                                    <input type="date" class="compact-input" id="TSDate" name="TSDate" required>
                                    <i class="bi bi-calendar-event"></i>
                                </div>   
                                <span class="text-muted" style="font-size: 9px;">TO</span>
                                <div class="date-input-wrapper">
                                    <input type="date" class="compact-input" id="TEDate" name="TEDate" required>
                                    <i class="bi bi-calendar-event"></i>
                                </div>
                            </div>

                            <div class="col-label-sys">TYPE/TEE/STS</div>
                            <div class="d-flex align-items-center gap-2">
                                <select class="compact-input w-type" id="TrainerType" name="TrainerType" required>
                                    <option value="Internal">Internal</option>
                                    <option value="External">External</option>
                                </select>
                                <span class="text-muted xx-small ml-2 mr-1">TEE:</span>
                                <select class="compact-input w-tee" id="TEE_Status" name="TEE_Status" required>
                                    <option value="No">No</option>
                                    <option value="Yes" {{ $isRestrictedStaff ? 'selected' : '' }}>Yes</option>
                                </select>
                                <span class="text-muted xx-small ml-2 mr-1">STATUS:</span>
                                <select class="compact-input w-tee" id="Status" name="Status" required>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <div class="col-label-sys">VENUE</div>
                            <input type="text" class="compact-input dynamic-search-input" id="Venue" name="Venue" placeholder="Location...">

                            <div class="col-label-sys">TRAINER</div>
                            <div class="d-flex align-items-center gap-1">
                                <input type="text" class="compact-input w-id" id="TrainerID" name="TrainerID" placeholder="ID">
                                <input type="text" class="compact-input flex-grow-1" id="Trainer" name="Trainer" required placeholder="Name">
                            </div>
                        </div>

                        <div class="training-table-area">
                            <table class="table table-sm table-hover table-compact mb-0">
                                <thead>
                                    <tr>
                                        <th>TRS</th>
                                        <th>Training Name</th>
                                        <th>Date</th>
                                        <th>Venue</th>
                                        <th class="text-center">PAX</th>
                                        <th class="text-center">Reg</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="training_table_body">
                                    @forelse($recentTrainings as $training)
                                        <tr data-trs="{{ $training->TRS }}">
                                            <td class="text-warning font-weight-bold">{{ $training->TRS }}</td>
                                            <td class="font-weight-bold">{{ $training->TName }}</td>
                                            <td>{{ $training->TSDate ? \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') : '-' }}</td>
                                            <td>{{ $training->Venue ?: '-' }}</td>
                                            <td class="text-center">{{ (int) $training->Target }}</td>
                                            <td class="text-center">{{ (int) $training->Register }}</td>
                                            <td>
                                                <span class="status-mini {{ $training->Status === 'Yes' ? 'status-open-mini' : 'status-closed-mini' }}">
                                                    {{ $training->Status === 'Yes' ? 'OPEN' : 'CLOSED' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="training_table_empty"><td colspan="7" class="text-center py-4 text-muted italic">No training session saved yet</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    </div>
                </div>

                <div class="right-op-column">
                    <div class="card shadow-sm main-card mb-0" style="background: rgba(0,0,0,0.2); border: 1px solid rgba(255, 159, 67, 0.2);">
                        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted xx-small font-weight-bold"><i class="bi bi-clock-history mr-1"></i> {{ __('ui.system_time') ?: 'SYSTEM TIME' }}</span>
                            <div id="live-clock" class="text-warning font-weight-bold" style="font-size: 11px; letter-spacing: 0.8px;">
                                <span><i class="bi bi-calendar3 mr-1"></i> <span id="clock-date">---, -- --- ----</span></span>
                                <span class="ml-3"><i class="bi bi-clock-fill mr-1"></i> <span id="clock-time">--:--:--</span></span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Search Card -->
                    <div class="card shadow-sm main-card flex-grow-1 mb-0">
                    <div class="card-header py-1">
                        <h6 class="m-0 font-weight-bold text-warning text-uppercase">
                            <i class="bi bi-person-search mr-1"></i> 2. Staff Finder
                        </h6>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="setup-grid flex-grow-1">
                            @if(!$isRestrictedStaff)
                            <div class="col-label-sys text-warning">{{ __('ui.search') }}</div>
                            <div class="search-wrapper">
                                <input type="text" id="employee_search_explorer" class="compact-input border-warning" placeholder="{{ __('ui.search_placeholder') }}">
                                <div id="search_results_explorer" class="search-overlay list-group position-absolute w-100" style="display: none; z-index: 100;"></div>
                            </div>
                            @endif

                            <div class="col-label-sys">{{ __('ui.full_name') }}</div>
                            <input type="text" id="emp_disp_name" class="compact-input" readonly value="{{ $employeeData->name ?? '' }}">
                            
                            <div class="col-label-sys">{{ __('ui.id') }} / {{ __('ui.department') }}</div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="emp_disp_no" class="compact-input text-warning w-trs" readonly value="{{ $employeeData->empno ?? '' }}">
                                <input type="text" id="emp_disp_dept" class="compact-input text-info flex-grow-1" readonly value="{{ $employeeData->department ?? '' }}">
                            </div>

                            <div class="col-label-sys">{{ __('ui.supervisor') }} & E-MAIL</div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="emp_disp_sup" class="compact-input text-warning" style="flex: 3;" readonly value="{{ $employeeData->supervisor ?? '' }}">
                                <input type="text" id="emp_disp_sup_email" class="compact-input text-info" style="flex: 2;" readonly placeholder="Supervisor Email..." value="{{ $employeeData->supervisor_email ?? '' }}">
                            </div>
                            
                            <input type="hidden" id="part_super_no" value="{{ $employeeData->supercode ?? '' }}">
                        </div>
                        
                        <div class="pt-2 border-top border-secondary mt-auto d-flex align-items-center justify-content-between">
                            @if($isRestrictedStaff)
                                <span class="text-muted xx-small font-italic">{{ __('ui.self_entry_mode') ?: 'Self-Entry Mode' }}: {{ __('ui.authorized_self_record') ?: 'You are only authorized to add your own record to this session.' }}</span>
                            @else
                                <span></span>
                            @endif
                            <button type="button" id="btn_add_participant_explorer" class="btn btn-blue-glow font-weight-bold xx-small py-1 px-3">
                                <i class="bi bi-person-plus-fill mr-1"></i> {{ __('ui.add_to_list') }}
                            </button>
                        </div>
                    </div>
                    </div>

                    <!-- 3. Attendance List -->
                    <div class="card shadow-sm main-card flex-grow-1 d-flex flex-column mb-0">
                    <div class="card-header bg-black d-flex justify-content-between align-items-center py-1">
                        <h6 class="m-0 font-weight-bold text-uppercase">
                            <i class="bi bi-layers-half mr-1 text-success"></i> 3. {{ __('ui.attendance_list') }}
                        </h6>
                        <span class="badge badge-count-sys bg-warning text-dark py-1">{{ __('ui.count') }}: <span id="total_count">0</span></span>
                    </div>                 

                    <div class="card-body p-0 flex-grow-1 d-flex flex-column overflow-hidden">
                        <div class="attendance-scroll-area">
                            <table class="table table-sm table-hover table-compact mb-0">
                                <thead class="bg-black sticky-top" style="z-index: 10;">
                                    <tr class="text-muted border-bottom border-secondary">
                                        <th class="border-0 px-2" style="width: 75px;">{{ __('ui.emp_no') }}</th>
                                        <th class="border-0">{{ __('ui.name') }}</th>
                                        <th class="border-0">{{ __('ui.jabatan') }}</th>
                                        <th class="border-0">{{ __('ui.supervisor') }}</th>
                                        <th class="border-0 text-center" style="width: 65px;">{{ __('ui.action') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="attendance_table_body">
                                    <tr><td colspan="5" class="text-center py-5 text-muted italic">{{ __('ui.no_participants_added') }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-black border-top border-secondary p-1 px-2 d-flex justify-content-between align-items-center">
                        @if($isRestrictedStaff)
                            <span class="text-info font-weight-bold font-italic" style="font-size: 9px;">{{ __('ui.self_entry_mode') ?: 'Self-Entry Mode' }}</span>
                        @else
                            <span></span>
                        @endif
                        <button type="submit" class="btn btn-blue-glow font-weight-bold xx-small py-1 px-4">
                            <i class="bi bi-save2-fill mr-1"></i> {{ __('ui.save_training') }}
                        </button>
                    </div>
                    </div>
                </div>
            </div>
        </div>
        <div id="hidden-participants"></div>
    </form>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // 0. Live Clock Logic
    function updateClock() {
        const now = new Date();
        const dateOptions = { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' };
        const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
        $('#clock-date').text(now.toLocaleDateString('en-GB', dateOptions).toUpperCase());
        $('#clock-time').text(now.toLocaleTimeString('en-GB', timeOptions));
    }
    setInterval(updateClock, 1000);
    updateClock();

    const $empSearch = $('#employee_search_explorer');
    const $searchResults = $('#search_results_explorer');
    const $attendanceTableBody = $('#attendance_table_body');
    const $hiddenParticipantsDiv = $('#hidden-participants');
    const $totalCountSpan = $('#total_count');
    const $inputTRS = $('#TRS');
    const $btnGenerateTRS = $('#btn_generate_trs');
    const $trainingTableBody = $('#training_table_body');
    
    const isRestricted = "{{ $isRestrictedStaff ? 'true' : 'false' }}" === 'true';
    let participants = [];

    // 1. Staff Finder Search Logic - Hardened
    if ($empSearch.length) {
        $empSearch.on('input', function() {
            const term = $(this).val().trim();
            if (term.length < 2) { $searchResults.empty().hide(); return; }
            
            $searchResults.html('<div class="list-group-item bg-card text-muted">Searching...</div>').show();

            $.get(`/employee/search?term=${encodeURIComponent(term)}`, function(data) {
                $searchResults.empty();
                if (data && data.length > 0) {
                    data.forEach(item => {
                        const empNo = item.EmpNo || item.empno;
                        const empName = item.EmpName || item.empname;
                        const $div = $('<div>')
                            .addClass('list-group-item list-group-item-action bg-card text-inherit border-secondary py-1')
                            .css('cursor', 'pointer')
                            .html(`<strong>${empNo}</strong> - ${empName}`)
                            .on('click', function() { selectEmployee(empNo); });
                        $searchResults.append($div);
                    });
                    $searchResults.show();
                } else {
                    $searchResults.html('<div class="list-group-item bg-card text-muted">No results</div>').show();
                }
            }).fail(() => { $searchResults.hide(); });
        });
    }

    function selectEmployee(empNo) {
        $searchResults.empty().hide();
        $.get(`/api/employee/${empNo}/details-full`, function(employee) {
            $('#emp_disp_name').val(employee.name);
            $('#emp_disp_no').val(employee.empno);
            $('#emp_disp_dept').val(employee.department);
            $('#emp_disp_sup').val(employee.supervisor);
            $('#emp_disp_sup_email').val(employee.supervisor_email || '');
            $('#part_super_no').val(employee.supercode || '');
        });
    }

    // 2. Add Participant Logic
    $('#btn_add_participant_explorer').on('click', function() {
        const emp_no = ($('#emp_disp_no').val() || '').trim();
        const emp_name = ($('#emp_disp_name').val() || '').trim();
        const dept_code = ($('#emp_disp_dept').val() || '').trim();
        const supervisor_name = ($('#emp_disp_sup').val() || '').trim();
        const supervisor_email = ($('#emp_disp_sup_email').val() || '').trim();
        const supervisor_no = ($('#part_super_no').val() || '').trim();

        if (!emp_no || emp_no === '') {
            showAlert('warning', 'Validation', 'Select staff member.');
            return;
        }

        if (participants.find(p => p.emp_no === emp_no)) {
            showAlert('info', 'Duplicate', 'Already in list.');
            return;
        }

        participants.push({
            emp_no: emp_no,
            emp_name: emp_name,
            dept_code: dept_code,
            supervisor_name: supervisor_name,
            supervisor_email: supervisor_email,
            supervisor_no: supervisor_no
        });

        renderParticipants();
        
        if (!isRestricted) {
            $empSearch.val('');
            $('#emp_disp_name, #emp_disp_no, #emp_disp_dept, #emp_disp_sup, #emp_disp_sup_email, #part_super_no').val('');
            $empSearch.focus();
        } else {
            showAlert('success', 'Added', 'Listed.');
        }
    });

    function renderParticipants() {
        $hiddenParticipantsDiv.empty();

        if (participants.length === 0) {
            $attendanceTableBody.html('<tr><td colspan="5" class="text-center py-5 text-muted italic">No Staff Added</td></tr>');
            $totalCountSpan.text('0');
        } else {
            $attendanceTableBody.empty();
            participants.forEach((p, index) => {
                const row = `
                    <tr class="clickable-row">
                        <td class="text-warning py-1">${p.emp_no}</td>
                        <td class="py-1">${p.emp_name}</td>
                        <td class="text-info py-1">${p.dept_code}</td>
                        <td class="text-muted py-1">
                            <div class="font-weight-bold">${p.supervisor_name}</div>
                            <div class="text-info" style="font-size: 0.65rem;">${p.supervisor_email || ''}</div>
                        </td>
                        <td class="text-center py-1">
                            ${!isRestricted ? '<i class="bi bi-x-circle text-danger btn-remove" data-index="' + index + '" style="cursor: pointer;"></i>' : '<i class="bi bi-lock-fill text-muted"></i>'}
                        </td>
                    </tr>
                `;
                $attendanceTableBody.append(row);
                $hiddenParticipantsDiv.append(`<input type="hidden" name="participants[]" value="${p.emp_no}">`);
            });
            $totalCountSpan.text(participants.length);
            $('.btn-remove').on('click', function() {
                participants.splice($(this).data('index'), 1);
                renderParticipants();
            });
        }
    }

    function formatDateForTable(value) {
        if (!value) return '-';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return date.toLocaleDateString('en-GB');
    }

    function upsertTrainingRow(training) {
        if (!training || !training.TRS) return;

        $('#training_table_empty').remove();
        $trainingTableBody.find(`tr[data-trs="${training.TRS}"]`).remove();

        const statusOpen = training.Status === 'Yes' || training.Status === 'OPEN';
        const statusLabel = statusOpen ? 'OPEN' : 'CLOSED';
        const statusClass = statusOpen ? 'status-open-mini' : 'status-closed-mini';

        const row = `
            <tr data-trs="${training.TRS}" class="table-success">
                <td class="text-warning font-weight-bold">${training.TRS}</td>
                <td class="font-weight-bold">${training.TName || '-'}</td>
                <td>${formatDateForTable(training.TSDate)}</td>
                <td>${training.Venue || '-'}</td>
                <td class="text-center">${training.Target || 0}</td>
                <td class="text-center">${training.Register || 0}</td>
                <td><span class="status-mini ${statusClass}">${statusLabel}</span></td>
            </tr>
        `;

        $trainingTableBody.prepend(row);
        setTimeout(() => {
            $trainingTableBody.find(`tr[data-trs="${training.TRS}"]`).removeClass('table-success');
        }, 2200);
    }

    $btnGenerateTRS.on('click', function() {
        $btnGenerateTRS.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        $.get("{{ route('training.new_trs') }}", function(data) {
            if (data.trs) $inputTRS.val(data.trs);
        }).always(() => $btnGenerateTRS.prop('disabled', false).text("NEW"));
    });

    $('#TrainerID').on('change', function() {
        const empNo = $(this).val().trim();
        if ($('#TrainerType').val() === 'Internal' && empNo.length > 0) {
            $.get(`/api/employee/${empNo}/details-full`, function(data) {
                $('#Trainer').val(data.name).addClass('text-info');
            }).fail(() => $('#Trainer').val('').removeClass('text-info'));
        }
    });

    // OJT Topic auto-populate logic
    $('#OJTNo').on('change', function() {
        const opt = $(this).find('option:selected');
        if(opt.val()) {
            $('#TName').val(opt.data('title'));
            const cat = opt.data('category');
            if (cat === 'INTERNAL' || cat === 'OJT') {
                $('#TrainerType').val('Internal').trigger('change');
            } else if (cat === 'EXTERNAL') {
                $('#TrainerType').val('External').trigger('change');
            }
            if(opt.data('trainer')) {
                $('#Trainer').val(opt.data('trainer'));
            }
        }
    });

    // AUTO-TEE logic for External training
    $('#TrainerType').on('change', function() {
        if ($(this).val() === 'External') {
            $('#TEE_Status').val('Yes');
        }
    });

    $('#training-form').on('submit', function(e) {
        e.preventDefault();

        const $submitBtn = $('#training-form').find('button[type="submit"]');
        $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span>SAVING...');
        
        // Start Global Progress Overlay
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('CREATING TRAINING...', 'Synchronizing with legacy system. Please wait.');
        }

        $.ajax({
            url: $('#training-form').attr('action'),
            method: 'POST',
            data: $('#training-form').serialize(),
            success: function(data) {
                if (data.success) {
                    showSuccessCard('Success', data.message);
                    $('#training-form')[0].reset();
                    participants = [];
                    renderParticipants();
                    upsertTrainingRow(data.training);
                    if (data.next_trs) $inputTRS.val(data.next_trs);
                    const today = new Date().toISOString().split('T')[0];
                    $('#TSDate, #TEDate').val(today);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else { showAlert('danger', 'Error', data.message); }
            },
            error: function(xhr) { 
                let errorMsg = 'System Error';
                try { const response = JSON.parse(xhr.responseText); if (response.message) errorMsg = response.message; } catch(e) {}
                showAlert('danger', 'Error', errorMsg); 
            },
            complete: function() { 
                $submitBtn.prop('disabled', false).html('<i class="bi bi-save2-fill mr-1"></i> Save Training'); 
                // Stop Global Progress Overlay
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
            }
        });
    });

    $('#TSDate, #TEDate').on('click', function() {
        if (typeof this.showPicker === 'function') this.showPicker();
    });
    
    $(document).on('click', function(e) {
        if (!$empSearch.is(e.target) && !$('#search_results_explorer').is(e.target)) {
            $('#search_results_explorer').hide();
        }
    });
});
</script>
@endsection
