@extends('layouts.app')

@section('title', 'Edit Evaluation Form')

@section('styles')
<style>
    /* Compact Centered Layout */
    .evaluation-container {
        max-width: 850px;
        margin: 0 auto;
        padding-top: 20px;
    }

    /* Printed Document Style for Sections 1 & 2 */
    .printed-document {
        background: #ffffff !important;
        color: #1a1a1a !important;
        border: 2px solid #333 !important;
        border-radius: 4px;
        padding: 30px;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .printed-document .doc-header {
        border-bottom: 2px solid #333;
        margin-bottom: 20px;
        padding-bottom: 10px;
    }
    .printed-document .doc-title {
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 1.2rem;
        color: #000;
    }
    .printed-document .doc-label {
        color: #555;
        font-weight: 700;
        font-size: 0.7rem;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .printed-document .doc-value {
        font-weight: 600;
        font-size: 1rem;
        color: #000;
        border-bottom: 1px dotted #ccc;
        min-height: 24px;
        margin-bottom: 15px;
    }
    .printed-document .section-title {
        background: #f0f0f0;
        padding: 5px 10px;
        font-weight: 800;
        font-size: 0.85rem;
        margin: 20px 0 15px 0;
        border-left: 4px solid #333;
    }

    /* Deep Obsidian Style for Sections 3 & 4 */
    .main-card { 
        background-color: #000000 !important; 
        border: 1px solid #30363d !important; 
        color: #e6edf3 !important;
        margin-top: -5px; /* Slight overlap or seamless transition */
        border-top: none;
        border-radius: 0 0 8px 8px;
    }
    
    .section-header { 
        background: #161b22; 
        color: #58a6ff;
        padding: 10px 15px; 
        margin: 25px 0 15px 0; 
        font-weight: 800; 
        border-left: 5px solid #ff9f43;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }

    .theme-label { color: #8b949e !important; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; }
    
    .theme-input { 
        background-color: #1a1c2c !important; /* Deep Dark Purple/Blue */
        color: #ffffff !important; 
        border: 1px solid #30363d !important; 
        transition: all 0.2s ease;
    }
    .theme-input:focus {
        background-color: #21262d !important;
        border-color: #ff9f43 !important;
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.2) !important;
    }
    
    .rating-row { border-bottom: 1px solid #21262d; padding: 15px 0; }
    .range-value { font-weight: 800; font-size: 1.2rem; min-width: 40px; text-align: center; color: #ff9f43; }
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
    .custom-range::-webkit-slider-runnable-track {
        height: 4px;
        background: #30363d;
        border-radius: 999px;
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
    .custom-range::-moz-range-track {
        height: 4px;
        background: #30363d;
        border-radius: 999px;
    }
    .custom-range::-moz-range-thumb {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ff9f43;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(255, 159, 67, 0.25);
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
        color: #8b949e;
        font-weight: 700;
        letter-spacing: 0;
        padding: 0 1px; /* Minimal padding for the overhang */
    }
    .range-scale-labels span {
        position: absolute;
        top: 0;
        transform: translateX(-50%);
        line-height: 1;
    }

    .theme-section {
        background-color: #0d1117 !important;
        border: 1px solid #30363d !important;
    }

    /* Light mode: use silver/grey panel for editable section only */
    [data-theme="light"] .main-card {
        background-color: #e5e7eb !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
    }
    [data-theme="light"] .section-header {
        background: #d1d5db !important;
        color: #1e293b !important;
        border-left-color: #64748b !important;
    }
    [data-theme="light"] .theme-label {
        color: #334155 !important;
    }
    [data-theme="light"] .theme-input {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border: 1px solid #94a3b8 !important;
    }
    [data-theme="light"] .theme-input:focus {
        background-color: #ffffff !important;
        border-color: #64748b !important;
        box-shadow: 0 0 0 3px rgba(100, 116, 139, 0.2) !important;
    }
    [data-theme="light"] .rating-row {
        border-bottom: 1px solid #cbd5e1 !important;
    }
    [data-theme="light"] .custom-range::-webkit-slider-runnable-track,
    [data-theme="light"] .custom-range::-moz-range-track {
        background: #94a3b8;
    }
    [data-theme="light"] .range-scale-labels {
        color: #475569;
    }
    [data-theme="light"] .theme-section {
        background-color: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
    }
    [data-theme="light"] .theme-section .border-right {
        border-right-color: #cbd5e1 !important;
    }
</style>
@endsection

@section('content')
<div class="evaluation-container pb-5">
    @include('layouts.user_profile_panel', [
        'code' => 'TE06',
        'title' => 'EDIT EVALUATION',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="document.getElementById(\'evaluationEditForm\').submit()"><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])
    @if ($errors->any())
        <div class="alert alert-danger shadow-lg border-0 mb-4" style="border-left: 5px solid #dc3545 !important;">
            <h5 class="font-weight-bold"><i class="bi bi-exclamation-octagon-fill mr-2"></i> Form Submission Error</h5>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="evaluationEditForm" action="{{ route('evaluations.update', $evaluation->teid) }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="full_edit" value="1">
        <input type="hidden" name="redirect_to" value="{{ str_contains(url()->previous(), 'my-dashboard') ? 'dashboard' : 'list' }}">

        <!-- PART 1 & 2: LOCKED PRINTED DOCUMENT -->
        <div class="printed-document">
            <div class="doc-header d-flex justify-content-between align-items-end">
                <div>
                    <div class="doc-title">Training Effectiveness Evaluation</div>
                    <div class="small text-muted">AIN MEDICARE SDN BHD</div>
                </div>
                <div class="text-right">
                    <div class="doc-label">Ref Number</div>
                    <div class="h5 font-weight-bold mb-0">{{ $evaluation->refnum }}</div>
                </div>
            </div>

            <div class="section-title">I. Personnel Information</div>
            <div class="row">
                <div class="col-md-4">
                    <div class="doc-label">Employee Number</div>
                    <div class="doc-value">{{ $evaluation->empno }}</div>
                </div>
                <div class="col-md-8">
                    <div class="doc-label">Full Name</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->fullname)) }}</div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="doc-label">Division</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->div)) }}</div>
                </div>
                <div class="col-md-4">
                    <div class="doc-label">Department</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->dept)) }}</div>
                </div>
                <div class="col-md-4">
                    <div class="doc-label">Section / Unit</div>
                    <div class="doc-value">{{ $evaluation->sec ? ucwords(strtolower($evaluation->sec)) : '-' }}</div>
                </div>
            </div>

            <div class="section-title">II. Training Information</div>
            <div class="row">
                <div class="col-md-9">
                    <div class="doc-label">Training Topic</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->topic)) }}</div>
                </div>
                <div class="col-md-3">
                    <div class="doc-label">Category</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->tcategory)) }}</div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="doc-label">Trainer</div>
                    <div class="doc-value">{{ $evaluation->trainer_name ? ucwords(strtolower($evaluation->trainer_name)) : 'N/A' }} {{ $evaluation->trainer_id ? '('.$evaluation->trainer_id.')' : '' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="doc-label">Evaluation Methodology</div>
                    <div class="doc-value font-weight-bold text-primary">{{ $evaluation->radiocom }}</div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <div class="doc-label">Start Date</div>
                    <div class="doc-value">{{ \Carbon\Carbon::parse($evaluation->entryin)->format('d-M-Y') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="doc-label">End Date</div>
                    <div class="doc-value">{{ \Carbon\Carbon::parse($evaluation->entryout)->format('d-M-Y') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="doc-label">Duration</div>
                    <div class="doc-value">{{ $evaluation->tduration }} Day(s)</div>
                </div>
                <div class="col-md-3">
                    <div class="doc-label">Result</div>
                    <div class="doc-value">{{ $evaluation->tresult }}</div>
                </div>
            </div>

            <!-- Hidden Inputs for Locked Fields -->
            <input type="hidden" name="empno" value="{{ $evaluation->empno }}">
            <input type="hidden" name="fullname" value="{{ $evaluation->fullname }}">
            <input type="hidden" name="refnum" value="{{ $evaluation->refnum }}">
            <input type="hidden" name="trainer_type" value="{{ $evaluation->trainer_type }}">
            <input type="hidden" name="trainer_id" value="{{ $evaluation->trainer_id }}">
            <input type="hidden" name="trainer_name" value="{{ $evaluation->trainer_name }}">
            <input type="hidden" name="div" value="{{ $evaluation->div }}">
            <input type="hidden" name="dept" value="{{ $evaluation->dept }}">
            <input type="hidden" name="sec" value="{{ $evaluation->sec }}">
            <input type="hidden" name="topic" value="{{ $evaluation->topic }}">
            <input type="hidden" name="tcategory" value="{{ $evaluation->tcategory }}">
            <input type="hidden" name="entryin" value="{{ $evaluation->entryin }}">
            <input type="hidden" name="entryout" value="{{ $evaluation->entryout }}">
            <input type="hidden" name="tduration" value="{{ $evaluation->tduration }}">
            <input type="hidden" name="tresult" value="{{ $evaluation->tresult }}">
            <input type="hidden" name="dtissued" value="{{ $evaluation->dtissued }}">
            <input type="hidden" name="subsec" value="{{ $evaluation->subsec }}">
            <input type="hidden" name="unit" value="{{ $evaluation->unit }}">
            <input type="hidden" name="radiocom" value="{{ $evaluation->radiocom }}">
        </div>

        <!-- PART 3 & 4: EDITABLE DEEP OBSIDIAN -->
        <div class="card main-card shadow-lg">
            <div class="card-body px-4 pt-4">
                <!-- 3. EVALUATION SETUP -->
                <div class="section-header mt-0">III. Evaluation Setup & Performance Metrics</div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="theme-label small">Observation Completion Due Date</label>
                        <input name="duedate" type="date" value="{{ $evaluation->duedate }}" class="form-control form-control-sm theme-input" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="theme-label small">Current Record Status</label>
                        <div class="form-control form-control-sm theme-input bg-dark border-0 text-warning font-weight-bold" style="opacity: 0.85;">
                            <i class="bi bi-info-circle mr-2"></i> {{ strtoupper($evaluation->status) }} 
                            <span class="text-white-50 font-weight-normal ml-2">— Will be updated to 'EVALUATED' upon submission</span>
                        </div>
                        <input type="hidden" name="status" value="{{ $evaluation->status }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="theme-label small text-info">Evaluator ID</label>
                        <input name="eemp" type="text" value="{{ $evaluation->eemp }}" class="form-control form-control-sm theme-input font-weight-bold" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="theme-label small text-info">Evaluator Name</label>
                        <input name="ename" type="text" value="{{ $evaluation->ename }}" class="form-control form-control-sm theme-input font-weight-bold" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="theme-label small text-info">Evaluator Email</label>
                        <input name="eemail" type="email" value="{{ $evaluation->eemail }}" class="form-control form-control-sm theme-input font-weight-bold" required>
                    </div>
                </div>

                <!-- 4. EFFECTIVENESS RATING -->
                <div class="section-header text-primary">IV. Effectiveness Rating (1-10 Sliders)</div>
                @php
                    $ratings = [
                        ['name' => 'range', 'label' => 'A. Improvement in Knowledge After the Training', 'val' => $evaluation->range],
                        ['name' => 'range2', 'label' => 'B. Improvement in Skill After the Training', 'val' => $evaluation->range2],
                        ['name' => 'range3', 'label' => 'C. Improvement in Delivery & Speed', 'val' => $evaluation->range3],
                        ['name' => 'range4', 'label' => 'D. Improvement in Initiative and Cooperation', 'val' => $evaluation->range4],
                        ['name' => 'range5', 'label' => 'E. Improvement in Reduction Error & Rework', 'val' => $evaluation->range5],
                        ['name' => 'range6', 'label' => 'F. Improvement to Work Quality Output', 'val' => $evaluation->range6],
                    ];
                @endphp
                @foreach($ratings as $rating)
                <div class="form-group row align-items-center rating-row mx-0">
                    <label class="col-sm-6 col-form-label small theme-label px-0">{{ $rating['label'] }}</label>
                    <div class="col-sm-6">
                        <div class="d-flex flex-column">
                            <div class="d-flex align-items-center">
                                <div class="rating-slider-wrap">
                                    <input type="range" class="custom-range rating-range w-100" min="1" max="10" step="1" name="{{ $rating['name'] }}" id="{{ $rating['name'] }}" value="{{ max(1, $rating['val']) }}" list="tickmarks_visible">
                                </div>
                                <div class="range-value ml-3" id="{{ $rating['name'] }}_val">{{ max(1, $rating['val']) }}</div>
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
                    <textarea class="form-control shadow-sm" name="evaluator" rows="6" 
                        style="background-color: #ffffff !important; color: #000000 !important; font-weight: 600; font-size: 1.1rem; border: 2px solid #ff9f43 !important; border-radius: 8px; padding: 15px;"
                        placeholder="Enter conclusion and recommendations...">{{ $evaluation->evaluator }}</textarea>
                </div>

                <div class="row align-items-center p-3 border rounded mb-4 theme-section shadow-sm mx-0">
                    <div class="col-md-4 text-center border-right">
                        <h6 class="small text-uppercase mb-1 theme-label">Average Rating</h6>
                        <div class="h2 font-weight-bold mb-0 text-warning" id="totaleffective">{{ number_format($evaluation->totaleffective, 2) }}</div>
                        <input type="hidden" name="totaleffective" id="totaleffective_input" value="{{ $evaluation->totaleffective }}">
                    </div>
                    <div class="col-md-8 pl-4">
                        @if($evaluation->totaleffective >= 5)
                        <div class="text-success font-weight-bold" id="ratingAlert">
                            <i class="bi bi-patch-check-fill mr-2"></i> Highly Effective!! No Re-Training Required
                        </div>
                        @else
                        <div class="text-danger font-weight-bold" id="ratingAlert">
                            <i class="bi bi-exclamation-triangle-fill mr-2"></i> Not Effective!! Re-Training Required
                        </div>
                        @endif
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label class="theme-label small">Remarks by Training & Development (HR Only)</label>
                    <textarea class="form-control theme-input" name="remarkhr" rows="2" readonly placeholder="This field is blank - will be finalized by TND during final TEE verification."></textarea>
                </div>

                <div class="text-center mt-5 mb-3">
                    <button type="submit" class="btn btn-warning btn-lg px-5 font-weight-bold btn-glow-orange">
                        <i class="bi bi-patch-check-fill mr-2"></i> EVALUATE
                    </button>
                    <div class="mt-3">
                        <a href="{{ str_contains(url()->previous(), 'my-dashboard') ? route('user.dashboard') : route('evaluations.list') }}" class="text-muted small">Cancel and Return to List</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Auto-calculate on load
    calculateRatings();

    $('.rating-range').on('input', function() {
        calculateRatings();
    });

    function calculateRatings() {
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
            alert.attr('class', 'text-muted font-weight-bold').html('<i class="bi bi-info-circle mr-2"></i> Set ratings above.');
        } else if (avg >= 5) {
            alert.attr('class', 'text-success font-weight-bold').html('<i class="bi bi-patch-check-fill mr-2"></i> Highly Effective!! No Re-Training Required');
        } else {
            alert.attr('class', 'text-danger font-weight-bold').html('<i class="bi bi-exclamation-triangle-fill mr-2"></i> Not Effective!! Re-Training Required');
        }
    }

    // Handle Form Submit Feedback (Removed E-Signature for Supervisor)
    $('#evaluationEditForm').on('submit', function(e) {
        const $form = $(this);
        if ($form.data('signed')) return true;

        e.preventDefault();

        // Automatically change status to Evaluated if it was To Evaluate or Overdue
        const statusInput = $form.find('input[name="status"]');
        if (statusInput.val() === 'To Evaluate' || statusInput.val() === 'Overdue') {
            statusInput.val('Evaluated');
        }

        const btn = $form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> PROCESSING...');

        // Start Global Progress Overlay
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('UPDATING EVALUATION...', 'Securing changes and synchronizing record status.');
        }

        $form.data('signed', true).submit();
    });});
</script>
@endsection
