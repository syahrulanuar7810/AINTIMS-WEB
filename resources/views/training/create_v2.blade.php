@extends('layouts.app')

@section('title', __('ui.create_new') . ' ' . __('ui.training'))

@section('styles')
<style>
    /* Remove body-level locking */
    body {
        background-color: #0a0c12 !important;
    }

    /* Position 10px below menu panel (Greeting 36 + Navbar 50 + Gap 10 = 96) */
    .fixed-nav-padding {
        padding-top: 96px !important;
    }

    .clickable-row, .clickable-row * { cursor: pointer !important; transition: 0.2s; }
    .clickable-row:hover { background-color: rgba(255, 159, 67, 0.1) !important; color: #ff9f43 !important; }

    /* Search Results Styling */
    .search-overlay {
        z-index: 1000;
        background-color: #1a1c2c;
        border: 1px solid #ff9f43;
        max-height: 200px;
        overflow-y: auto;
    }

    [data-theme="dark"] .table-dark-sys { background-color: #000000 !important; }

    /* Ensure cards have consistent deep obsidian styling */
    .main-card {
        background-color: #000 !important;
        border: 1px solid rgba(255, 159, 67, 0.2) !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    /* Table-based card styling from Fix_Table.txt */
    .table-layout-card {
        width: 100%;
        /* Removed table-layout: fixed to allow flexible widths */
        border-collapse: collapse;
        color: #fff;
    }
    .table-layout-card td {
        padding: 10px 0;
        vertical-align: middle;
        border: none;
    }
    .table-layout-card td.col-label {
        width: 100px; /* Further reduced for more space */
        font-size: 0.65rem;
        color: #cbd5e1;
        font-weight: 800;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .table-layout-card td:not(.col-label) {
        width: auto;
        padding-left: 10px !important; /* Reduced padding for wider inputs */
    }
    .compact-input {
        background-color: #1a1c2c !important;
        border: 1px solid #444444 !important; /* Solid Light Grey Border */
        color: #fff !important;
        font-size: 0.75rem !important;
        height: 32px !important;
        padding: 4px 12px !important;
        font-weight: 700;
        border-radius: 4px;
        width: 100% !important;
        box-sizing: border-box !important;
        display: block !important;
        color-scheme: dark !important; /* Forces browser native icons to dark mode theme (white icons) */
    }

    /* Override for the Search field to keep it Orange */
    #employee_search_explorer {
        border: 1px solid #ff9f43 !important;
    }

    /* Ensure the calendar icon is always visible and white in dark mode */
    .compact-input::-webkit-calendar-picker-indicator {
        cursor: pointer;
        filter: invert(1); /* Forces the black icon to white */
        opacity: 0.8;
    }
    .compact-input::-webkit-calendar-picker-indicator:hover {
        opacity: 1;
    }
    .flex-gap { display: flex; align-items: center; gap: 5px; width: 100%; } /* Reduced gap */

    /* Stylish Card Header Gradient - Pronounced Dark Blue */
    .card-header-obsidian {
        background: linear-gradient(180deg, #16213e 0%, #000000 100%) !important;
        border-bottom: 1px solid rgba(255, 159, 67, 0.4) !important;
        padding-top: 14px !important;
        padding-bottom: 14px !important;
    }
    .card-header-obsidian h6 {
        color: #ffffff !important;
        text-shadow: 0 2px 4px rgba(0,0,0,0.8);
        letter-spacing: 0.5px;
    }

    #btn_add_participant_explorer.btn-add-list-glow {
        height: 42px !important;
        font-size: 0.85rem !important;
        letter-spacing: 0.5px !important;
        border-radius: 6px !important;
        color: #000 !important;
        background-color: #ff9f43 !important;
        border: 2px solid #ff9f43 !important;
        transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        display: block !important;
        width: 100% !important;
        position: relative !important;
        z-index: 1 !important;
    }

    #btn_add_participant_explorer.btn-add-list-glow:hover,
    .btn-save-training-glow:hover {
        background-color: #ff9f43 !important;
        color: #000 !important;
        transform: scale(1.02) translateY(-1px) !important;
        box-shadow: 0 0 15px #ffea00, 0 0 30px rgba(255, 234, 0, 0.4), 0 5px 15px rgba(0,0,0,0.3) !important;
        border-color: #ffea00 !important;
        filter: brightness(1.1) !important;
        z-index: 10 !important;
    }

    .btn-save-training-glow {
        height: 42px !important;
        font-size: 0.9rem !important;
        letter-spacing: 0.5px !important;
        border-radius: 6px !important;
        transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        border: 2px solid #ff9f43 !important;
    }
1
    #btn_add_participant_explorer.btn-add-list-glow:active,
    .btn-save-training-glow:active {
        transform: scale(0.98) !important;
    }

    #btn_add_participant_explorer.btn-add-list-glow:active {
        transform: scale(0.98) !important;
    }

    /* Highlight dynamic search textboxes with 2pt navy blue border */
    #TName, #Venue {
        border: 2pt solid #004085 !important;
    }
</style>
@endsection

@section('content')
<form action="{{ route('training.session.store') }}" method="POST" id="training-form">
    @csrf
    <div class="container-fluid px-2">
        @include('layouts.user_profile_panel', [
            'code' => 'HT01',
            'title' => 'ADD NEW TRAINING',
            'buttons' => '
                <button type="button" id="btnNew" class="sap-btn" onclick="window.location.reload()"><i class="bi bi-file-earmark-plus"></i> New</button>
                <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
                <button type="submit" id="btnSave" class="sap-btn sap-btn-primary"><i class="bi bi-save"></i> Save</button>
                <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
                <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
                <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])

        <!-- ROW 1: STAFF EXPLORER (Top File Explorer Style) -->
        <div class="row no-gutters mb-3" style="margin-left: -4px; margin-right: -4px;">
            <!-- LEFT COLUMN: TRAINING SETUP & STAFF FINDER -->
            <div style="flex: 0 0 50%; max-width: 50%; padding: 0 4px;">
                <!-- 1. Training Information Card -->
                <div class="card shadow-sm main-card mb-2" style="border: 1px solid rgba(255, 159, 67, 0.2) !important; background-color: #000 !important;">
                    <div class="card-header card-header-obsidian py-2">
                        <h6 class="m-0 font-weight-bold text-white small text-uppercase"><i class="bi bi-info-circle mr-2"></i>1. TRAINING INFORMATION</h6>
                    </div>
                    <div class="card-body p-3">
                        <table class="table-layout-card">
                            <tbody>
                                <!-- Row 1: Training Code -->
                                <tr>
                                    <td class="col-label">TRAINING CODE</td>
                                    <td>
                                        <div class="flex-gap">
                                            <input type="text" class="compact-input text-warning" id="TRS" name="TRS" value="{{ $generatedTRS }}" readonly style="width: 150px !important; flex: 0 0 150px;">
                                            <button class="btn btn-outline-warning btn-sm py-0" type="button" id="btn_generate_trs" style="height: 32px; font-size: 0.65rem; border-color: rgba(255,255,255,0.1) !important;">NEW</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 2: Training Title -->
                                <tr>
                                    <td class="col-label">TRAINING TITLE</td>
                                    <td>
                                        <input type="text" class="compact-input w-100 dynamic-search-input" id="TName" name="TName" value="{{ old('TName') }}" required placeholder="Enter course name...">
                                    </td>
                                </tr>

                                <!-- Row 3: Dates -->
                                <tr>
                                    <td class="col-label">DATES (START/END)</td>
                                    <td>
                                        <div class="flex-gap">
                                            <input type="date" class="compact-input" id="TSDate" name="TSDate" value="{{ old('TSDate') }}" required style="width: 160px !important; flex: 0 0 160px;">
                                            <span class="text-muted small px-1">TO</span>
                                            <input type="date" class="compact-input" id="TEDate" name="TEDate" value="{{ old('TEDate') }}" required style="width: 160px !important; flex: 0 0 160px;">
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 4: Venue -->
                                <tr>
                                    <td class="col-label">VENUE / LOCATION</td>
                                    <td>
                                        <input type="text" class="compact-input dynamic-search-input" id="Venue" name="Venue" value="{{ old('Venue') }}" placeholder="Enter Location...">
                                    </td>
                                </tr>

                                <!-- Row 5: Training Type -->
                                <tr>
                                    <td class="col-label">TRAINING TYPE</td>
                                    <td>
                                        <select class="compact-input" id="TrainerType" name="TrainerType" style="width: 150px !important; flex: 0 0 150px;" required>
                                            <option value="Internal" {{ old('TrainerType') == 'Internal' ? 'selected' : '' }}>INTERNAL</option>
                                            <option value="External" {{ old('TrainerType') == 'External' ? 'selected' : '' }}>EXTERNAL</option>
                                        </select>
                                    </td>
                                </tr>

                                <!-- Row 6: Trainer ID -->
                                <tr>
                                    <td class="col-label">TRAINER ID</td>
                                    <td>
                                        <input type="text" class="compact-input text-info" id="TrainerID" name="TrainerID" value="{{ old('TrainerID') }}" placeholder="EMP NO" style="width: 120px !important;">
                                    </td>
                                </tr>

                                <!-- Row 6b: Trainer Name -->
                                <tr>
                                    <td class="col-label">TRAINER NAME</td>
                                    <td>
                                        <input type="text" class="compact-input" id="Trainer" name="Trainer" value="{{ old('Trainer') }}" placeholder="Enter trainer name..." style="width: 100% !important;">
                                    </td>
                                </tr>

                                <!-- Row 7: Participants Count & TEE -->
                                <tr>
                                    <td class="col-label">PARTICIPANTS COUNT</td>
                                    <td>
                                        <div class="flex-gap">
                                            <input type="number" class="compact-input" id="Target" name="Target" value="{{ old('Target', 0) }}" style="width: 80px !important; flex: 0 0 80px;">
                                            <span class="col-label ml-3" style="width: auto; white-space: nowrap; padding-right: 10px !important;">TEE</span>
                                            <select class="compact-input" id="TEE_Status" name="TEE_Status" style="width: 140px !important; flex: 0 0 140px;" required>
                                                <option value="No" {{ old('TEE_Status') == 'No' ? 'selected' : '' }}>No</option>
                                                <option value="Yes" {{ old('TEE_Status') == 'Yes' ? 'selected' : '' }}>Yes</option>
                                            </select>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 8: Status -->
                                <tr>
                                    <td class="col-label">STATUS</td>
                                    <td>
                                        <select class="compact-input" id="Status" name="Status" style="width: 150px !important; flex: 0 0 150px;" required>
                                            <option value="OPEN" {{ old('Status') == 'OPEN' ? 'selected' : '' }}>OPEN</option>
                                            <option value="CLOSED" {{ old('Status') == 'CLOSED' ? 'selected' : '' }}>CLOSED</option>
                                        </select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Staff Finder Card -->
                <div class="card shadow-sm main-card" style="border: 1px solid rgba(255, 159, 67, 0.2) !important; background-color: #000 !important;">
                    <div class="card-header card-header-obsidian py-2">
                        <h6 class="m-0 font-weight-bold text-warning small text-uppercase"><i class="bi bi-person-search mr-2"></i>2. STAFF FINDER</h6>
                    </div>
                    <div class="card-body p-3">
                        <table class="table-layout-card">
                            <tbody>
                                <!-- Row 1: Search -->
                                <tr>
                                    <td class="col-label">SEARCH</td>
                                    <td>
                                        <div class="position-relative">
                                            <input type="text" id="employee_search_explorer" class="compact-input border-warning" placeholder="Search Emp No or Name..." autocomplete="off" style="border: 1px solid #ff9f43 !important;">
                                            <div id="search_results_explorer" class="search-overlay list-group position-absolute w-100" style="display: none; border: 1px solid #ff9f43; box-shadow: 0 10px 30px rgba(0,0,0,0.8); top: 100%; left: 0; z-index: 1000;"></div>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 2: Full Name -->
                                <tr>
                                    <td class="col-label">FULL NAME</td>
                                    <td>
                                        <input type="text" id="emp_disp_name" class="compact-input" readonly placeholder="...">
                                    </td>
                                </tr>

                                <!-- Row 3: Emp No -->
                                <tr>
                                    <td class="col-label">EMP NO</td>
                                    <td>
                                        <input type="text" id="emp_disp_no" class="compact-input text-warning" style="width: 120px !important;" readonly placeholder="...">
                                    </td>
                                </tr>

                                <!-- Row 3b: Date Joined -->
                                <tr>
                                    <td class="col-label">DATE JOINED</td>
                                    <td>
                                        <input type="text" id="emp_disp_joined" class="compact-input" readonly placeholder="Date joined..." style="width: 100% !important;">
                                    </td>
                                </tr>

                                <!-- Row 4: Department -->
                                <tr>
                                    <td class="col-label">DEPARTMENT</td>
                                    <td>
                                        <input type="text" id="emp_disp_dept" class="compact-input text-info" readonly placeholder="...">
                                    </td>
                                </tr>

                                <!-- Row 5: Position -->
                                <tr>
                                    <td class="col-label">POSITION</td>
                                    <td>
                                        <input type="text" id="emp_disp_pos" class="compact-input" readonly placeholder="...">
                                    </td>
                                </tr>

                                <!-- Row 6: Supervisor -->
                                <tr>
                                    <td class="col-label">SUPERVISOR</td>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 5px;">
                                            <input type="text" id="emp_disp_sup" class="compact-input text-warning" readonly placeholder="Supervisor Name..." style="flex: 3;">
                                            <input type="text" id="emp_disp_sup_email" class="compact-input text-info" readonly placeholder="E-mail..." style="flex: 2;">
                                            <input type="hidden" id="part_super_no">
                                        </div>
                                    </td>
                                </tr>

                                <!-- Row 7: Action Button -->
                                <tr>
                                    <td class="col-label"></td>
                                    <td>
                                        <div class="mt-2">
                                            <button type="button" id="btn_add_participant_explorer" class="btn btn-warning font-weight-bold btn-add-list-glow">
                                                <i class="bi bi-person-plus-fill mr-2"></i> ADD TO LIST
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: PARTICIPANT LIST -->
            <div style="flex: 0 0 50%; max-width: 50%; padding: 0 4px;">
                <div class="card shadow-sm main-card d-flex flex-column h-100" style="border: 1px solid rgba(255, 159, 67, 0.2) !important; background-color: #000 !important;">
                    <div class="card-header card-header-obsidian d-flex justify-content-between align-items-center py-2">
                        <h6 class="m-0 font-weight-bold text-white small text-uppercase"><i class="bi bi-people-fill mr-2"></i>3. PARTICIPANT LIST</h6>
                        <span class="badge bg-warning text-dark font-weight-bold p-2" style="font-size: 0.8rem;">TOTAL: <span id="total_count">0</span></span>
                    </div>
                    <div class="card-body p-0 overflow-auto flex-grow-1">
                        <div class="table-responsive">
                            <table class="table table-dark-sys table-hover mb-0" id="attendance_table">
                                <thead class="bg-black text-muted sticky-top" style="font-size: 0.6rem; font-weight: 800; text-transform: uppercase; z-index: 5;">
                                    <tr>
                                        <th class="border-0 px-3">EMPLOYEE NO</th>
                                        <th class="border-0">NAME</th>
                                        <th class="border-0">DEPARTMENT</th>
                                        <th class="border-0">SUPERVISOR</th>
                                        <th class="border-0 text-center">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="text-center py-5 text-muted italic">No participants added yet. Search staff above and click 'Add'.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="text-end mb-5">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm mr-2 font-weight-bold px-4" style="height: 42px !important; display: inline-flex; align-items: center;">CANCEL</a>
                    <button type="submit" class="btn btn-warning px-5 font-weight-bold text-dark btn-save-training-glow">
                        <i class="bi bi-save2-fill mr-2"></i> {{ __('ui.save_training') }}
                    </button>
                </div>
            </div>
        </div>
        <div id="hidden-participants"></div>
    </div>
</form>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {

    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => { clearTimeout(timeout); func(...args); };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    const empSearch = document.getElementById('employee_search_explorer');
    const searchResults = document.getElementById('search_results_explorer');
    const attendanceTableBody = document.querySelector('#attendance_table tbody');
    const hiddenParticipantsDiv = document.getElementById('hidden-participants');
    const totalCountSpan = document.getElementById('total_count');
    const inputTRS = document.getElementById('TRS');
    const btnGenerateTRS = document.getElementById('btn_generate_trs');

    let participants = [];

    // 1. Staff Finder Search Logic
    empSearch.addEventListener('input', debounce(function(e) {
        const term = e.target.value;
        if (term.length < 2) { searchResults.style.display = 'none'; return; }
        fetch(`/employee/search?term=${encodeURIComponent(term)}`)
            .then(res => res.json())
            .then(data => {
                searchResults.innerHTML = '';
                if (data.length > 0) {
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'list-group-item list-group-item-action bg-dark text-white border-secondary small py-2';
                        div.style.cursor = 'pointer';
                        div.innerHTML = `<strong>${item.empno}</strong> - ${item.empname}`;
                        div.onclick = () => selectEmployee(item.empno);
                        searchResults.appendChild(div);
                    });
                    searchResults.style.display = 'block';
                } else { searchResults.style.display = 'none'; }
            });
    }, 300));

    function selectEmployee(empNo) {
        searchResults.style.display = 'none';
        fetch(`/api/employee/${empNo}/details-full`)
            .then(res => res.json())
            .then(employee => {
                // empSearch.value = employee.name; // Keep typed search term
                document.getElementById('emp_disp_name').value = employee.name;
                document.getElementById('emp_disp_no').value = employee.empno;
                document.getElementById('emp_disp_dept').value = employee.department;
                document.getElementById('emp_disp_pos').value = employee.position;
                document.getElementById('emp_disp_sup').value = employee.supervisor;
                document.getElementById('emp_disp_sup_email').value = employee.supervisor_email || '';
                document.getElementById('part_super_no').value = employee.supercode || '';
                document.getElementById('emp_disp_joined').value = employee.datejoin;
            });
    }

    // 2. Add Participant Logic
    document.getElementById('btn_add_participant_explorer').addEventListener('click', function() {
        const emp_no = document.getElementById('emp_disp_no').value;
        if (!emp_no || emp_no === '...') {
            showAlert('warning', 'Validation', 'Please select a staff member first.');
            return;
        }

        if (participants.find(p => p.emp_no === emp_no)) {
            showAlert('danger', 'Duplicate', 'Staff already in list');
            return;
        }

        participants.push({
            emp_no: emp_no,
            emp_name: document.getElementById('emp_disp_name').value,
            dept_code: document.getElementById('emp_disp_dept').value,
            supervisor_name: document.getElementById('emp_disp_sup').value,
            supervisor_email: document.getElementById('emp_disp_sup_email').value,
            supervisor_no: document.getElementById('part_super_no').value
        });

        renderParticipants();

        // Reset Selector
        empSearch.value = '';
        ['emp_disp_name', 'emp_disp_no', 'emp_disp_dept', 'emp_disp_pos', 'emp_disp_sup', 'emp_disp_sup_email', 'part_super_no', 'emp_disp_joined'].forEach(id => {
            document.getElementById(id).value = '';
        });
        empSearch.focus();
    });

    // 3. Render Participants
    function renderParticipants() {
        attendanceTableBody.innerHTML = '';
        hiddenParticipantsDiv.innerHTML = '';

        if (participants.length === 0) {
            attendanceTableBody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-muted italic">No participants added yet. Search staff above and click \'Add\'.</td></tr>';
            totalCountSpan.textContent = '0';
            return;
        }

        participants.forEach((p, index) => {
            const row = document.createElement('tr');
            row.className = 'clickable-row';
            row.innerHTML = `
                <td class="px-3">${p.emp_no}</td>
                <td>${p.emp_name}</td>
                <td>${p.dept_code}</td>
                <td>
                    <div class="font-weight-bold">${p.supervisor_name}</div>
                    <div class="text-info" style="font-size: 0.65rem;">${p.supervisor_email || ''}</div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeParticipant(${index})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            attendanceTableBody.appendChild(row);

            // Hidden input for form submission
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'participants[]';
            hiddenInput.value = p.emp_no;
            hiddenParticipantsDiv.appendChild(hiddenInput);
        });

        totalCountSpan.textContent = participants.length;
    }

    // 4. Remove Participant
    window.removeParticipant = function(index) {
        participants.splice(index, 1);
        renderParticipants();
    };

    // 5. TRS Generation
    btnGenerateTRS.addEventListener('click', function() {
        fetch('/api/generate-trs')
            .then(res => res.json())
            .then(data => {
                inputTRS.value = data.trs;
            })
            .catch(err => console.error('TRS Generation failed:', err));
    });

    // 5b. Trainer Auto-fill Logic
    const trainerIDInput = document.getElementById('TrainerID');
    const trainerTypeSelect = document.getElementById('TrainerType');
    const trainerNameInput = document.getElementById('Trainer');

    trainerIDInput.addEventListener('change', function() {
        const empNo = this.value.trim();
        const type = trainerTypeSelect.value;

        if (type === 'Internal' && empNo.length > 0) {
            fetch(`/api/employee/${empNo}/details-full`)
                .then(res => {
                    if (!res.ok) throw new Error('Not found');
                    return res.json();
                })
                .then(data => {
                    trainerNameInput.value = data.name;
                    trainerNameInput.classList.add('text-info'); // Visual cue
                })
                .catch(err => {
                    console.error('Trainer fetch failed:', err);
                    trainerNameInput.value = '';
                    trainerNameInput.classList.remove('text-info');
                });
        }
    });

    // Also clear or handle type change
    trainerTypeSelect.addEventListener('change', function() {
        if (this.value === 'External') {
            trainerNameInput.classList.remove('text-info');
        } else if (trainerIDInput.value.trim().length > 0) {
            // Re-trigger if ID already exists
            trainerIDInput.dispatchEvent(new Event('change'));
        }
    });

    // 6. Form Validation
    document.getElementById('training-form').addEventListener('submit', function(e) {
        if (participants.length === 0) {
            e.preventDefault();
            showAlert('warning', 'Validation', 'Please add at least one participant.');
            return;
        }
    });

    // 7. Alert Function
    function showAlert(type, title, message) {
        if (typeof window.showAlert === 'function') {
            window.showAlert(type, title, message);
        } else {
            alert(`${title}: ${message}`);
        }
    }
});
</script>
@endsection