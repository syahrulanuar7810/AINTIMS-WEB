@extends('layouts.app')

@section('title', 'View Evaluation - Training Effectiveness Evaluation')

@section('styles')
<style>
    /* Compact Centered Layout */
    .evaluation-container {
        max-width: 850px;
        margin: 0 auto;
        padding-top: 20px;
        padding-bottom: 40px;
    }

    /* Printed Document Style */
    .printed-document {
        background: #ffffff !important;
        color: #1a1a1a !important;
        border: 2px solid #333 !important;
        border-radius: 8px;
        padding: 40px;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    [data-theme="dark"] .printed-document {
        background: #0d1117 !important;
        color: #e6edf3 !important;
        border-color: #30363d !important;
    }

    .printed-document .doc-header {
        border-bottom: 2px solid #333;
        margin-bottom: 20px;
        padding-bottom: 10px;
    }
    [data-theme="dark"] .printed-document .doc-header {
        border-bottom-color: #30363d;
    }

    .printed-document .doc-title {
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 1.2rem;
        color: #000;
    }
    [data-theme="dark"] .printed-document .doc-title { color: #ffffff; }

    .printed-document .doc-label {
        color: #555;
        font-weight: 700;
        font-size: 0.7rem;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    [data-theme="dark"] .printed-document .doc-label { color: #8b949e; }

    .printed-document .doc-value {
        font-weight: 600;
        font-size: 1rem;
        color: #000;
        border-bottom: 1px dotted #ccc;
        min-height: 24px;
        margin-bottom: 15px;
    }
    [data-theme="dark"] .printed-document .doc-value {
        color: #e6edf3;
        border-bottom-color: #30363d;
    }

    .printed-document .section-title {
        background: #f0f0f0;
        padding: 5px 10px;
        font-weight: 800;
        font-size: 0.85rem;
        margin: 20px 0 15px 0;
        border-left: 4px solid #333;
    }
    [data-theme="dark"] .printed-document .section-title {
        background: #161b22;
        border-left-color: #58a6ff;
        color: #58a6ff;
    }

    .rating-box {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        padding: 10px;
        text-align: center;
        border-radius: 6px;
    }
    [data-theme="dark"] .rating-box {
        background: #161b22;
        border-color: #30363d;
    }
</style>
@endsection

@section('content')
<div class="evaluation-container">
    @include('layouts.user_profile_panel', [
        'code' => 'TE04',
        'title' => 'EVALUATION VIEW',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <a href="' . route('evaluations.print', $evaluation->teid) . '" target="_blank" class="sap-btn"><i class="bi bi-printer"></i> Print</a>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <div class="printed-document">
        <div class="doc-header d-flex justify-content-between align-items-end">
            <div>
                <div class="doc-title">Training Effectiveness Evaluation</div>
                <div class="small text-muted">AIN MEDICARE SDN BHD</div>
            </div>
            <div class="text-right">
                <div class="doc-label">Ref Number</div>
                <div class="h5 font-weight-bold mb-0 text-info">{{ $evaluation->refnum }}</div>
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
                <div class="doc-value">{{ $evaluation->fullname }}</div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <div class="doc-label">Division</div>
                <div class="doc-value">{{ $evaluation->div }}</div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">Department</div>
                <div class="doc-value">{{ $evaluation->dept }}</div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">Section / Unit</div>
                <div class="doc-value">{{ $evaluation->sec ?: '-' }} {{ $evaluation->subsec ? ' / '.$evaluation->subsec : '' }} {{ $evaluation->unit ? ' / '.$evaluation->unit : '' }}</div>
            </div>
        </div>

        <div class="section-title">II. Training Information</div>
        <div class="row">
            <div class="col-md-9">
                <div class="doc-label">Training Topic</div>
                <div class="doc-value">{{ $evaluation->topic }}</div>
            </div>
            <div class="col-md-3">
                <div class="doc-label">Category</div>
                <div class="doc-value">{{ $evaluation->tcategory }}</div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <div class="doc-label">Trainer / Venue</div>
                <div class="doc-value">{{ $evaluation->trainer_name ?: ($training->Trainer ?? 'N/A') }} / {{ $training->Venue ?? 'N/A' }}</div>
            </div>
            <div class="col-md-3">
                <div class="doc-label">Start Date</div>
                <div class="doc-value">{{ \Carbon\Carbon::parse($evaluation->entryin)->format('d-M-Y') }}</div>
            </div>
            <div class="col-md-3">
                <div class="doc-label">End Date</div>
                <div class="doc-value">{{ \Carbon\Carbon::parse($evaluation->entryout)->format('d-M-Y') }}</div>
            </div>
            <div class="col-md-2">
                <div class="doc-label">Duration</div>
                <div class="doc-value">{{ $evaluation->tduration }} Day(s)</div>
            </div>
        </div>

        <div class="section-title">III. Evaluation Details</div>
        <div class="row">
            <div class="col-md-4">
                <div class="doc-label">Evaluation Status</div>
                <div class="doc-value">
                    <span class="badge badge-{{ $evaluation->status == 'Evaluated' ? 'success' : 'warning' }} px-3 py-1">
                        {{ strtoupper($evaluation->status) }}
                    </span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">Evaluator</div>
                <div class="doc-value">{{ $evaluation->ename }} ({{ $evaluation->eemp }})</div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">Evaluation Date</div>
                <div class="doc-value">{{ $evaluation->dtevaluate ? \Carbon\Carbon::parse($evaluation->dtevaluate)->format('d-M-Y') : 'N/A' }}</div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <div class="doc-label">Methodology</div>
                <div class="doc-value text-primary">{{ $evaluation->radiocom }}</div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">{{ $isOjt ? 'OJT Score' : 'Total Rating' }}</div>
                <div class="doc-value text-warning">
                    @if($isOjt)
                        {{ number_format($evaluation->totaleffective * 10, 0) }}%
                    @else
                        {{ $evaluation->totaleffective }} / 10
                    @endif
                </div>
            </div>
            <div class="col-md-4">
                <div class="doc-label">Effectiveness / Competence</div>
                <div class="doc-value">
                    @if($isOjt)
                        @if(($evaluation->totaleffective * 10) >= 60)
                            <span class="text-success font-weight-bold"><i class="bi bi-shield-fill-check mr-1"></i> COMPETENT</span>
                        @else
                            <span class="text-danger font-weight-bold"><i class="bi bi-shield-fill-exclamation mr-1"></i> NOT YET COMPETENT</span>
                        @endif
                    @else
                        @if($evaluation->totaleffective >= 5)
                            <span class="text-success font-weight-bold"><i class="bi bi-check-circle-fill mr-1"></i> EFFECTIVE</span>
                        @else
                            <span class="text-danger font-weight-bold"><i class="bi bi-x-circle-fill mr-1"></i> NOT EFFECTIVE</span>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        @if(!$isOjt)
            <div class="row mt-3">
                <div class="col-12">
                    <div class="doc-label mb-2">Detailed Ratings Breakdown</div>
                    <div class="d-flex justify-content-between mb-3">
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Knowledge</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range ?: '0' }}</div>
                        </div>
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Skill</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range2 ?: '0' }}</div>
                        </div>
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Delivery</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range3 ?: '0' }}</div>
                        </div>
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Initiative</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range4 ?: '0' }}</div>
                        </div>
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Error Reduction</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range5 ?: '0' }}</div>
                        </div>
                        <div class="rating-box flex-fill mx-1">
                            <div class="small font-weight-bold text-muted mb-1">Work Quality</div>
                            <div class="h5 mb-0 text-info">{{ $evaluation->range6 ?: '0' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="row mt-3">
                <div class="col-12">
                    <div class="doc-label mb-2">Job Observation Checklist Breakdown</div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle" style="font-size: 11px; color: var(--text-body) !important; background: transparent; border-color: var(--border-color) !important;">
                            <thead>
                                <tr class="table-light text-dark">
                                    <th class="text-center font-weight-bold" style="width: 40px; border: 1px solid var(--border-color);">NO</th>
                                    <th class="font-weight-bold" style="border: 1px solid var(--border-color);">CRITERIA / TASK</th>
                                    <th class="text-center font-weight-bold" style="width: 130px; border: 1px solid var(--border-color);">COMPLIANCE</th>
                                    <th class="font-weight-bold" style="border: 1px solid var(--border-color);">REMARKS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($checklistItems as $idx => $item)
                                    <tr>
                                        <td class="text-center font-weight-bold" style="border: 1px solid var(--border-color);">{{ $idx + 1 }}</td>
                                        <td style="border: 1px solid var(--border-color);">
                                            <div class="font-weight-bold" style="color: var(--text-body) !important;">{{ $item->task_description }}</div>
                                            <div class="small text-muted">{{ $item->criteria }}</div>
                                        </td>
                                        <td class="text-center" style="border: 1px solid var(--border-color);">
                                            @if(strtoupper($item->result) === 'COMPLIANT')
                                                <span class="badge badge-success px-2 py-1">COMPLIANT</span>
                                            @elseif(strtoupper($item->result) === 'NON_COMPLIANT')
                                                <span class="badge badge-danger px-2 py-1">NON-COMPLIANT</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1">NOT OBSERVED</span>
                                            @endif
                                        </td>
                                        <td class="font-style-italic" style="border: 1px solid var(--border-color); color: var(--text-body) !important;">{{ $item->remarks ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-2" style="border: 1px solid var(--border-color);">No observation checklist responses found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <div class="section-title">IV. Comments & Remarks</div>
        <div class="row mb-3">
            <div class="col-12">
                <div class="doc-label">Evaluator / Superior Comments</div>
                <div class="p-3 border rounded" style="background-color: rgba(0,0,0,0.02); min-height: 80px;">
                    {{ $evaluation->evaluator ?: 'No comments provided.' }}
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="doc-label">Training & Development (HR) Remarks</div>
                <div class="p-3 border rounded" style="background-color: rgba(23,162,184,0.05); border-left: 4px solid #17a2b8 !important; min-height: 80px;">
                    {{ $evaluation->remarkhr ?: 'No remarks recorded.' }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection