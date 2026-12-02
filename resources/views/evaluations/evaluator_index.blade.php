@extends('layouts.app')

@section('title', 'Evaluator List - Training Effectiveness Evaluation')

@section('program_code', 'HG10')

@section('styles')
<style>
    .card-shadow-amber {
        box-shadow: 0 0.5rem 1.5rem rgba(255, 191, 0, 0.15) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .card-shadow-amber:hover {
        transform: translateY(-3px);
        box-shadow: 0 1rem 2rem rgba(255, 191, 0, 0.25) !important;
    }
    [data-theme="dark"] .card-shadow-amber {
        box-shadow: 0 0.5rem 2rem rgba(255, 191, 0, 0.1) !important;
        border-color: rgba(255, 191, 0, 0.2) !important;
    }

    /* Force 12px for all table elements in this page */
    .evaluationTable th, 
    .evaluationTable td {
        font-size: 12px !important;
        border-color: var(--border-color) !important;
    }

    [data-theme="dark"] .evaluationTable th,
    [data-theme="dark"] .evaluationTable td {
        border-color: rgba(255, 255, 255, 0.05) !important;
    }

    [data-theme="dark"] .evaluationTable td {
        color: #ffffff !important;
    }

    [data-theme="light"] .evaluationTable td {
        color: #000000 !important;
    }

    .evaluationTable thead th {
        font-size: 12px !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background-color: rgba(255, 255, 255, 0.03) !important;
        color: #ffffff !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    [data-theme="light"] .evaluationTable thead th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }
</style>
@endsection

@section('content')
@include('layouts.user_profile_panel', [
    'code' => 'HG10',
    'title' => 'TRAINING EFFECTIVENESS EVALUATION',
    'buttons' => '
        <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
        <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
        <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
        <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
        <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
        <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
    '
])

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <a href="{{ route('evaluations', ['status' => 'Evaluated']) }}" class="text-decoration-none">
            <div class="card border-left-success shadow h-100 py-2 main-card card-shadow-amber">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Evaluations Done</div>
                            <div class="h5 mb-0 font-weight-bold">{{ $evalStats['total_done'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-all fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3">
        <div class="card border-left-primary shadow h-100 py-2 main-card card-shadow-amber">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Highest Mark Given</div>
                        <div class="h5 mb-0 font-weight-bold">{{ number_format($evalStats['highest_mark'], 2) }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-star-fill fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <a href="{{ route('evaluations', ['status' => 'To Evaluate']) }}" class="text-decoration-none">
            <div class="card border-left-warning shadow h-100 py-2 main-card card-shadow-amber">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Tasks</div>
                            <div class="h5 mb-0 font-weight-bold">{{ $evalStats['pending'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3">
        <a href="{{ route('evaluations', ['status' => 'Overdue']) }}" class="text-decoration-none">
            <div class="card border-left-danger shadow h-100 py-2 main-card card-shadow-amber">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Overdue</div>
                            <div class="h5 mb-0 font-weight-bold">{{ $evalStats['overdue'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="card shadow mb-4 main-card card-shadow-amber">
    <div class="card-header py-3">
        <ul class="nav nav-tabs card-header-tabs" id="evaluatorTabs" role="tablist">
            @php 
                $tabs = ['To Evaluate', 'Evaluated', 'Overdue']; 
                $activeTab = request('status', $tabs[0]);
                if (!in_array($activeTab, $tabs)) $activeTab = $tabs[0];
            @endphp
            @foreach($tabs as $tab)
            <li class="nav-item">
                <a class="nav-link {{ $activeTab == $tab ? 'active' : '' }}" id="eval-{{ Str::slug($tab) }}-tab" data-toggle="tab" href="#eval-{{ Str::slug($tab) }}" role="tab">
                    {{ $tab }}
                    <span class="badge badge-pill badge-secondary small ml-1">
                        {{ $evaluations->filter(function($e) use ($tab) {
                            $s = strtoupper(trim((string)$e->status));
                            if ($tab === 'Evaluated') return in_array($s, ['EVALUATED', 'VERIFIED BY TND']);
                            if ($tab === 'To Evaluate') return $s === 'TO EVALUATE';
                            if ($tab === 'Overdue') return $s === 'OVERDUE';
                            return false;
                        })->count() }}
                    </span>
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="evaluatorTabsContent">
            @foreach($tabs as $tab)
            <div class="tab-pane fade {{ $activeTab == $tab ? 'show active' : '' }}" id="eval-{{ Str::slug($tab) }}" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover evaluationTable" width="100%" cellspacing="0" style="font-size: 12px !important;">
                        <thead class="thead-dark">
                            <tr style="font-size: 12px !important;">
                                <th>Ref No</th>
                                <th>Participant Name</th>
                                <th>Emp No</th>
                                <th class="allow-wrap">Topic</th>
                                <th>Training Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($evaluations->filter(function($e) use ($tab) {
                                $s = strtoupper(trim((string)$e->status));
                                if ($tab === 'Evaluated') return in_array($s, ['EVALUATED', 'VERIFIED BY TND']);
                                if ($tab === 'To Evaluate') return $s === 'TO EVALUATE';
                                if ($tab === 'Overdue') return $s === 'OVERDUE';
                                return false;
                            }) as $evaluation)
                            <tr style="font-size: 12px !important;">
                                <td class="font-weight-bold text-primary">{{ $evaluation->refnum }}</td>
                                <td>{{ $evaluation->fullname }}</td>
                                <td>{{ $evaluation->empno }}</td>
                                <td class="allow-wrap" style="white-space: normal !important; min-width: 150px; line-height: 1.2;">{{ $evaluation->topic }}</td>
                                <td>{{ $evaluation->entryin }}</td>
                                <td class="{{ $tab == 'Overdue' ? 'text-danger font-weight-bold' : '' }}">
                                    {{ $evaluation->duedate }}
                                </td>
                                <td>
                                    @php
                                        $status = strtoupper(trim((string)$evaluation->status));
                                        $isObservation = ($status === 'TO EVALUATE' && $evaluation->dtissued > now()->format('Y-m-d'));
                                    @endphp

                                    @if($isObservation)
                                        <span class="badge badge-info" style="font-size: 10px !important;">
                                            <i class="bi bi-eye mr-1"></i> OBSERVATION
                                        </span>
                                    @else
                                        <span class="badge badge-{{ $evaluation->status == 'Evaluated' ? 'success' : ($evaluation->status == 'Overdue' ? 'danger' : 'warning') }}" style="font-size: 10px !important;">
                                            {{ $evaluation->status }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @php 
                                        $canEdit = auth()->user()->hasPermission('evaluation_edit');
                                        $canPrint = auth()->user()->hasPermission('evaluation_print');
                                    @endphp
                                    @if(!in_array(strtoupper(trim((string)$evaluation->status)), ['EVALUATED', 'VERIFIED BY TND']))
                                        @if($isObservation)
                                            <button class="btn btn-xs btn-secondary font-weight-bold disabled" style="font-size: 12px !important; opacity: 0.6;" title="Still in observation period until {{ $evaluation->dtissued }}">
                                                <i class="bi bi-clock"></i> PENDING
                                            </button>
                                        @else
                                            <a href="{{ $canEdit ? route('evaluations.edit', $evaluation->teid) : 'javascript:void(0)' }}" 
                                               class="btn btn-xs btn-success font-weight-bold {{ !$canEdit ? 'disabled-action' : '' }}" style="font-size: 12px !important;">
                                                <i class="bi bi-pencil-square"></i> EVALUATE
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ $canPrint ? route('evaluations.print', $evaluation->teid) : 'javascript:void(0)' }}" 
                                           target="{{ $canPrint ? '_blank' : '' }}" 
                                           class="btn btn-xs btn-info font-weight-bold {{ !$canPrint ? 'disabled-action' : '' }}" style="font-size: 12px !important;">
                                            <i class="bi bi-printer"></i> PRINT
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle mr-2"></i> No records found for "{{ $tab }}"
                                </td>
                            </tr>
                            @endforelse
                            </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Initialize each table separately to maintain distinct API instances
        $('.evaluationTable').each(function() {
            const $table = $(this);
            const tableApi = $table.DataTable({
                "pageLength": 10,
                "order": [[ 0, "desc" ]],
                "initComplete": function() {
                    const $searchInput = $(this).closest('.dataTables_wrapper').find('div.dataTables_filter input');
                    
                    // 1. Set to readonly initially to block autofill
                    $searchInput.attr('readonly', true);
                    $searchInput.attr('autocomplete', 'off');
                    $searchInput.val(''); 
                    
                    // 2. Remove readonly when user actually wants to type
                    $searchInput.on('focus click', function() {
                        $(this).removeAttr('readonly');
                    });

                    // 3. Forced delayed clear (Browsers often fill AFTER init)
                    setTimeout(() => {
                        $searchInput.val('');
                        tableApi.search('').draw(false);
                    }, 500);
                }
            });
        });
    });
</script>
@endsection
