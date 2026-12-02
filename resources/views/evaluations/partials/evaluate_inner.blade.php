<style>
    .tnd-document-sheet .section-header,
    .official-document-sheet .section-header { 
        background: #e2e8f0 !important; 
        color: #0f172a !important;
        padding: 7px 14px !important; 
        margin: 20px 0 14px 0 !important; 
        font-weight: 800 !important; 
        border-left: 4px solid #004085 !important;
        text-transform: uppercase !important;
        font-size: 11px !important;
        letter-spacing: 0.5px !important;
        border-radius: 2px !important;
    }
    .rating-row {
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 12px 0 !important;
    }
    .rating-row:last-child {
        border-bottom: none !important;
    }
    .custom-range.rating-range {
        height: 1.5rem;
        padding: 0;
        background: transparent;
        width: 100%;
        -webkit-appearance: none;
        appearance: none;
        opacity: 1 !important;
    }
    .custom-range.rating-range:disabled {
        opacity: 1 !important;
        cursor: default;
    }
    .custom-range.rating-range::-webkit-slider-runnable-track {
        height: 3px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range.rating-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 16px;
        height: 16px;
        margin-top: -6.5px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.35);
        cursor: pointer;
    }
    .custom-range.rating-range:disabled::-webkit-slider-thumb {
        cursor: default;
        background: #004085;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.25);
    }
    .custom-range.rating-range::-moz-range-track {
        height: 3px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range.rating-range::-moz-range-thumb {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.35);
        cursor: pointer;
    }
    .rating-slider-wrap {
        width: calc(100% - 35px);
        min-width: 0;
    }
    .range-scale-labels {
        position: relative;
        height: 14px;
        margin-top: 4px;
        font-size: 10px;
        color: #64748b;
        font-weight: 700;
        letter-spacing: 0;
        padding: 0 1px;
    }
    .range-scale-labels span {
        position: absolute;
        top: 0;
        transform: translateX(-50%);
        line-height: 1;
    }
    .range-value {
        font-size: 12px;
        font-weight: 800;
        color: #004085;
        min-width: 25px;
        text-align: right;
    }
</style>

<form id="verify-form" data-teid="{{ $evaluation->teid }}" action="{{ route('evaluations.update', $evaluation->teid) }}" method="POST">
    @csrf
    @method('PUT')
    @if($isTnDReview) <input type="hidden" name="tnd_remarks_update" value="1"> @endif
    <input type="hidden" name="redirect_to" value="{{ str_contains(url()->previous(), 'verification/evaluations') ? 'verification_list' : 'list' }}">
<div class="official-document-sheet {{ $isTnDReview ? 'tnd-document-sheet' : '' }}">
    <!-- Professional Document Header -->
    <div class="border-bottom py-3 px-0 d-flex justify-content-between align-items-center mb-4" style="border-bottom-color: #000 !important; border-bottom-width: 2px !important;">
        <div class="d-flex align-items-center">
            <img src="{{ asset('Logo_Ain_Baru.png') }}" style="height: 48px; width: auto; object-fit: contain;" alt="AIN MEDICARE Logo">
            <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; box-shadow: 0 2px 6px rgba(0,40,133,0.18); border: 2px solid #ffffff; margin-left: 14px;">
            <div class="ml-3">
                <h2 class="mb-0 font-weight-bold text-dark text-uppercase" style="font-size: 15pt !important; letter-spacing: 0.5px; line-height: 1.2 !important;">AIN MEDICARE SDN. BHD.</h2>
                <div class="text-muted font-weight-bold text-uppercase" style="font-size: 11px !important; margin-top: 2px;">Training and Development Department</div>
            </div>
        </div>
        <div class="text-right">
            <h4 class="mb-0 font-weight-bold text-dark text-uppercase" style="letter-spacing: 1px; font-size: 12px !important;">{{ $isOjt ? 'Job Observation Evaluation' : 'Training Effectiveness Evaluation' }}</h4>
            <div class="text-muted small">Registered Official Copy | Ref: <span class="font-weight-bold" style="color: #000; font-size: 9pt !important;">{{ $evaluation->refnum }}</span></div>
            @if($isTnDReview)
                <div class="tnd-review-badge">{{ $isOjt ? 'FINAL OJT REVIEW' : 'FINAL TEE REVIEW' }}</div>
            @endif
        </div>
    </div>

    <div class="document-view">
        <!-- 1. PERSONNEL INFORMATION -->
        <div class="section-header mt-0">I. PERSONNEL INFORMATION</div>
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">Employee Number :</label>
                <div class="form-data-static">{{ $evaluation->empno }}</div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="small text-uppercase">Participant Name :</label>
                <div class="form-data-static">{{ $evaluation->fullname }}</div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">Record Status :</label>
                <div class="form-data-static">{{ strtoupper($evaluation->status) }}</div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase">Division :</label>
                <div class="form-data-static">{{ $evaluation->div }}</div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase">Department :</label>
                <div class="form-data-static">{{ $evaluation->dept }}</div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase">Section / Unit :</label>
                <div class="form-data-static">{{ $evaluation->sec }}</div>
            </div>
        </div>

        <!-- 2. TRAINING INFORMATION -->
        <div class="section-header">II. TRAINING INFORMATION</div>
        <div class="row">
            <div class="col-md-8 mb-3">
                <label class="small text-uppercase">Training Topic :</label>
                <div class="form-data-static">{{ $evaluation->topic }}</div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase">Category :</label>
                <div class="form-data-static">{{ $evaluation->tcategory }}</div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">Evaluation Methodology :</label>
                <div class="form-data-static font-weight-bold text-primary">{{ $evaluation->radiocom }}</div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">Start Date :</label>
                <div class="form-data-static">{{ \Carbon\Carbon::parse($evaluation->entryin)->format('d/m/Y') }}</div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">End Date :</label>
                <div class="form-data-static">{{ \Carbon\Carbon::parse($evaluation->entryout)->format('d/m/Y') }}</div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase">Duration :</label>
                <div class="form-data-static">{{ $evaluation->tduration }} Day(s)</div>
            </div>
        </div>

        <!-- III. EVALUATION SETUP & PERFORMANCE METRICS -->
        <div class="section-header">III. EVALUATION SETUP & PERFORMANCE METRICS</div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">OBSERVATION COMPLETION DUE DATE</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control form-control-sm font-weight-bold" value="{{ $evaluation->duedate ? \Carbon\Carbon::parse($evaluation->duedate)->format('d/M/Y') : '-' }}" readonly style="background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 11px;">
                    <div class="input-group-append">
                        <span class="input-group-text bg-white" style="border: 1px solid #cbd5e1; border-left: none;"><i class="bi bi-calendar3 text-dark"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-md-8 mb-3">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">CURRENT RECORD STATUS</label>
                <div class="form-control form-control-sm font-weight-bold d-flex align-items-center" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 11px; height: 31px;">
                    <i class="bi bi-info-circle mr-2 text-primary"></i> {{ strtoupper($evaluation->status) }}
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">EVALUATOR ID</label>
                <input type="text" class="form-control form-control-sm font-weight-bold" value="{{ $evaluation->eemp }}" readonly style="background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 11px;">
            </div>
            <div class="col-md-5 mb-3">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">EVALUATOR NAME</label>
                <input type="text" class="form-control form-control-sm font-weight-bold" value="{{ $evaluation->ename }}" readonly style="background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 11px;">
            </div>
            <div class="col-md-4 mb-3">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">EVALUATOR EMAIL</label>
                <input type="text" class="form-control form-control-sm font-weight-bold" value="{{ $evaluation->eemail }}" readonly style="background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 11px;">
            </div>
        </div>

        @if(!$isOjt)
            <!-- IV. EFFECTIVENESS RATING (1-10 SLIDERS) -->
            <div class="section-header">IV. EFFECTIVENESS RATING (1-10 SLIDERS)</div>
            @php
                $ratings = [
                    ['name' => 'range', 'label' => 'A. IMPROVEMENT IN KNOWLEDGE AFTER THE TRAINING', 'val' => $evaluation->range],
                    ['name' => 'range2', 'label' => 'B. IMPROVEMENT IN SKILL AFTER THE TRAINING', 'val' => $evaluation->range2],
                    ['name' => 'range3', 'label' => 'C. IMPROVEMENT IN DELIVERY & SPEED', 'val' => $evaluation->range3],
                    ['name' => 'range4', 'label' => 'D. IMPROVEMENT IN INITIATIVE AND COOPERATION', 'val' => $evaluation->range4],
                    ['name' => 'range5', 'label' => 'E. IMPROVEMENT IN REDUCTION ERROR & REWORK', 'val' => $evaluation->range5],
                    ['name' => 'range6', 'label' => 'F. IMPROVEMENT TO WORK QUALITY OUTPUT', 'val' => $evaluation->range6],
                ];
            @endphp

            @foreach($ratings as $rating)
            <div class="form-group row align-items-center rating-row mx-0">
                <label class="col-sm-6 col-form-label small font-weight-bold px-0" style="color: #0f172a !important; font-size: 11px;">{{ $rating['label'] }}</label>
                <div class="col-sm-6">
                    <div class="d-flex flex-column">
                        <div class="d-flex align-items-center">
                            <div class="rating-slider-wrap">
                                <input type="range" class="custom-range rating-range w-100" min="1" max="10" step="1" 
                                    name="{{ $rating['name'] }}" id="{{ $rating['name'] }}" 
                                    value="{{ max(1, (int)$rating['val']) }}" 
                                    {{ ($isTnDReview || !($isEditMode ?? false)) ? 'disabled' : '' }} 
                                    list="tickmarks_visible">
                            </div>
                            <div class="range-value ml-3" id="{{ $rating['name'] }}_val">{{ max(1, (int)$rating['val']) }}</div>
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

            <div class="form-group mb-4 mt-4">
                <label class="small text-uppercase font-weight-bold" style="color: #475569; font-size: 10px;">COMMENTS BY EVALUATOR / SUPERIOR</label>
                @if($isEditMode ?? false)
                    <textarea class="form-control border-dark bg-white text-dark shadow-sm" 
                        name="evaluator" rows="4" 
                        placeholder="Enter your conclusion and recommendations here..."
                        style="font-size: 11px !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 700;">{{ $evaluation->evaluator }}</textarea>
                @else
                    <div class="p-3 border rounded bg-white text-dark font-weight-bold" style="min-height: 50px; border-color: #cbd5e1 !important; font-size: 11px !important; line-height: 1.6; color: #0f172a; text-transform: uppercase;">
                        {{ $evaluation->evaluator ?: 'NO CONCLUSION PROVIDED.' }}
                    </div>
                @endif
            </div>

            <div class="row align-items-stretch border rounded mb-0 bg-white text-dark" style="border-color: #000 !important; border-width: 2px !important; min-height: 150px;">
                <div class="col-md-4 text-center d-flex flex-column justify-content-center border-right" style="border-right-color: #000 !important; border-right-width: 2px !important; background: #fafafa;">
                    <h5 class="small text-uppercase mb-2 font-weight-bold">Final Average Score</h5>
                    <div class="font-weight-bold mb-0" id="final-score-display" style="color: #000 !important; font-size: 14pt !important; line-height: 1.2;">{{ number_format($evaluation->totaleffective, 2) }}</div>
                    <div class="small font-weight-bold mt-1">OUT OF 10.0</div>
                    @if($isEditMode ?? false)
                        <input type="hidden" name="totaleffective" id="totaleffective" value="{{ $evaluation->totaleffective }}">
                    @endif
                </div>
                <div class="col-md-8 pl-4 d-flex flex-column justify-content-center">
                    <div id="effectiveness-banner" class="py-4 px-4 rounded font-weight-bold text-center shadow-sm" 
                        style="background-color: {{ $evaluation->totaleffective >= 5 ? '#28a745' : '#dc3545' }}; color: #ffffff; font-size: 1.4rem; border: none;">
                        @if($evaluation->totaleffective >= 5)
                            <i class="bi bi-patch-check-fill mr-2"></i> HIGHLY EFFECTIVE — NO RE-TRAINING REQUIRED
                        @else
                            <i class="bi bi-exclamation-triangle-fill mr-2"></i> NOT EFFECTIVE — RE-TRAINING REQUIRED
                        @endif
                    </div>
                </div>
            </div>
        @else
            <!-- 4. JOB OBSERVATION CHECKLIST -->
            <div class="section-header">4. Job Observation Checklist (Supervisor Floor Assessment)</div>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle mb-0" style="border: 2px solid #000 !important; font-size: 12px; color: #000 !important; background-color: #fff;">
                    <thead>
                        <tr style="background-color: #f2f2f2; border-bottom: 2px solid #000;">
                            <th class="text-center font-weight-bold" style="width: 50px; border: 1px solid #000; padding: 6px;">NO</th>
                            <th class="font-weight-bold" style="border: 1px solid #000; padding: 6px;">OBSERVATION CRITERIA / TASK DESCRIPTION</th>
                            <th class="font-weight-bold" style="width: 250px; border: 1px solid #000; padding: 6px;">STANDARD / CRITERIA</th>
                            <th class="text-center font-weight-bold" style="width: 140px; border: 1px solid #000; padding: 6px;">COMPLIANCE</th>
                            <th class="font-weight-bold" style="width: 200px; border: 1px solid #000; padding: 6px;">REMARKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($checklistItems as $idx => $item)
                            <tr style="border-bottom: 1px solid #000;">
                                <td class="text-center font-weight-bold" style="border: 1px solid #000; padding: 6px;">{{ $idx + 1 }}</td>
                                <td style="border: 1px solid #000; font-weight: 600; padding: 6px;">{{ $item->task_description }}</td>
                                <td style="border: 1px solid #000; color: #555; padding: 6px;">{{ $item->criteria ?: '-' }}</td>
                                <td class="text-center" style="border: 1px solid #000; padding: 6px;">
                                    @if(strtoupper($item->result) === 'COMPLIANT')
                                        <span class="badge badge-success px-2 py-1" style="font-size: 10px; font-weight: 700; text-transform: uppercase; border-radius: 4px;">COMPLIANT</span>
                                    @elseif(strtoupper($item->result) === 'NON_COMPLIANT')
                                        <span class="badge badge-danger px-2 py-1" style="font-size: 10px; font-weight: 700; text-transform: uppercase; border-radius: 4px;">NON-COMPLIANT</span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-1" style="font-size: 10px; font-weight: 700; text-transform: uppercase; background-color: #6c757d; border-radius: 4px;">NOT OBSERVED</span>
                                    @endif
                                </td>
                                <td style="border: 1px solid #000; font-style: italic; padding: 6px;">{{ $item->remarks ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3" style="border: 1px solid #000; padding: 6px;">No observation checklist responses found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="form-group mb-4">
                <label class="small text-uppercase font-weight-bold" style="color: #000 !important;">Supervisor Observation Comments :</label>
                <div class="p-3 border rounded bg-light text-dark" style="font-style: italic; min-height: 80px; border: 2px solid #000 !important; font-size: 12px !important; line-height: 1.6;">
                    "{{ ($observation ? $observation->supervisor_notes : null) ?: ($evaluation->evaluator ?: 'No comment provided by supervisor.') }}"
                </div>
            </div>

            <div class="row align-items-stretch mb-0 bg-white text-dark mx-0" style="border: 2px solid #000 !important; border-radius: 4px; min-height: 120px;">
                <div class="col-md-4 text-center d-flex flex-column justify-content-center" style="border-right: 2px solid #000 !important; background: #fafafa;">
                    <h5 class="small text-uppercase mb-2 font-weight-bold" style="color: #000 !important; font-size: 11px;">OJT Practical Score</h5>
                    <div class="font-weight-bold mb-0" style="color: #000 !important; font-size: 14pt !important; line-height: 1.2;">{{ number_format($evaluation->totaleffective * 10, 1) }}%</div>
                    <div class="small font-weight-bold mt-1" style="color: #666 !important; font-size: 10px;">COMPLIANCE RATE</div>
                </div>
                <div class="col-md-8 pl-4 d-flex flex-column justify-content-center">
                    @php
                        $isCompetent = ($evaluation->totaleffective * 10) >= 60;
                    @endphp
                    <div class="py-3 px-4 rounded font-weight-bold text-center shadow-sm" 
                        style="background-color: {{ $isCompetent ? '#28a745' : '#dc3545' }}; color: #ffffff; font-size: 1.2rem; border: none;">
                        @if($isCompetent)
                            <i class="bi bi-shield-fill-check mr-2"></i> COMPETENT — WORKPLACE OBSERVATION PASSED
                        @else
                            <i class="bi bi-shield-fill-exclamation mr-2"></i> NOT YET COMPETENT — RETAKE REQUIRED
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if($evaluation->status === 'Verified by TnD' || $isTnDReview)
        <div class="mt-4 {{ $isTnDReview ? 'tnd-review-section' : 'p-4 border rounded tnd-verified-box' }}" style="{{ !$isTnDReview ? 'border-width: 2px !important; border-style: solid !important; border-color: #1e40af !important;' : 'border: 2px solid #1e40af !important;' }}">
            <div class="small font-weight-bold text-uppercase mb-2 border-bottom pb-1 {{ $isTnDReview ? 'tnd-instruction-text' : 'text-inherit' }}" style="{{ !$isTnDReview ? 'border-bottom-color: #1e40af !important; border-bottom-width: 1.5px !important; color: #1e40af !important;' : 'border-bottom-color: #1e40af !important; color: #1e40af !important;' }}">
                5. Final Audit Verification (Training & Development Department)
            </div>
            
            @if($isTnDReview)
                <div class="alert alert-dark mb-3 border-0 small py-2" style="background-color: rgba(15, 23, 42, 0.05); color: #0f172a; border: 1px solid #cbd5e1 !important;">
                    <i class="bi bi-info-circle mr-2 text-primary"></i> <strong>Audit Instruction:</strong> Please provide final remarks below. If left blank, the system will apply the default "{{ $tndDefaultRemark ?? 'Verified by Training & Development Department' }}".
                </div>
                <textarea class="form-control tnd-remarks-input shadow-sm" 
                    id="tnd-remarks-field"
                    name="remarkhr" rows="4" 
                    data-default-remark="{{ $tndDefaultRemark ?? 'Verified by Training & Development Department' }}"
                    data-legacy-default-remark="{{ $legacyTndDefaultRemark ?? 'Verified by Training & Development Department' }}"
                    data-ignore-metadata-remark="{{ ($isLegacyTrainingMetadataRemark ?? false) ? '1' : '0' }}"
                    data-existing-remark="{{ e((string) old('remarkhr', $evaluation->remarkhr)) }}"
                    placeholder="{{ $tndDefaultRemark ?? 'Verified by Training & Development Department' }}"
                    style="font-size: 12px !important; border: 2px solid #1e40af !important; border-radius: 6px;"></textarea>
            @else
                <div class="py-2" style="font-size: 12px !important; font-weight: 700; line-height: 1.5; color: #0f172a;">
                    {{ $evaluation->remarkhr }}
                </div>
            @endif

            <div class="mt-4 d-flex justify-content-between align-items-end">
                <div class="small italic font-weight-bold text-slate-700" style="font-size: 11px;">
                    @if($isTnDReview)
                        Final Review Phase
                    @else
                        Digital record verified and closed.
                    @endif
                </div>
                <div class="text-right">
                    <div class="small font-weight-bold text-uppercase text-slate-700" style="font-size: 10.5px;">Verified By</div>
                    <div class="font-weight-bold text-slate-900" style="border-top: 1.5px solid #0f172a; min-width: 200px; padding-top: 5px; font-size: 12px;">T&D ADMINISTRATOR</div>
                </div>
            </div>

            @if($isTnDReview)
                <div class="text-center mt-4 pt-3" style="border-top: 1px solid #cbd5e1;">
                    <button type="submit" class="btn btn-officially-verify-green shadow-sm">
                        <i class="bi bi-check-circle-fill"></i> OFFICIALLY VERIFY & CLOSE RECORD
                    </button>
                    <div class="mt-3">
                        <a href="{{ route('training.verification.evaluations') }}" class="tnd-return-link small btn-return-list-fallback" style="color: #1e40af !important; font-weight: 700;">
                            <i class="bi bi-arrow-left"></i> Return to Monitoring List
                        </a>
                    </div>
                </div>
            @endif
        </div>
        @endif

        @if(!$isTnDReview)
            <!-- Form Actions for standard view -->
            <div class="card-body px-0 pt-0">
                @if($isEditMode ?? false)
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5 shadow-lg font-weight-bold py-3 btn-glow-orange">
                        <i class="bi bi-send-check-fill mr-2"></i> SUBMIT EVALUATION
                    </button>
                </div>
                @endif

                <div class="text-center mt-4">
                    @if($evaluation->status !== 'Verified by TnD')
                        <div class="mt-4">
                            @php
                                $userLevel = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
                                $backUrl = ($userLevel === 4) ? route('evaluations.list') : route('evaluations');
                            @endphp
                            <a href="{{ $backUrl }}" class="text-muted small text-decoration-none font-weight-bold">
                                <i class="bi bi-arrow-left"></i> Return to Monitoring List
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div> <!-- End document-view -->
</div> <!-- End official-document-sheet -->
</form>
