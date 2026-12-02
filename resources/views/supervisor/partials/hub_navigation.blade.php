    <!-- BOTTOM SECTION: Full Width 4-Tab Master Navigation Hub -->
    <div class="row row-compact flex-grow-1" style="min-height: 0; display: flex; flex-direction: column;">
        <div class="col-12 col-compact flex-grow-1" style="min-height: 0; display: flex; flex-direction: column;">
            <div class="master-hub-card layout-vertical flex-grow-1" id="dashboardHubCard" style="display: flex; flex-direction: column; margin-bottom: 0px !important; min-height: 0;">
                <!-- Top Right Controls: Admin On-Behalf Supervisor Selection Fields & Layout Switcher -->
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-1.5 flex-wrap" style="border-color: #e2e8f0 !important; gap: 10px; flex-shrink: 0;">
                    <!-- Left Section: HG15 : SUPERIOR TASK CENTER & Admin / Evaluator On-Behalf Supervisor Selection Fields -->
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <span class="font-weight-extrabold" style="font-size: 11.5px; color: #0f172a; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; text-transform: uppercase; letter-spacing: 0.3px;">
                            <i class="bi bi-grid-fill text-primary"></i> HG15 : SUPERIOR TASK CENTER 
                        </span>

                        @if($level >= 4 && ((int)substr(trim(Auth::user()->getALevel('TEVAL')), 0, 2) === 4 || trim(Auth::user()->EmpNo) === 'C2535'))
                        <span style="color: #0f172a; font-weight: 800; font-size: 13px; margin: 0 4px;">|</span>

                        <span class="font-weight-extrabold text-slate-900" style="font-size: 11px; color: #0f172a; display: inline-flex; align-items: center; gap: 4px; letter-spacing: 0.3px;">
                            <i class="bi bi-person-badge-fill text-danger"></i> EVALUATE ON BEHALF:
                        </span>

                        <!-- Employee Number Textbox with Auto-Filter Datalist -->
                        <div class="position-relative" style="width: 130px;">
                            <input type="text" id="admin_sup_empno" list="supervisors_empno_list" 
                                   class="form-control form-control-sm font-weight-bold text-monospace" 
                                   style="font-size: 11px; height: 26px; border: 1.5px solid #dc2626 !important; color: #0f172a; background-color: #ffffff !important; border-radius: 4px;" 
                                   placeholder="Emp No..." 
                                   value="{{ $userProfile->emp_no }}" 
                                   oninput="window.onSupervisorEmpNoType(this.value)" 
                                   onchange="window.onSupervisorSelected(this.value)">
                            <datalist id="supervisors_empno_list">
                                @if(isset($supervisorList))
                                    @foreach($supervisorList as $sup)
                                        <option value="{{ trim($sup->emp_no) }}">{{ trim($sup->name) }} ({{ trim($sup->dept ?? 'DEPT') }})</option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>

                        <!-- Employee Name Textbox with Auto-Filter Datalist -->
                        <div class="position-relative" style="width: 230px;">
                            <input type="text" id="admin_sup_name" list="supervisors_name_list" 
                                   class="form-control form-control-sm font-weight-bold" 
                                   style="font-size: 11px; height: 26px; border: 1.5px solid #dc2626 !important; color: #0f172a; background-color: #ffffff !important; border-radius: 4px;" 
                                   placeholder="Type Employee Name..." 
                                   value="{{ $userProfile->name }}" 
                                   oninput="window.onSupervisorNameType(this.value)" 
                                   onchange="window.onSupervisorNameSelected(this.value)">
                            <datalist id="supervisors_name_list">
                                @if(isset($supervisorList))
                                    @foreach($supervisorList as $sup)
                                        <option value="{{ trim($sup->name) }}" data-empno="{{ trim($sup->emp_no) }}">{{ trim($sup->emp_no) }} - {{ trim($sup->dept ?? 'DEPT') }}</option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>
                        @endif
                    </div>

                    <!-- Layout Switcher Floating Control -->
                    <div>
                        <button type="button" id="btnToggleDashboardLayout" onclick="window.toggleDashboardLayout()" class="btn btn-xs btn-outline-secondary font-weight-bold" style="font-size: 9.5px; padding: 2px 8px; height: 26px; display: inline-flex; align-items: center; gap: 4px; border-radius: 4px; background-color: #fff5f5; border-color: #ef4444; color: #dc2626;">
                            <i class="bi bi-layout-sidebar mr-1"></i> <span id="lblToggleDashboardLayout">Switch to Top Tabs</span>
                        </button>
                    </div>
                </div>
                
                @php
                    $requestedTab = request()->query('tab');
                    
                    // Count pending evaluations in current list
                    $pendingTeeInList = $teeEvaluationsList->filter(function($eval) {
                        $st = strtoupper(trim((string)($eval->status ?? '')));
                        return !in_array($st, ['EVALUATED', 'VERIFIED BY TND']);
                    })->count();

                    // Default to subordinates roster tab
                    $initialTab = 'tab-roster';
                    
                    if ($requestedTab === 'tab-tee' || $requestedTab === 'tee') {
                        // Stay in current tab view if there are still items to evaluate!
                        if ($pendingTeeInList > 0 || ($pendingTeeCount ?? 0) > 0) {
                            $initialTab = 'tab-tee';
                        } else {
                            $initialTab = 'tab-roster';
                        }
                    } elseif ($requestedTab && in_array($requestedTab, ['tab-roster', 'tab-ojt', 'tab-quiz', 'tab-personal'])) {
                        $initialTab = $requestedTab;
                    }
                @endphp

                <div class="dashboard-hub-row">
                    <!-- Left Side: Tabs Column -->
                    <div class="dashboard-hub-nav-col">
                        <ul class="nav nav-tabs nav-tabs-master" id="masterDashboardTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link {{ $initialTab === 'tab-roster' ? 'active' : '' }} d-flex align-items-center" id="tab-roster-link" data-toggle="tab" href="#tab-roster" role="tab">
                                    <i class="bi bi-people-fill text-primary" style="font-size: 20px; line-height: 1;"></i>
                                    <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                        <span class="font-weight-extrabold d-block" style="font-size: 11px; letter-spacing: 0.3px;">SUBORDINATES</span>
                                        <span class="subtext-tab" style="font-size: 9px; opacity: 0.85; font-weight: 700; color: #64748b;">MANAGEMENT</span>
                                    </div>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $initialTab === 'tab-ojt' ? 'active' : '' }} d-flex align-items-center" id="tab-ojt-link" data-toggle="tab" href="#tab-ojt" role="tab">
                                    <i class="bi bi-journal-check text-warning" style="font-size: 20px; line-height: 1;"></i>
                                    <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                        <span class="font-weight-extrabold d-block" style="font-size: 11px; letter-spacing: 0.3px;">OJT ON-JOB</span>
                                        <span class="subtext-tab" style="font-size: 9px; opacity: 0.85; font-weight: 700; color: #64748b;">EVALUATION</span>
                                    </div>
                                    <span class="badge badge-warning px-1.5 py-0.5" id="tab-ojt-badge" style="font-size: 9px; background: #ff9f43; color: #000000; font-weight: 800; border-radius: 3px;">
                                        {{ $pendingOjtCount }}
                                    </span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $initialTab === 'tab-tee' ? 'active' : '' }} d-flex align-items-center" id="tab-tee-link" data-toggle="tab" href="#tab-tee" role="tab">
                                    <i class="bi bi-award-fill text-danger" style="font-size: 20px; line-height: 1;"></i>
                                    <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                        <span class="font-weight-extrabold d-block" style="font-size: 11px; letter-spacing: 0.3px;">TRAINING EFFECTIVENESS</span>
                                        <span class="subtext-tab" style="font-size: 9px; opacity: 0.85; font-weight: 700; color: #64748b;">EVALUATION (TEE)</span>
                                    </div>
                                    <span class="badge badge-danger px-1.5 py-0.5" style="font-size: 9px; font-weight: 800; border-radius: 3px;">
                                        {{ $pendingTeeCount }}
                                    </span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $initialTab === 'tab-quiz' ? 'active' : '' }} d-flex align-items-center" id="tab-quiz-link" data-toggle="tab" href="#tab-quiz" role="tab">
                                    <i class="bi bi-pencil-square text-success" style="font-size: 20px; line-height: 1;"></i>
                                    <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                        <span class="font-weight-extrabold d-block" style="font-size: 11px; letter-spacing: 0.3px;">QUIZ MARK</span>
                                        <span class="subtext-tab" style="font-size: 9px; opacity: 0.85; font-weight: 700; color: #64748b;">FOR TRAINING</span>
                                    </div>
                                    <span class="badge badge-success px-1.5 py-0.5" style="font-size: 9px; background-color: #16a34a; color: #ffffff; font-weight: 800; border-radius: 3px;">
                                        {{ $pendingQuizMarkingCount }}
                                    </span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $initialTab === 'tab-personal' ? 'active' : '' }} d-flex align-items-center" id="tab-personal-link" data-toggle="tab" href="#tab-personal" role="tab">
                                    <i class="bi bi-person-circle text-info" style="font-size: 20px; line-height: 1;"></i>
                                    <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                        <span class="font-weight-extrabold d-block" style="font-size: 11px; letter-spacing: 0.3px;">MY PERSONAL</span>
                                        <span class="subtext-tab" style="font-size: 9px; opacity: 0.85; font-weight: 700; color: #64748b;">TRAINING HISTORY</span>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Right Side: Content Column -->
                    <div class="dashboard-hub-content-col">
                        <div class="tab-content" id="masterDashboardContent">
                    <!-- Tab 1: Subordinates Roster & Management -->
                    <div class="tab-pane fade {{ $initialTab === 'tab-roster' ? 'show active' : '' }}" id="tab-roster" role="tabpanel" style="height: 100%; min-height: 0; flex-direction: column;">
                        @php
                            // Trim emp_no for all subordinates and trainings to avoid trailing spaces from legacy database
                            $subordinates = $subordinates->map(function($item) {
                                $item->emp_no = trim($item->emp_no);
                                return $item;
                            });
                            $subordinateTrainings = $subordinateTrainings->map(function($item) {
                                $item->emp_no = trim($item->emp_no);
                                return $item;
                            });
                            $groupedTrainings = $subordinateTrainings->groupBy('emp_no');
                        @endphp
                        <div class="row row-compact" style="flex-grow: 1; min-height: 0; display: flex; flex-wrap: nowrap; height: 100%;">
                            <!-- Col 1: Subordinate List -->
                            <div class="col-md-6 col-12 col-compact d-flex flex-column" style="height: 100%; min-height: 0;">
                                <div class="card shadow-sm flex-grow-1" style="border: 1px solid #cbd5e1; border-radius: 6px; background-color: #ffffff; display: flex; flex-direction: column; overflow: hidden; min-height: 0; height: 100%;">
                                    <div class="card-header py-2 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-bottom: 1px solid #cbd5e1; flex-shrink: 0; height: 38px; min-height: 38px;">
                                        <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 11px; text-transform: uppercase;">
                                            DEPARTMENT SUBORDINATES
                                        </h6>
                                        <!-- Search Filter Box (Blank by default, autocomplete disabled) -->
                                        <div class="position-relative" style="width: 170px;">
                                            <input type="text" id="subordinateSearchBox" name="no_autofill_sub_search" autocomplete="off" autocomplete="new-password" onkeyup="window.filterSubordinates()" class="form-control form-control-sm pr-4 pl-2.5" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; font-size: 10.5px; font-weight: 700; border-radius: 4px; height: 24px; padding-top: 2px; padding-bottom: 2px;" placeholder="Search...">
                                            <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 5px; font-size: 10px; pointer-events: none;"></i>
                                        </div>
                                    </div>

                                    <div class="card-body p-0 d-flex flex-column flex-grow-1" style="overflow: hidden; min-height: 0;">
                                        <div class="table-responsive flex-grow-1" style="overflow-y: auto; border: none; min-height: 0; height: 100%;">
                                            <table class="light-table" id="subordinateTable">
                                                <thead>
                                                    <tr>
                                                        <th>EMP NO</th>
                                                        <th>SUBORDINATE</th>
                                                        <th class="text-center">QUIZ STATUS</th>
                                                        <th class="text-center">ACTIONS</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="subordinateTableBody">
                                                    @forelse($subordinates as $sub)
                                                        @php
                                                            $subRecords = $subordinateTrainings->where('emp_no', $sub->emp_no);
                                                            $latestRecord = $subRecords->first();
                                                        @endphp
                                                        <tr class="subordinate-row" id="sub-row-{{ $sub->emp_no }}" onclick="window.selectSubordinate('{{ $sub->emp_no }}', '{{ addslashes($sub->name) }}')" style="cursor: pointer;">
                                                            <td class="font-monospace text-primary font-weight-bold" style="font-size: 11px;">{{ $sub->emp_no }}</td>
                                                            <td>
                                                                <div class="font-weight-bold text-slate-900" style="font-size: 12px; line-height: 1.15;">{{ $sub->name }}</div>
                                                                <div class="text-muted font-weight-bold mt-0.5" style="font-size: 9.5px;">{{ $sub->position }}</div>
                                                            </td>
                                                            <td class="text-center">
                                                                @if($latestRecord && $latestRecord->quiz_score !== null)
                                                                    <span class="badge badge-success font-weight-bold px-2 py-0.5" style="font-size: 9.5px;">
                                                                        {{ $latestRecord->quiz_score }}%
                                                                    </span>
                                                                @else
                                                                    <span class="badge badge-secondary font-weight-bold px-2 py-0.5" style="font-size: 9.5px; background: #94a3b8; color: #ffffff;">
                                                                        PENDING
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <div class="btn-group" role="group" style="gap: 4px;">
                                                                    <button type="button" class="btn btn-register-sub"
                                                                            onclick="event.stopPropagation(); window.openRegisterSubordinateModal('{{ $sub->emp_no }}', '{{ addslashes($sub->name) }}');"
                                                                            data-empno="{{ $sub->emp_no }}"
                                                                            data-empname="{{ $sub->name }}"
                                                                            title="Register subordinate for upcoming training">
                                                                        <i class="bi bi-plus-circle"></i> Register
                                                                    </button>

                                                                    <button type="button" class="btn btn-quiz-sub"
                                                                            onclick="event.stopPropagation(); window.openQuizMarkingModal('{{ $sub->emp_no }}', '{{ addslashes($sub->name) }}', '{{ $latestRecord->refnum ?? '' }}', '{{ addslashes($latestRecord->topic ?? 'N/A') }}', '{{ $latestRecord->quiz_score ?? '' }}');"
                                                                            data-empno="{{ $sub->emp_no }}"
                                                                            data-empname="{{ $sub->name }}"
                                                                            data-trs="{{ $latestRecord->refnum ?? '' }}"
                                                                            data-topic="{{ $latestRecord->topic ?? 'N/A' }}"
                                                                            data-score="{{ $latestRecord->quiz_score ?? '' }}"
                                                                            title="Enter or update quiz marks">
                                                                        <i class="bi bi-pencil"></i> Marks
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center py-2 text-slate-600 font-weight-bold">
                                                                No direct department subordinates found.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Listview Footer for Subordinates Directory -->
                                    <div class="card-footer-listview d-flex align-items-center justify-content-between px-3 py-1 border-top flex-shrink-0" style="background-color: #f8fafc; border-top: 1.5px solid #cbd5e1 !important; height: 36px; min-height: 36px; font-size: 10.5px; box-sizing: border-box;">
                                        <div class="d-flex align-items-center" style="gap: 6px; color: #475569; font-weight: 700;">
                                            <i class="bi bi-people-fill text-primary" style="font-size: 13px;"></i>
                                            <span>Free Scroll Subordinates</span>
                                        </div>
                                        <div>
                                            <span class="badge" style="font-size: 9.5px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; padding: 2px 8px; border-radius: 4px;">
                                                <span id="lblSubordinatesFooterCount">{{ $subordinates->count() }}</span> SUBORDINATES
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Col 2: Subordinate Training History -->
                            <div class="col-md-6 col-12 col-compact pl-md-3 mt-3 mt-md-0 d-flex flex-column" style="height: 100%; min-height: 0;">
                                @php
                                    // $groupedTrainings is pre-calculated above with trimmed emp_no
                                @endphp
                                <div id="subordinate-details-panel" class="card shadow-sm flex-grow-1" style="border: 1px solid #cbd5e1; border-radius: 6px; background-color: #ffffff; display: flex; flex-direction: column; overflow: hidden; min-height: 0; height: 100%;">
                                    <div class="card-header py-2 d-flex align-items-center" style="background-color: #f8fafc; border-bottom: 1px solid #cbd5e1; flex-shrink: 0; height: 38px; min-height: 38px;">
                                        <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 11px; text-transform: uppercase;" id="selected-sub-header">
                                            SUBORDINATE TRAINING RECORDS
                                        </h6>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column" style="overflow: hidden; flex-grow: 1; min-height: 0;" id="selected-sub-body">
                                        <!-- Placeholder when nothing is selected -->
                                        <div class="text-center py-5 text-muted my-auto" id="selected-sub-placeholder">
                                            <i class="bi bi-person-lines-fill" style="font-size: 3rem; color: #94a3b8;"></i>
                                            <p class="font-weight-bold mt-2" style="font-size: 12px;">Select a subordinate from the list to view their training history records.</p>
                                        </div>

                                        <!-- Pre-rendered staff records (hidden by default) -->
                                        @foreach($subordinates as $sub)
                                            @php
                                                $staffTrainings = $groupedTrainings->get($sub->emp_no, collect());
                                            @endphp
                                            <div class="staff-records-container d-none flex-column" id="records-{{ $sub->emp_no }}" data-records-count="{{ $staffTrainings->count() }}" style="height: 100%; min-height: 0; display: flex; flex-direction: column;">
                                                <!-- Static Profile Header Container (Moved here so it stays static, only training card moves/scrolls) -->
                                                <div class="p-2 mb-2 staff-profile-header" style="background-color: #eaecef; border: 1px solid #cbd5e1; border-radius: 4px; flex-shrink: 0;">
                                                    <table style="width: 100%; border-collapse: collapse; font-size: 10.5px; line-height: 1.35;">
                                                        <tr>
                                                            <td style="font-weight: 800; color: #475569; width: 90px; text-transform: uppercase; font-size: 9.5px;">Employee No</td>
                                                            <td class="font-monospace font-weight-bold text-primary">: {{ $sub->emp_no }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td style="font-weight: 800; color: #475569; text-transform: uppercase; font-size: 9.5px;">Full Name</td>
                                                            <td class="font-weight-bold text-dark">: {{ $sub->name }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td style="font-weight: 800; color: #475569; text-transform: uppercase; font-size: 9.5px;">Position</td>
                                                            <td class="font-weight-bold text-dark">: {{ $sub->position }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td style="font-weight: 800; color: #475569; text-transform: uppercase; font-size: 9.5px;">Dept / Div</td>
                                                            <td class="font-weight-bold text-dark">: {{ $sub->department }} / {{ $sub->division }}</td>
                                                        </tr>
                                                    </table>
                                                </div>

                                                <h6 class="font-weight-bold text-uppercase text-muted mb-2 flex-shrink-0" style="font-size: 9.5px; letter-spacing: 0.5px;">TRAINING HISTORY RECORDS ({{ $staffTrainings->count() }})</h6>

                                                @if($staffTrainings->isEmpty())
                                                    <p class="text-muted small text-center my-4 font-weight-bold flex-grow-1">No training records found for this subordinate.</p>
                                                @else
                                                    <!-- Scrollable List Container -->
                                                    <div class="list-group flex-grow-1" style="gap: 6px; overflow-y: auto; min-height: 0;">
                                                        @foreach($staffTrainings as $index => $rec)
                                                            <div class="list-group-item p-2 rec-item" style="border: 1px solid #cbd5e1; border-radius: 4px; background-color: #f8fafc; color: #0f172a; margin-bottom: 2px;">
                                                                <div class="d-flex justify-content-between align-items-start mb-0.5">
                                                                    <div>
                                                                        <span class="font-weight-extrabold text-monospace" style="color: #800000; font-size: 10px;">{{ $rec->refnum }}</span>
                                                                        <div class="font-weight-bold text-dark mt-0.5" style="font-size: 11px; line-height: 1.15;">{{ $rec->topic }}</div>
                                                                    </div>

                                                                    <!-- Score Badges -->
                                                                    <div class="text-right flex-shrink-0" style="margin-left: 8px;">
                                                                        @if($rec->quiz_score !== null)
                                                                            <span class="badge badge-success font-weight-bold" style="font-size: 9px; padding: 2px 5px;">Quiz: {{ $rec->quiz_score }}</span>
                                                                        @else
                                                                            <span class="badge badge-secondary font-weight-bold" style="font-size: 9px; padding: 2px 5px; background-color: #94a3b8;">Quiz: PENDING</span>
                                                                        @endif

                                                                        @if(!empty($rec->ojt_no))
                                                                            <div class="mt-1">
                                                                                @if($rec->ojt_score !== null)
                                                                                    <span class="badge badge-info font-weight-bold" style="font-size: 9px; padding: 2px 5px;">OJT: {{ $rec->ojt_score }}% ({{ $rec->ojt_status }})</span>
                                                                                @else
                                                                                    <span class="badge badge-warning font-weight-bold text-dark" style="font-size: 9px; padding: 2px 5px;">OJT: PENDING</span>
                                                                                @endif
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="border-top: 1px dashed #cbd5e1 !important; font-size: 9.5px; color: #475569; line-height: 1;">
                                                                    <div>
                                                                        <i class="bi bi-calendar-event mr-0.5"></i> {{ \Carbon\Carbon::parse($rec->entryin)->format('d M Y') }}
                                                                        <span class="mx-1">|</span>
                                                                        <i class="bi bi-geo-alt mr-0.5"></i> {{ $rec->Venue }}
                                                                    </div>
                                                                    <div>
                                                                        <span class="font-weight-bold text-uppercase" style="font-size: 8.5px; color: {{ $rec->verification_status === 'VERIFIED' ? '#15803d' : '#b45309' }};">
                                                                            {{ $rec->verification_status }}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Listview Footer for Subordinate Training Records -->
                                    <div class="card-footer-listview d-flex align-items-center justify-content-between px-3 py-1 border-top flex-shrink-0" style="background-color: #f8fafc; border-top: 1.5px solid #cbd5e1 !important; height: 36px; min-height: 36px; font-size: 10.5px; box-sizing: border-box;">
                                        <div class="d-flex align-items-center" style="gap: 6px; color: #475569; font-weight: 700;">
                                            <i class="bi bi-clock-history text-primary" style="font-size: 13px;"></i>
                                            <span>Free Scroll Training History</span>
                                        </div>
                                        <div>
                                            <span class="badge" style="font-size: 9.5px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; padding: 2px 8px; border-radius: 4px;">
                                                <span id="lblStaffHistFooterCount">0</span> RECORDS
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: OJT On-Job Evaluation -->
                    <div class="tab-pane fade {{ $initialTab === 'tab-ojt' ? 'show active' : '' }}" id="tab-ojt" role="tabpanel" style="height: 100%; min-height: 0; flex-direction: column;">
                        <div class="card shadow-sm flex-grow-1" style="border: 1px solid #cbd5e1; border-radius: 6px; background-color: #ffffff; display: flex; flex-direction: column; overflow: hidden; min-height: 0; height: 100%;">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-bottom: 1px solid #cbd5e1; flex-shrink: 0; height: 38px; min-height: 38px;">
                                <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 11px; text-transform: uppercase;">
                                    <i class="bi bi-journal-check text-warning mr-1"></i> OJT PRACTICAL EVALUATION LIST
                                </h6>
                                <div class="d-flex align-items-center" style="gap: 8px;">
                                    <a href="{{ route('observation.form', ['mode' => 'blank']) }}" target="_blank" class="btn btn-xs font-weight-bold d-inline-flex align-items-center" style="background-color: #ffffff; color: #004085; border: 1.2px solid #004085; padding: 2px 8px; font-size: 10px; border-radius: 4px;" title="Print Blank Official TND Job Observation Form">
                                        <i class="bi bi-printer mr-1"></i> Blank TND Form
                                    </a>
                                    <span class="badge badge-warning font-weight-bold" id="lblOjtPendingBadge" style="font-size: 9.5px; background: #ff9f43; color: #000000; padding: 3px 8px; border-radius: 4px;">
                                        {{ $pendingOjtCount }} PENDING ASSESSMENTS
                                    </span>
                                </div>
                            </div>
                            <div class="card-body p-0 d-flex flex-column flex-grow-1" style="overflow: hidden; min-height: 0;">
                                <div class="table-responsive flex-grow-1" style="height: 100%; min-height: 0; overflow-y: auto; border: none;">
                                    <table class="light-table">
                                        <thead>
                                            <tr>
                                                <th>EMP NO & SUBORDINATE</th>
                                                <th>TRAINING TOPIC & TRS</th>
                                                <th>SESSION DATE</th>
                                                <th class="text-center">OJT PRACTICAL SCORE</th>
                                                <th class="text-center">OJT STATUS</th>
                                                <th class="text-center">OJT ACTION</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($ojtEvaluationsList as $item)
                                                <tr class="ojt-row" data-trs="{{ $item->refnum }}" data-empno="{{ $item->emp_no }}">
                                                    <td>
                                                        <div class="font-weight-extrabold mb-0.5" style="color: #0f172a !important; font-size: 12px; line-height: 1.2; font-weight: 800 !important;">{{ $item->emp_name }}</div>
                                                        <span class="xx-small font-weight-bold font-monospace" style="color: #475569 !important; font-size: 10px;">{{ $item->emp_no }}</span>
                                                    </td>
                                                    <td>
                                                        <div class="font-weight-extrabold mb-0.5" style="color: #004085 !important; font-size: 12px; line-height: 1.25; font-weight: 800 !important; letter-spacing: 0.1px;">{{ $item->topic }}</div>
                                                        <span class="xx-small font-weight-bold font-monospace" style="color: #475569 !important; font-size: 10px;">{{ $item->refnum }}</span>
                                                    </td>
                                                    <td><span class="font-weight-bold" style="color: #1e293b !important; font-size: 11px; font-weight: 700 !important;">{{ $item->entryin ? \Carbon\Carbon::parse($item->entryin)->format('d M Y') : 'N/A' }}</span></td>
                                                    <td class="text-center font-weight-bold cell-score" style="font-size: 12px; vertical-align: middle;">
                                                        @php
                                                            $hasOjtScore = ($item->ojt_score !== null && $item->ojt_score !== '' && is_numeric($item->ojt_score));
                                                        @endphp
                                                        @if($hasOjtScore)
                                                            <span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 11px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;">
                                                                <i class="bi bi-patch-check-fill text-success"></i> {{ number_format((float)$item->ojt_score, 2) }}%
                                                            </span>
                                                        @elseif($item->verification_status === 'VERIFIED')
                                                            <span class="badge font-weight-bold pulse-warning" style="background-color: #fff7ed !important; color: #b45309 !important; border: 1.5px solid #f97316 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;" title="Awaiting Supervisor OJT Evaluation.">
                                                                <i class="bi bi-exclamation-triangle-fill text-warning"></i> PENDING ASSESSMENT
                                                            </span>
                                                        @else
                                                            <span class="badge font-weight-bold" style="background-color: #f1f5f9 !important; color: #334155 !important; border: 1.5px solid #94a3b8 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;" title="Pending Assessment.">
                                                                <i class="bi bi-hourglass-split text-secondary"></i> PENDING ASSESSMENT
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="text-center cell-status" style="vertical-align: middle;">
                                                        @if($hasOjtScore)
                                                            @php
                                                                $ojtSt = strtoupper(trim((string)($item->ojt_status ?? '')));
                                                                $isComp = in_array($ojtSt, ['COMPETENT', 'PASSED', 'C', '1', 'PASS', 'SATISFACTORY'])
                                                                    || ($ojtSt !== 'NOT_YET_COMPETENT' && (float) $item->ojt_score >= 60);
                                                            @endphp
                                                            @if($isComp)
                                                                <span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;">
                                                                    <i class="bi bi-shield-fill-check text-success"></i> COMPETENT
                                                                </span>
                                                            @else
                                                                <span class="badge font-weight-bold" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1.5px solid #fca5a5 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;">
                                                                    <i class="bi bi-shield-fill-exclamation text-danger"></i> NOT YET COMPETENT
                                                                </span>
                                                            @endif
                                                        @else
                                                            <span class="badge font-weight-bold" style="background-color: #f8fafc !important; color: #475569 !important; border: 1.5px solid #cbd5e1 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;">
                                                                <i class="bi bi-clock-history"></i> PENDING
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="text-center cell-action" style="vertical-align: middle;">
                                                        <div class="ojt-action-group" role="group" aria-label="OJT evaluation actions">
                                                            <div class="ojt-action-state">
                                                                @if($hasOjtScore)
                                                                    <span class="badge font-weight-bold" style="background-color: #f0fdf4 !important; color: #15803d !important; border: 1.5px solid #4ade80 !important; font-size: 10px; padding: 4px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-check-all text-success" style="font-size: 14px;"></i> EVALUATED</span>
                                                                    <button type="button" class="ojt-action ojt-action-glass btn-open-ojt-modal"
                                                                            data-empno="{{ $item->emp_no }}"
                                                                            data-empname="{{ $item->emp_name }}"
                                                                            data-trs="{{ $item->refnum }}"
                                                                            data-topic="{{ $item->topic }}"
                                                                            data-score="{{ $item->ojt_score ?? '' }}"
                                                                            title="Edit Evaluation Score">
                                                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                                                    </button>
                                                                @else
                                                                    <button type="button" class="ojt-action ojt-action-glass btn-open-ojt-modal"
                                                                            data-empno="{{ $item->emp_no }}"
                                                                            data-empname="{{ $item->emp_name }}"
                                                                            data-trs="{{ $item->refnum }}"
                                                                            data-topic="{{ $item->topic }}"
                                                                            data-score="{{ $item->ojt_score ?? '' }}">
                                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Assess
                                                                    </button>
                                                                    <button type="button" class="ojt-action ojt-action-glass ojt-action-primary btn-open-ojt-qr"
                                                                            data-trs="{{ $item->refnum }}"
                                                                            data-supervisor="{{ $userProfile->emp_no }}"
                                                                            data-trainee="{{ $item->emp_no }}"
                                                                            data-empname="{{ $item->emp_name }}"
                                                                            data-topic="{{ $item->topic }}"
                                                                            title="Scan QR code to evaluate on mobile or tablet">
                                                                        <i class="bi bi-qr-code" aria-hidden="true"></i> QR Mobile Eval.
                                                                    </button>
                                                                    <a href="{{ route('observation.form', ['mode' => 'evaluate', 'trs' => $item->refnum, 'emp_no' => $item->emp_no]) }}"
                                                                       target="_blank"
                                                                       class="ojt-action ojt-action-glass ojt-action-primary"
                                                                       title="Open the editable OJT assessment form in a new tab">
                                                                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Evaluate
                                                                    </a>
                                                                @endif
                                                            </div>
                                                            <a href="{{ route('observation.print', ['mode' => 'print', 'trs' => $item->refnum, 'emp_no' => $item->emp_no]) }}"
                                                               target="_blank"
                                                               class="ojt-action ojt-action-print"
                                                               aria-label="Print Official TND Assessment Form"
                                                               title="Print Official TND Assessment Form">
                                                                <i class="bi bi-printer" aria-hidden="true"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-2 text-slate-600 font-weight-bold">
                                                        No pending OJT practical evaluations.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: TEE 6-Month Evaluation -->
                    <div class="tab-pane fade {{ $initialTab === 'tab-tee' ? 'show active' : '' }}" id="tab-tee" role="tabpanel" style="height: 100%; min-height: 0; flex-direction: column;">
                        <div class="d-flex flex-grow-1" style="gap: 15px; width: 100%; height: 100%; min-height: 0;">
                            <!-- Left Side: Staff TEE Listing (37% Width) -->
                            <div id="teeListColumn" class="d-flex flex-column" style="width: 37%; flex-shrink: 0; border-right: 1px solid #cbd5e1; padding-right: 15px; height: 100%; min-height: 0;">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-shrink-0">
                                    <h6 class="text-primary font-weight-bold mb-0" style="font-size: 11px; letter-spacing: 0.5px; text-transform: uppercase;">
                                        <i class="bi bi-list-task mr-1"></i> TEE LISTINGS
                                    </h6>
                                    <span class="badge badge-info" style="font-size: 9px;" id="lblTeeTotalBadge">{{ count($teeEvaluationsList) }} Records</span>
                                </div>

                                <div class="position-relative mb-2 flex-shrink-0">
                                    <input type="text" id="teeListSearchBox" name="no_autofill_tee_search_{{ rand(1000, 9999) }}" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" onkeyup="window.filterTeeList()" oninput="window.filterTeeList()" class="form-control form-control-sm pr-4 pl-2.5 dynamic-search-input" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; font-size: 11px; font-weight: 700; border-radius: 4px; height: 26px;" placeholder="Search staff / ID / topic / TRS...">
                                    <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 6px; font-size: 10.5px; pointer-events: none;"></i>
                                </div>

                                <div class="tee-roster-list" id="teeRosterList" style="flex: 1 1 0; min-height: 0; overflow-y: auto; padding-right: 5px; display: flex; flex-direction: column; gap: 4px;">
                                    @forelse($teeEvaluationsList as $eval)
                                        @php
                                            $isEvaluated = strtoupper($eval->status ?? '') === 'EVALUATED';
                                        @endphp
                                        <div class="tee-staff-card flow-action-card btn-open-tee-form cursor-pointer transition-all flex-shrink-0 {{ $isEvaluated ? 'is-evaluated-tee' : 'is-pending-tee' }}" 
                                             data-id="{{ $eval->teid }}"
                                             data-name="{{ strtolower($eval->fullname ?? '') }}"
                                             data-empno="{{ strtolower($eval->empno ?? '') }}"
                                             data-topic="{{ strtolower($eval->topic ?? '') }}"
                                             data-refnum="{{ strtolower($eval->refnum ?? '') }}">
                                            <div class="flow-badge-code" style="font-size: 9.5px; min-width: 80px; width: 80px; white-space: nowrap; text-transform: uppercase; font-family: monospace; padding: 2px 4px;">
                                                {{ $eval->refnum }}
                                            </div>
                                            <div class="flow-card-body d-flex flex-column align-items-stretch" style="padding: 4px 8px; gap: 2px; flex-grow: 1; min-width: 0;">
                                                <!-- Top row: EmpNo, Name & Status badge (3 lines total in card) -->
                                                <div class="d-flex justify-content-between align-items-center" style="width: 100%;">
                                                    <div style="flex: 1; min-width: 0; padding-right: 5px;">
                                                        <div class="font-weight-bold text-slate-900 text-truncate name-label" style="font-size: 11px; line-height: 1.25;" title="[{{ trim($eval->empno) }}] {{ $eval->fullname }}">
                                                            <span class="text-slate-600 font-monospace mr-1" style="font-size: 9.5px; font-weight: 800;">[{{ trim($eval->empno) }}]</span>
                                                            <span>{{ $eval->fullname }}</span>
                                                        </div>
                                                    </div>
                                                    <div style="flex-shrink: 0;">
                                                        @if($isEvaluated)
                                                            <span class="badge badge-success px-1.5 py-0.5" style="font-size: 7.5px; font-weight: 800; border-radius: 3px; background-color: #dcfce7 !important; color: #15803d !important; border: 1px solid #bbf7d0 !important;">EVALUATED</span>
                                                        @else
                                                            <span class="badge badge-danger px-1.5 py-0.5" style="font-size: 7.5px; font-weight: 800; border-radius: 3px; background-color: #fee2e2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;">PENDING</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <!-- Divider line -->
                                                <div class="border-top" style="border-color: #e2e8f0 !important; margin: 1px 0;"></div>
                                                <!-- Bottom row: Topic & Date -->
                                                <div class="d-flex justify-content-between align-items-center" style="width: 100%;">
                                                    <div style="flex: 1; min-width: 0; padding-right: 5px;">
                                                        <div class="font-weight-bold text-truncate text-slate-700" style="font-size: 9.5px; line-height: 1.15;" title="{{ $eval->topic }}">{{ $eval->topic }}</div>
                                                    </div>
                                                    <div class="text-right" style="flex-shrink: 0;">
                                                        <span class="text-muted" style="font-size: 8.5px; font-weight: 600; white-space: nowrap;">
                                                            <i class="bi bi-calendar-event mr-0.5"></i>{{ $eval->dtissued }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-5 text-muted small font-weight-bold">
                                            No TEE evaluations found.
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Right Side: Evaluation Form (63% Width) -->
                            <div id="teeFormColumn" class="d-flex flex-column flex-grow-1" style="width: 63%; flex-shrink: 0; padding-left: 15px; height: 100%; min-height: 0;">
                                <!-- Placeholder state -->
                                <div id="teePlaceholderCard" class="card flex-column align-items-center justify-content-center text-center p-5 flex-grow-1" 
                                     style="display: flex; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; min-height: 0; height: 100%;">
                                    <div class="rounded-circle bg-light p-4 mb-3" style="border: 2px dashed #94a3b8; background-color: #f1f5f9 !important;">
                                        <i class="bi bi-person-bounding-box text-secondary" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h5 class="font-weight-bold text-slate-850 mb-2" style="font-size: 14px; color: #1e293b;">Select Subordinate to Evaluate</h5>
                                    <p class="text-slate-500 small mb-0 px-4" style="max-width: 360px;">
                                        Click on any staff member from the left list to view their training details and perform the effectiveness evaluation.
                                    </p>
                                </div>

                                <!-- Form View (Hidden by default) -->
                                <div id="teeFormContainer" class="flex-grow-1" style="display: none; height: 100%; min-height: 0; overflow-y: auto; padding: 0px; background: transparent; border-radius: 8px; border: none; zoom: 0.85; -moz-transform: scale(0.85); -moz-transform-origin: 0 0;">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="text-primary font-weight-bold mb-0" style="font-size: 14px;"><i class="bi bi-file-earmark-text mr-1"></i> TEE EVALUATION DETAILS</h6>
                                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold btn-close-tee-form" style="font-size: 10px; padding: 2px 8px; height: 22px; color: #004085; border-color: #004085; font-weight: bold; background: #ffffff;">
                                            <i class="bi bi-x-circle mr-1"></i> Close Form
                                        </button>
                                    </div>
                                    
                                    <form id="evaluationEditForm" action="#" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="full_edit" value="1">
                                        <input type="hidden" name="redirect_to" value="supervisor_dashboard">
                                        <input type="hidden" name="test_level" value="{{ request()->query('test_level', '03') }}">
                                        <input type="hidden" name="supervisor_empno" id="tee_form_supervisor_empno" value="{{ request()->query('supervisor_empno', '') }}">
                                        <input type="hidden" name="active_tab" value="tab-tee">

                                        <!-- PART 1 & 2: LOCKED PRINTED DOCUMENT -->
                                        <div class="printed-document">
                                            <div class="doc-header d-flex justify-content-between align-items-end">
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ asset('ain_logo.png') }}" alt="Ain Medicare Logo" class="mr-3" style="height: 42px; width: auto;">
                                                    <div>
                                                        <div class="doc-title">Training Effectiveness Evaluation</div>
                                                        <div class="small text-muted font-weight-bold" style="letter-spacing: 0.5px;">AIN MEDICARE SDN BHD</div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="doc-label">Ref Number</div>
                                                    <div class="h5 font-weight-bold mb-0" id="tee_refnum">-</div>
                                                </div>
                                            </div>

                                            <div class="section-title">I. Personnel Information</div>
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="doc-label">Employee Number</div>
                                                    <div class="doc-value" id="tee_empno_val">-</div>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="doc-label">Full Name</div>
                                                    <div class="doc-value" id="tee_fullname_val">-</div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="doc-label">Division</div>
                                                    <div class="doc-value" id="tee_div_val">-</div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="doc-label">Department</div>
                                                    <div class="doc-value" id="tee_dept_val">-</div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="doc-label">Section / Unit</div>
                                                    <div class="doc-value" id="tee_sec_val">-</div>
                                                </div>
                                            </div>

                                            <div class="section-title">II. Training Information</div>
                                            <div class="row">
                                                <div class="col-md-9">
                                                    <div class="doc-label">Training Topic</div>
                                                    <div class="doc-value" id="tee_topic_val">-</div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="doc-label">Category</div>
                                                    <div class="doc-value" id="tee_tcategory_val">-</div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="doc-label">Trainer</div>
                                                    <div class="doc-value" id="tee_trainer_val">-</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="doc-label">Evaluation Methodology</div>
                                                    <div class="doc-value font-weight-bold text-primary" id="tee_radiocom_val">-</div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="doc-label">Start Date</div>
                                                    <div class="doc-value" id="tee_entryin_val">-</div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="doc-label">End Date</div>
                                                    <div class="doc-value" id="tee_entryout_val">-</div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="doc-label">Duration</div>
                                                    <div class="doc-value" id="tee_tduration_val">-</div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="doc-label">Result</div>
                                                    <div class="doc-value" id="tee_tresult_val">-</div>
                                                </div>
                                            </div>

                                            <!-- Hidden Inputs for Locked Fields -->
                                            <input type="hidden" name="empno" id="tee_empno_input">
                                            <input type="hidden" name="fullname" id="tee_fullname_input">
                                            <input type="hidden" name="refnum" id="tee_refnum_input">
                                            <input type="hidden" name="trainer_type" id="tee_trainer_type_input">
                                            <input type="hidden" name="trainer_id" id="tee_trainer_id_input">
                                            <input type="hidden" name="trainer_name" id="tee_trainer_name_input">
                                            <input type="hidden" name="div" id="tee_div_input">
                                            <input type="hidden" name="dept" id="tee_dept_input">
                                            <input type="hidden" name="sec" id="tee_sec_input">
                                            <input type="hidden" name="topic" id="tee_topic_input">
                                            <input type="hidden" name="tcategory" id="tee_tcategory_input">
                                            <input type="hidden" name="entryin" id="tee_entryin_input">
                                            <input type="hidden" name="entryout" id="tee_entryout_input">
                                            <input type="hidden" name="tduration" id="tee_tduration_input">
                                            <input type="hidden" name="tresult" id="tee_tresult_input">
                                            <input type="hidden" name="dtissued" id="tee_dtissued_input">
                                            <input type="hidden" name="subsec" id="tee_subsec_input">
                                            <input type="hidden" name="unit" id="tee_unit_input">
                                            <input type="hidden" name="radiocom" id="tee_radiocom_input">
                                        </div>

                                        <!-- PART 3 & 4: EDITABLE DEEP OBSIDIAN -->
                                        <div class="card main-card shadow-lg">
                                            <div class="card-body px-4 pt-4">
                                                <!-- III. EVALUATION SETUP -->
                                                <div class="section-header mt-0">III. Evaluation Setup & Performance Metrics</div>
                                                <div class="row">
                                                    <div class="col-md-4 mb-3">
                                                        <label class="theme-label small">Observation Completion Due Date</label>
                                                        <input name="duedate" id="tee_duedate" type="date" value="" class="form-control form-control-sm theme-input" required>
                                                    </div>
                                                    <div class="col-md-8 mb-3">
                                                        <label class="theme-label small">Current Record Status</label>
                                                        <div class="form-control form-control-sm theme-input bg-dark border-0 text-warning font-weight-bold" style="opacity: 0.85; line-height: 1.5; height: 31px; display: flex; align-items: center;">
                                                            <i class="bi bi-info-circle mr-2"></i> <span id="tee_status_val">-</span> 
                                                            <span class="text-white-50 font-weight-normal ml-2">— Will be updated to 'EVALUATED' upon submission</span>
                                                        </div>
                                                        <input type="hidden" name="status" id="tee_status_input">
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-3 mb-3">
                                                        <label class="theme-label small text-info">Evaluator ID</label>
                                                        <input name="eemp" id="tee_eemp" type="text" value="" class="form-control form-control-sm theme-input font-weight-bold" required>
                                                    </div>
                                                    <div class="col-md-5 mb-3">
                                                        <label class="theme-label small text-info">Evaluator Name</label>
                                                        <input name="ename" id="tee_ename" type="text" value="" class="form-control form-control-sm theme-input font-weight-bold" required>
                                                     </div>
                                                     <div class="col-md-4 mb-3">
                                                        <label class="theme-label small text-info">Evaluator Email</label>
                                                        <input name="eemail" id="tee_eemail" type="email" value="" class="form-control form-control-sm theme-input font-weight-bold" required>
                                                    </div>
                                                </div>

                                                <!-- IV. EFFECTIVENESS RATING -->
                                                <div class="section-header">IV. Effectiveness Rating (1-10 Sliders)</div>
                                                @php
                                                    $ratingsData = [
                                                        ['name' => 'range', 'label' => 'A. Improvement in Knowledge After the Training'],
                                                        ['name' => 'range2', 'label' => 'B. Improvement in Skill After the Training'],
                                                        ['name' => 'range3', 'label' => 'C. Improvement in Delivery & Speed'],
                                                        ['name' => 'range4', 'label' => 'D. Improvement in Initiative and Cooperation'],
                                                        ['name' => 'range5', 'label' => 'E. Improvement in Reduction Error & Rework'],
                                                        ['name' => 'range6', 'label' => 'F. Improvement to Work Quality Output'],
                                                    ];
                                                @endphp
                                                @foreach($ratingsData as $rating)
                                                <div class="form-group row align-items-center rating-row mx-0">
                                                    <label class="col-sm-6 col-form-label small theme-label px-0">{{ $rating['label'] }}</label>
                                                    <div class="col-sm-6">
                                                        <div class="d-flex flex-column">
                                                            <div class="d-flex align-items-center">
                                                                <div class="rating-slider-wrap">
                                                                    <input type="range" class="custom-range rating-range w-100" min="1" max="10" step="1" name="{{ $rating['name'] }}" id="{{ $rating['name'] }}" value="1" list="tickmarks_visible">
                                                                </div>
                                                                <div class="range-value ml-3" id="{{ $rating['name'] }}_val">1</div>
                                                            </div>
                                                            <div class="rating-slider-wrap">
                                                                <div class="range-scale-labels">
                                                                    <span style="left: 0%;">1</span><span style="left: 11.111%;">2</span><span style="left: 22.222%;">3</span><span style="left: 33.333%;">4</span><span style="left: 44.444%;">5</span><span style="left: 55.555%;">6</span><span style="left: 66.666%;">7</span><span style="left: 77.777%;">8</span><span style="left: 88.888%;">9</span><span style="left: 100%;">10</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach

                                                <datalist id="tickmarks_visible">
                                                    @for($i=1; $i<=10; $i++) <option value="{{ $i }}"></option> @endfor
                                                </datalist>

                                                <div class="form-group mt-4">
                                                    <label class="theme-label small">Comments by Evaluator / Superior</label>
                                                    <textarea class="form-control shadow-sm" name="evaluator" id="tee_evaluator" rows="6" 
                                                        style="background-color: #ffffff !important; color: #0f172a !important; font-weight: 600; font-size: 11px; border: 1.5px solid #94a3b8 !important; border-radius: 8px; padding: 15px;"
                                                        placeholder="Enter conclusion and recommendations..."></textarea>
                                                </div>
 
                                                <div class="row align-items-center p-3 border rounded mb-4 theme-section shadow-sm mx-0">
                                                    <div class="col-md-4 text-center border-right" style="border-color: #94a3b8 !important;">
                                                        <h6 class="small text-uppercase mb-1 theme-label">Average Rating</h6>
                                                        <div class="h2 font-weight-bold mb-0 text-primary" id="totaleffective">0.00</div>
                                                        <input type="hidden" name="totaleffective" id="totaleffective_input" value="0.00">
                                                    </div>
                                                    <div class="col-md-8 pl-4">
                                                        <div class="font-weight-bold text-slate-400" id="ratingAlert">
                                                            <i class="bi bi-info-circle mr-2"></i> Set ratings above.
                                                        </div>
                                                    </div>
                                                </div>
 
                                                <div class="form-group mb-4">
                                                    <label class="theme-label small">Remarks by Training & Development (HR Only)</label>
                                                    <textarea class="form-control theme-input" name="remarkhr" id="tee_remarkhr" rows="2" readonly placeholder="This field is blank - will be finalized by TND during final TEE verification."></textarea>
                                                </div>
 
                                                <div class="text-center mt-5 mb-3">
                                                    <button type="submit" class="btn btn-primary btn-lg px-5 font-weight-bold" style="background-color: #004085 !important; border-color: #004085 !important; color: #ffffff !important; box-shadow: 0 4px 12px rgba(0, 64, 133, 0.2);">
                                                        <i class="bi bi-patch-check-fill mr-2"></i> EVALUATE
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 4: Quiz Mark For Training -->
                    <div class="tab-pane fade {{ $initialTab === 'tab-quiz' ? 'show active' : '' }}" id="tab-quiz" role="tabpanel" style="height: 100%; min-height: 0; flex-direction: column;">
                        <div class="row row-compact flex-grow-1" style="height: 100%; min-height: 0;">
                            <!-- Left Column: Latest Training List (col-md-5 col-lg-4) -->
                            <div class="col-md-5 col-lg-4 col-compact border-right pr-md-3 d-flex flex-column" style="height: 100%; min-height: 0;">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-shrink-0">
                                    <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 12.5px;">
                                        <i class="bi bi-list-stars text-primary mr-1"></i> LATEST TRAINING LIST
                                    </h6>
                                    <span class="badge badge-info" style="font-size: 9px;">{{ $latestTrainings->count() }} Sessions</span>
                                </div>

                                <div class="position-relative mb-2 flex-shrink-0">
                                    <input type="text" id="trainingListSearchBox" autocomplete="off" onkeyup="window.filterTrainingList()" class="form-control form-control-sm pr-4 pl-2.5" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; font-size: 11px; font-weight: 700; border-radius: 4px; height: 26px;" placeholder="Search topic / Refnum / Trainer...">
                                    <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 6px; font-size: 10.5px; pointer-events: none;"></i>
                                </div>

                                <div id="latestTrainingsList" style="flex: 1 1 0; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; padding-right: 4px;">
                                    @forelse($latestTrainings as $idx => $t)
                                        <div class="training-session-item session-list-item {{ $idx === 0 ? 'active-session' : '' }}" 
                                             data-trs="{{ $t->refnum }}"
                                             data-topic="{{ strtolower($t->topic) }}"
                                             data-trainer="{{ strtolower($t->Trainer ?? '') }}"
                                             onclick="window.selectTrainingSession('{{ $t->refnum }}', this)">
                                            <div class="mb-2">
                                                <span class="font-weight-extrabold d-block topic-title" style="font-size: 12.5px; line-height: 1.45; color: #0f172a;" title="{{ $t->topic }}">
                                                    {{ $t->topic }}
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top" style="border-color: rgba(203, 213, 225, 0.6) !important;">
                                                <div class="d-flex align-items-center" style="gap: 10px;">
                                                    <strong class="font-monospace trs-code" style="font-size: 11.5px; color: #004085;">{{ $t->refnum }}</strong>
                                                    <span class="session-date font-weight-bold" style="font-size: 10.5px; color: #64748b; white-space: nowrap;">
                                                        <i class="bi bi-calendar-event mr-1" style="font-size: 11px;"></i>{{ $t->entryin }}
                                                    </span>
                                                </div>
                                                <span class="session-trainer font-weight-bold" style="font-size: 10.5px; color: #334155;">
                                                    <i class="bi bi-people-fill mr-1" style="font-size: 11px;"></i>{{ $t->total_attendees }} Attendees
                                                </span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-4 text-muted font-weight-bold" style="font-size: 11px;">
                                            No training sessions found.
                                        </div>
                                    @endforelse
                                </div>

                                <!-- Pagination Control Bar for Training List -->
                                <div class="p-1.5 mt-2 border rounded bg-light d-flex justify-content-between align-items-center flex-shrink-0" style="font-size: 10px; border-color: #cbd5e1 !important; text-transform: uppercase;">
                                    <button class="btn btn-xs btn-outline-secondary font-weight-bold" type="button" onclick="window.prevTrainingPage()" id="btnPrevTrainingPage" style="font-size: 9.5px; padding: 2px 8px; height: 22px; line-height: 1;" disabled>
                                        <i class="bi bi-chevron-left"></i> Prev
                                    </button>
                                    <span id="lblTrainingPageInfo" class="font-weight-bold text-slate-800" style="font-size: 9.5px; font-weight: 700;">Page 1 of 1</span>
                                    <button class="btn btn-xs btn-outline-secondary font-weight-bold" type="button" onclick="window.nextTrainingPage()" id="btnNextTrainingPage" style="font-size: 9.5px; padding: 2px 8px; height: 22px; line-height: 1;">
                                        Next <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Right Column: Attendee Roster & Quiz Marking (col-md-7 col-lg-8) -->
                            <div class="col-md-7 col-lg-8 col-compact pl-md-3 d-flex flex-column" style="height: 100%; min-height: 0;">
                                <div class="p-2.5 mb-2 rounded-lg flex-shrink-0" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap mb-1.5" style="gap: 10px;">
                                        <div style="flex: 1 1 auto; min-width: 0;">
                                            <h6 class="font-weight-extrabold text-slate-900 mb-0" id="selectedTopicTitle" style="font-size: 11.5px; line-height: 1.4; color: #0f172a; letter-spacing: 0.2px;">
                                                SELECT A TRAINING SESSION FROM THE LEFT COLUMN
                                            </h6>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="badge badge-success px-3 py-1.5 font-weight-bold" style="font-size: 11px !important; background-color: #16a34a; letter-spacing: 0.5px; border-radius: 4px;">
                                                <i class="bi bi-shield-check mr-1" style="font-size: 11.5px;"></i> TRAINER MARKING ONLY
                                            </span>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center pt-1.5 border-top" id="selectedTopicMeta" style="border-color: #e2e8f0 !important; font-size: 11px; line-height: 1.4; gap: 14px; color: #475569;">
                                        Trainer Quiz Assessment & Score Entry Panel
                                    </div>
                                </div>

                                <div class="table-responsive flex-grow-1" style="min-height: 0; height: 100%; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px; background-color: #ffffff;">
                                    <table class="light-table" id="quizAttendeeTable">
                                        <thead>
                                            <tr>
                                                <th style="width: 35px;">#</th>
                                                <th>EMP NO & ATTENDEE NAME</th>
                                                <th>DEPARTMENT & POSITION</th>
                                                <th class="text-center" style="width: 120px;">QUIZ SCORE (%)</th>
                                                <th>QUIZ REMARKS</th>
                                                <th class="text-center" style="width: 90px;">ACTION</th>
                                            </tr>
                                        </thead>
                                        <tbody id="quizAttendeeTbody">
                                            <!-- Populated dynamically via JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 5: My Personal Training History & Marks Record -->
                    <div class="tab-pane fade {{ $initialTab === 'tab-personal' ? 'show active' : '' }}" id="tab-personal" role="tabpanel" style="height: 100%; min-height: 0; flex-direction: column;">
                        <div class="history-card d-flex flex-column flex-grow-1" style="height: 100%; min-height: 0;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-1 flex-shrink-0" style="gap: 8px;">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
                                    <div>
                                        <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 14px; color: #0f172a;">
                                            <i class="bi bi-clock-history text-primary mr-1.5"></i> PERSONAL TRAINING HISTORY & MARKS RECORD
                                        </h6>
                                        <span class="xx-small font-weight-bold" style="color: #334155; font-size: 10px;">Viewing all registered, attended, and verified training sessions</span>
                                    </div>

                                    <!-- Thick 3px Vertical Separator Line -->
                                    <div class="mx-3 d-none d-md-block" style="width: 3px; height: 26px; background-color: #94a3b8; border-radius: 2px;"></div>

                                    <!-- Search Filter Box with Right-Aligned Magnifying Glass Icon -->
                                    <div class="position-relative mt-1 mt-md-0" style="width: 230px;">
                                        <input type="text" id="historyFilterBox" name="no_autofill_filter_search_rnd" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" onkeyup="window.filterTrainingHistory()" oninput="window.filterTrainingHistory()" class="form-control form-control-sm pr-4 pl-2.5" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; font-size: 11px; font-weight: 700; border-radius: 4px; height: 26px;" placeholder="Search topic or TRS code...">
                                        <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 6px; font-size: 11px; pointer-events: none;"></i>
                                    </div>
                                </div>
                            </div>

                            <!-- Roster Table (HG08 Standard Visual Hierarchy) -->
                            <div class="table-responsive flex-grow-1" style="min-height: 0; height: 100%; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px; background-color: #ffffff;">
                                <table class="history-table" id="historyTable">
                                    <thead>
                                        <tr>
                                            <th>REF / TRS CODE</th>
                                            <th>TRAINING TITLE & TOPIC</th>
                                            <th>DATE & VENUE</th>
                                            <th>CATEGORY</th>
                                            <th class="text-center">MARKS / QUIZ</th>
                                            <th class="text-center">VERIFICATION STATUS</th>
                                            <th class="text-center">TEE EVALUATION</th>
                                            <th class="text-center">ACTIONS</th>
                                        </tr>
                                    </thead>
                                    <tbody id="historyTableBody">
                                        <!-- Populated dynamically via JS from array -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Card Footer Pagination Bar -->
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 flex-shrink-0" style="border-top: 1px solid #cbd5e1;">
                                <span class="xx-small font-weight-bold" style="color: #334155; font-size: 10.5px;" id="recordCountInfo">
                                    Showing 10 records per page
                                </span>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <button type="button" id="btnPrevPage" class="pag-btn" onclick="window.changeHistoryPage(-1)">
                                        <i class="bi bi-chevron-left"></i> Prev
                                    </button>
                                    <span id="pageIndicator" class="font-weight-bold text-slate-800" style="font-size: 11px; padding: 0 6px;">
                                        Page 1 of 1
                                    </span>
                                    <button type="button" id="btnNextPage" class="pag-btn" onclick="window.changeHistoryPage(1)">
                                        Next <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
