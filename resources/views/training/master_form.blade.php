@extends('layouts.app')

@section('title', 'Full Evaluation Form')

@section('styles')
<style>
    .rating-row { border-bottom: 1px solid var(--border-color); padding: 15px 0; }
    .range-value { font-weight: 800; font-size: 1.2rem; min-width: 40px; text-align: center; color: #004085; }
    .custom-range { 
        height: 1.5rem; 
        padding: 0; 
        background: transparent; 
        cursor: pointer;
        width: calc(100% + 14px) !important;
        margin-left: -7px !important;
        margin-right: -7px !important;
        -webkit-appearance: none;
        appearance: none;
    }
    
    .rating-slider-wrap {
        width: calc(100% - 52px);
        min-width: 0;
    }
    .range-scale-labels {
        position: relative;
        height: 16px;
        margin-top: 4px;
        font-size: 0.7rem;
        color: var(--text-muted);
        font-weight: 700;
        letter-spacing: 0;
        padding: 0 1px; /* Minimal padding for precise alignment */
    }
    .range-scale-labels span {
        position: absolute;
        top: 0;
        transform: translateX(-50%);
        line-height: 1;
    }
    
    .custom-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 16px;
        height: 16px;
        margin-top: -6px;
        border-radius: 50%;
        background: #ff9f43;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(255, 159, 67, 0.25);
    }
    .custom-range::-moz-range-thumb {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ff9f43;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(255, 159, 67, 0.25);
    }
    .custom-range::-webkit-slider-runnable-track {
        height: 4px;
        background: var(--border-color);
        border-radius: 999px;
    }
    .custom-range::-moz-range-track {
        height: 4px;
        background: var(--border-color);
        border-radius: 999px;
    }
    
    .main-card { 
        background-color: var(--bg-card) !important; 
        border: 1px solid var(--border-color) !important; 
        color: var(--text-body) !important;
        max-width: 900px;
        margin: 0 auto;
        border-radius: 8px !important;
    }
    .card-body { background-color: var(--bg-card) !important; }
    
    .section-header { 
        background: var(--table-hover); 
        color: var(--accent-greeting);
        padding: 10px 15px; 
        margin: 25px 0 15px 0; 
        font-weight: 800; 
        border-left: 5px solid #ff9f43;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }

    [data-theme="dark"] .section-header {
        background: #161b22;
        color: #58a6ff;
    }

    .theme-label { color: var(--text-muted) !important; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; }
    
    .theme-input { 
        background-color: var(--input-bg) !important;
        color: var(--input-text) !important; 
        border: 1px solid var(--input-border) !important; 
        transition: all 0.2s ease;
    }
    
    [data-theme="dark"] .theme-input {
        background-color: #1a1c2c !important; /* Deep Dark Purple/Blue for Dark Mode */
    }

    .theme-input:focus {
        border-color: #ff9f43 !important;
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.2) !important;
    }
    
    .rating-row { border-bottom: 1px solid var(--border-color); padding: 15px 0; }
    
    .theme-section {
        background-color: var(--table-hover) !important;
        border: 1px solid var(--border-color) !important;
    }

    .sap-btn-group { display: flex; gap: 8px; }
    
    .sap-btn {
        background-color: #ffffff !important;
        border: 1.5px solid #004085 !important;
        color: #004085 !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        padding: 4px 14px !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
        height: 28px !important;
        line-height: 1 !important;
    }
    
    .sap-btn:hover:not(:disabled) {
        background-color: #004085 !important;
        border-color: #dc2626 !important;
        color: #ffffff !important;
        text-decoration: none !important;
        box-shadow: 0 0 10px rgba(220, 38, 38, 0.5) !important;
    }
    
    .sap-btn:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
    }
    
    .sap-btn-primary { background-color: #ffffff !important; color: #004085 !important; border-color: #004085 !important; }
    .sap-btn-primary:hover:not(:disabled) { background-color: #004085 !important; border-color: #dc2626 !important; color: #ffffff !important; box-shadow: 0 0 10px rgba(220, 38, 38, 0.5) !important; }
    .sap-btn-danger { border-color: #dc2626 !important; color: #dc2626 !important; background-color: #ffffff !important; }
    .sap-btn-danger:hover:not(:disabled) { background-color: #dc2626 !important; border-color: #dc2626 !important; color: #ffffff !important; box-shadow: 0 0 10px rgba(220, 38, 38, 0.6) !important; }
</style>
@endsection

@section('content')
<div class="row justify-content-center pb-5">
    <div class="col-xl-9 col-lg-10 col-md-11">
        @include('layouts.user_profile_panel', [
            'code' => 'HT03',
            'title' => 'TEE EVALUATION FORM MASTER',
            'buttons' => '
                <button type="button" id="btnRegister" class="sap-btn" disabled><i class="bi bi-person-check-fill"></i> Register</button>
                <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
                <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
                <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="document.getElementById(\'evaluationForm\').submit()"><i class="bi bi-save"></i> Save</button>
                <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
                <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
                <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])

        <div class="card shadow main-card">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-file-earmark-ruled mr-2"></i> {{ __('ui.evaluation_form_title') ?: 'Training Effectiveness Evaluation (Full Form)' }}</h5>
                <span class="badge badge-light px-3">{{ __('ui.master_entry_mode') ?: 'Master Entry Mode' }}</span>
            </div>
            
            <div class="card-body px-4">
                <form action="{{ route('evaluations.store') }}" method="POST" id="evaluationForm">
                    @csrf

                    <!-- 1. PERSONNEL INFORMATION -->
                    <div class="section-header mt-0">1. {{ __('ui.personnel_info') }}</div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.employee_no') }}</label>
                            <div class="position-relative">
                                <input type="text" id="empno_search" name="empno" class="form-control font-weight-bold theme-input" placeholder="{{ __('ui.search_placeholder') }}" required autocomplete="off">
                                <div id="emp_search_results" class="search-overlay list-group position-absolute w-100 shadow-lg" style="display: none; z-index: 1000; top: 100%;"></div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="theme-label small">{{ __('ui.name') }}</label>
                            <input type="text" id="fullname" name="fullname" class="form-control form-control-sm theme-input" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.ref_num') }}</label>
                            <input type="text" name="refnum" class="form-control form-control-sm theme-input font-weight-bold" placeholder="Auto-generated if blank">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.division') ?: 'Division' }}</label>
                            <input type="text" id="div" name="div" class="form-control form-control-sm theme-input" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.department') }}</label>
                            <input type="text" id="dept" name="dept" class="form-control form-control-sm theme-input" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.section') }} / {{ __('ui.unit') ?: 'Unit' }}</label>
                            <input type="text" id="sec" name="sec" class="form-control form-control-sm theme-input">
                        </div>
                    </div>

                    <!-- 2. TRAINING INFORMATION -->
                    <div class="section-header">2. {{ __('ui.training_info') }}</div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="theme-label small">{{ __('ui.search_training_repo') ?: 'Search Global Training Repository (TRS or Title)' }}</label>
                            <div class="position-relative">
                                <input type="text" id="global_training_search" class="form-control form-control-sm theme-input border-primary font-weight-bold" placeholder="{{ __('ui.search_repo_placeholder') ?: 'Search any training session recorded in the system...' }}" autocomplete="off">
                                <div id="global_topic_results" class="search-overlay list-group position-absolute w-100 shadow-lg" style="display: none; z-index: 1000; top: 100%;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="theme-label small">{{ __('ui.training_title') }}</label>
                            <input id="topic" name="topic" type="text" class="form-control form-control-sm theme-input font-weight-bold" required placeholder="{{ __('ui.course_title_placeholder') }}">
                            <small class="text-muted italic">{{ __('ui.manual_input_hint') ?: 'Manual input allowed if not found in records.' }}</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.category') }}</label>
                            <select name="radiocom2" id="tcategory" class="form-control form-control-sm theme-input">
                                <option value="Internal">{{ __('ui.internal') }}</option>
                                <option value="External">{{ __('ui.external') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.start_date') }}</label>
                            <input id="entryin" name="entryin" type="date" class="form-control form-control-sm theme-input" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.end_date') }}</label>
                            <input id="entryout" name="entryout" type="date" class="form-control form-control-sm theme-input" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.duration') }}</label>
                            <input id="tduration" name="tduration" type="text" class="form-control form-control-sm theme-input" placeholder="e.g. 2 Days">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.training_result') }}</label>
                            <select name="tresult" id="tresult" class="form-control form-control-sm theme-input">
                                <option value="Passed">Passed</option>
                                <option value="Failed">Failed</option>
                                <option value="N/A">N/A</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 mb-3">
                            <label class="theme-label small">{{ __('ui.trainer_type') ?: 'Trainer Type' }}</label>
                            <select id="trainer_type" name="trainer_type" class="form-control form-control-sm theme-input">
                                <option value="Internal">INTERNAL</option>
                                <option value="External">EXTERNAL</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small">{{ __('ui.trainer_id') ?: 'Trainer ID' }}</label>
                            <input id="trainer_id" name="trainer_id" type="text" class="form-control form-control-sm theme-input" placeholder="EMP NO">
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="theme-label small">{{ __('ui.trainer_name') }}</label>
                            <input id="trainer_name" name="trainer_name" type="text" class="form-control form-control-sm theme-input" placeholder="Trainer Name" required>
                        </div>
                    </div>

                    <!-- 3. EVALUATION SETUP -->
                    <div class="section-header">3. {{ __('ui.evaluation_setup') ?: 'Evaluation Setup & Methodology' }}</div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.methodology') }}</label>
                            <select name="radiocom" class="form-control form-control-sm theme-input" required>
                                <option value="On the job observation">{{ __('ui.on_the_job_observation') }}</option>
                                <option value="Written or Practical Test">{{ __('ui.written_practical_test') }}</option>
                                <option value="Dummy Project">{{ __('ui.dummy_project') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.status') }}</label>
                            <select name="status" id="status" class="form-control form-control-sm theme-input" required>
                                <option value="To Evaluate">{{ __('ui.to_evaluate') }}</option>
                                <option value="Evaluated">{{ __('ui.evaluated') }}</option>
                                <option value="To Notify">{{ __('ui.to_notify') }}</option>
                                <option value="Overdue">{{ __('ui.overdue') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small">{{ __('ui.due_date') }} (6 {{ __('ui.months') }})</label>
                            <input id="duedate" name="duedate" type="date" class="form-control form-control-sm theme-input" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="theme-label small text-primary">{{ __('ui.evaluator') }} ID</label>
                            <input id="eemp" name="eemp" type="text" class="form-control form-control-sm theme-input text-primary font-weight-bold" required>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="theme-label small text-primary">{{ __('ui.evaluator') }} {{ __('ui.name') }}</label>
                            <input id="ename" name="ename" type="text" class="form-control form-control-sm theme-input text-primary font-weight-bold" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="theme-label small text-primary">{{ __('ui.evaluator') }} E-mail</label>
                            <input id="eemail" name="eemail" type="email" class="form-control form-control-sm theme-input text-primary font-weight-bold" required>
                        </div>
                    </div>

                    <!-- 4. EFFECTIVENESS RATING -->
                    <div class="section-header text-primary">4. {{ __('ui.effectiveness_rating') }}</div>
                    @php
                        $ratings = [
                            ['name' => 'range', 'label' => __('ui.knowledge_improvement')],
                            ['name' => 'range2', 'label' => __('ui.skill_improvement')],
                            ['name' => 'range3', 'label' => __('ui.delivery_speed_improvement')],
                            ['name' => 'range4', 'label' => __('ui.initiative_improvement')],
                            ['name' => 'range5', 'label' => __('ui.reduction_error_improvement')],
                            ['name' => 'range6', 'label' => __('ui.work_quality_improvement')],
                        ];
                    @endphp
@foreach($ratings as $rating)
<div class="form-group row align-items-center rating-row mx-0">
    <label class="col-sm-6 col-form-label small theme-label px-0">{{ $rating['label'] }}</label>
    <div class="col-sm-6">
        <div class="d-flex flex-column">
            <div class="d-flex align-items-center">
                <div class="rating-slider-wrap">
                    <input type="range" class="custom-range rating-range w-100" min="0" max="10" step="1" name="{{ $rating['name'] }}" id="{{ $rating['name'] }}" value="0" list="tickmarks_visible">
                </div>
                <div class="range-value ml-3" id="{{ $rating['name'] }}_val">0</div>
            </div>
            <div class="rating-slider-wrap">
                <div class="range-scale-labels">
                    @for($i=0; $i<=10; $i++)
                        <span style="left: {{ $i * 10 }}%;">{{ $i }}</span>
                    @endfor
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

<datalist id="tickmarks_visible">
    @for($i=0; $i<=10; $i++) <option value="{{ $i }}"></option> @endfor
</datalist>
                    <div class="form-group mb-3">
                        <label class="theme-label small">Comments by Evaluator / Superior</label>
                        <textarea class="form-control theme-input" name="evaluator" rows="3" placeholder="Enter superior comments here..."></textarea>
                    </div>

                    <div class="row align-items-center p-3 border rounded mb-4 theme-section shadow-sm">
                        <div class="col-md-3 text-center border-right">
                            <h6 class="small text-uppercase mb-1 theme-label">Average Rating</h6>
                            <div class="h2 font-weight-bold mb-0 text-primary" id="totaleffective">0.00</div>
                            <input type="hidden" name="totaleffective" id="totaleffective_input" value="0">
                        </div>
                        <div class="col-md-9 pl-4">
                            <div class="alert mb-0 py-2 border font-weight-bold" id="ratingAlert">
                                <i class="bi bi-info-circle mr-2"></i> Set ratings above to determine effectiveness.
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-4">
                        <label class="theme-label small">Remarks by Training & Development (HR Only)</label>
                        <textarea class="form-control theme-input" name="remarkhr" rows="2" placeholder="Internal HR notes..."></textarea>
                    </div>

                    <div class="text-center mt-5">
                        <hr class="border-top-color">
                        <button type="submit" class="btn btn-success btn-lg px-5 shadow font-weight-bold">
                            <i class="bi bi-save2-fill mr-2"></i> SUBMIT ENTIRE RECORD
                        </button>
                        <p class="mt-3"><a href="{{ route('evaluations') }}" class="text-muted small">Cancel and Return to Dashboard</a></p>
                    </div>

                    <input type="hidden" name="dtissued" value="{{ date('Y-m-d') }}">
                    <input type="hidden" name="subsec" id="subsec">
                    <input type="hidden" name="unit" id="unit">
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
let globalHistory = [];

$(document).ready(function() {
    const $empSearch = $('#empno_search');
    const $empResults = $('#emp_search_results');
    const $globalTrainSearch = $('#global_training_search');
    const $globalTopicResults = $('#global_topic_results');

    // ... (Submit Feedback remains same) ...

    // 1. Dynamic Employee Search
    $empSearch.on('input', function() {
        const term = $(this).val().trim();
        if (term.length < 2) { $empResults.empty().hide(); return; }
        
        $empResults.html('<div class="list-group-item bg-card text-muted">Searching...</div>').show();

        $.get(`/employee/search?term=${encodeURIComponent(term)}`, function(data) {
            $empResults.empty();
            if (data && data.length > 0) {
                data.forEach(item => {
                    const $div = $('<div>')
                        .addClass('list-group-item list-group-item-action bg-card text-inherit border-secondary py-1')
                        .css('cursor', 'pointer')
                        .html(`<strong>${item.empno}</strong> - ${item.empname}`)
                        .on('click', function() { selectEmployee(item.empno); });
                    $empResults.append($div);
                });
                $empResults.show();
            } else {
                $empResults.html('<div class="list-group-item bg-card text-muted">No results</div>').show();
            }
        }).fail(() => { $empResults.hide(); });
    });

    function selectEmployee(empNo) {
        $empResults.empty().hide();
        $empSearch.val(empNo);
        
        $.get(`/api/employee/${empNo}/details-full`, function(employee) {
            $('#fullname').val(employee.name);
            $('#div').val(employee.division || 'N/A');
            $('#dept').val(employee.department);
            $('#sec').val(employee.section || 'N/A');
            $('#subsec').val(employee.subsection || 'N/A');
            $('#unit').val(employee.unit || 'N/A');
            $('#eemp').val(employee.supercode);
            $('#ename').val(employee.supervisor);
            $('#eemail').val(employee.supervisor_email || '');
        });
    }

    // 2. Global Training Search (Queries all recorded sessions)
    $globalTrainSearch.on('input', function() {
        const term = $(this).val().trim();
        if (term.length < 2) { $globalTopicResults.empty().hide(); return; }
        
        $globalTopicResults.html('<div class="list-group-item bg-card text-muted small">Searching repository...</div>').show();

        $.get(`/training/search?term=${encodeURIComponent(term)}`, function(data) {
            $globalTopicResults.empty();
            if (data && data.length > 0) {
                data.forEach(item => {
                    const $div = $('<div>')
                        .addClass('list-group-item list-group-item-action bg-card text-inherit border-secondary py-1 small')
                        .css('cursor', 'pointer')
                        .html(`<strong>${item.TRS}</strong> - ${item.TName} <span class="badge badge-dark ml-1">${item.TSDate}</span>`)
                        .on('click', function() { 
                            populateTrainingData(item);
                            $globalTopicResults.empty().hide();
                            $globalTrainSearch.val(item.TName);
                        });
                    $globalTopicResults.append($div);
                });
                $globalTopicResults.show();
            } else {
                $globalTopicResults.html('<div class="list-group-item bg-card text-muted small italic">No matching record found. Continue typing manual entry below...</div>').show();
            }
        }).fail(() => { $globalTopicResults.hide(); });
    });

    function populateTrainingData(item) {
        $('#topic').val(item.TName || item.Title);
        $('#tcategory').val(item.TrainerType || item.TCategory || 'Internal');
        $('#entryin').val(item.TSDate || item.TDate);
        $('#entryout').val(item.TEDate || item.TSDate || item.TDate);
        
        // Handle Trainer Info
        const tType = (item.TrainerType === 'EX') ? 'External' : 'Internal';
        $('#trainer_type').val(tType);
        $('#trainer_name').val(item.Trainer || '');
        
        // If it looks like an ID, put it in ID field too
        if (item.Trainer && item.Trainer.length <= 10 && tType === 'Internal') {
            $('#trainer_id').val(item.Trainer).trigger('change');
        } else {
            $('#trainer_id').val('');
        }

        // Calculate Duration
        let durationText = '1 Day(s)';
        if (item.TSDate && item.TEDate) {
            let start = new Date(item.TSDate);
            let end = new Date(item.TEDate);
            let diff = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
            durationText = diff + ' Day(s)';
        }
        $('#tduration').val(durationText);
        
        // Standard 6 Months Due Date
        let d = new Date(item.TEDate || item.TSDate || item.TDate);
        d.setMonth(d.getMonth() + 6);
        $('#duedate').val(d.toISOString().split('T')[0]);
    }

    // Trainer ID Lookup for Internal Trainers
    $('#trainer_id').on('change', function() {
        const empNo = $(this).val().trim();
        if ($('#trainer_type').val() === 'Internal' && empNo.length > 0) {
            $.get(`/api/employee/${empNo}/details-full`, function(data) {
                $('#trainer_name').val(data.name).addClass('text-info');
            }).fail(() => $('#trainer_name').val('').removeClass('text-info'));
        }
    });

    // Close overlays when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.position-relative').length) {
            $('.search-overlay').hide();
        }
    });

    $('.rating-range').on('input', function() {
        let sum = 0; let count = 0;
        $('.rating-range').each(function() {
            let v = parseInt($(this).val());
            sum += v; count++;
            $(`#${$(this).attr('id')}_val`).text(v);
        });
        let avg = (sum / count).toFixed(2);
        $('#totaleffective').text(avg);
        $('#totaleffective_input').val(avg);

        let alert = $('#ratingAlert');
        if (sum === 0) {
            alert.attr('class', 'alert mb-0 py-2 border font-weight-bold').html('<i class="bi bi-info-circle mr-2"></i> Set ratings above.');
        } else if (avg >= 5) {
            alert.attr('class', 'alert mb-0 py-2 border alert-success text-success font-weight-bold').html('<i class="bi bi-patch-check-fill mr-2"></i> Highly Effective!! No Re-Training Required');
        } else {
            alert.attr('class', 'alert mb-0 py-2 border alert-danger text-danger font-weight-bold').html('<i class="bi bi-exclamation-triangle-fill mr-2"></i> Not Effective!! Re-Training Required');
        }
    });

    $('#entryout').change(function() {
        let d = new Date($(this).val());
        if (!isNaN(d)) {
            d.setMonth(d.getMonth() + 6);
            $('#duedate').val(d.toISOString().split('T')[0]);
        }
    });
});
</script>
@endsection
