@extends('layouts.app')

@section('title', 'Admin Dashboard - Training Effectiveness Evaluation')

@section('program_code', 'HG15')

@section('styles')
<style>
    .container-full-edge {
        width: calc(100% + 30px) !important;
        max-width: none !important;
        margin-left: -15px !important;
        margin-right: -15px !important;
        padding-left: 10pt !important;
        padding-right: 10pt !important;
    }
    .card-clickable:hover { transform: translateY(-3px); transition: all 0.2s ease; filter: brightness(0.95); cursor: pointer; }
    
    /* Force 12px for all table elements in this page and soften look */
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
        color: #ffffff !important; /* Pure white for maximum visibility */
    }
    
    [data-theme="light"] .evaluationTable td {
        color: #000000 !important; /* Strict black for light mode */
    }

    .evaluationTable thead th {
        font-size: 12px !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background-color: rgba(255, 255, 255, 0.03) !important;
        color: #ffffff !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    }
</style>
@endsection

@section('content')
<div class="container-full-edge">
    <!-- Success Modal -->
    <div class="modal fade modal-obsidian modal-border-success" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header justify-content-center" style="background-color: #22c55e; border-bottom: none !important;">
                    <h6 class="modal-title font-weight-bold text-uppercase text-black mb-0" id="successModalLabel" style="letter-spacing: 1px; font-size: 11px; color: #000 !important;">SUCCESS</h6>
                </div>
                <div class="modal-body text-center py-4 px-4">
                    <i class="bi bi-check-circle-fill text-success mb-3 d-block" style="font-size: 2.5rem; filter: drop-shadow(0 0 10px rgba(34,197,94,0.15));"></i>
                    <h6 class="font-weight-bold text-uppercase mb-2" style="color: var(--text-body); font-size: 13px;">{{ __('ui.success') ?: 'SUCCESS' }}</h6>
                    <p class="mb-2 font-weight-bold" style="color: var(--text-body); font-size: 12px; line-height: 1.5;">{{ session('evaluation_success') }}</p>
                    <p class="mb-0 text-muted" style="font-weight: 500; font-size: 12px;">The record has been updated and synchronized with the system.</p>
                </div>
                <div class="modal-footer justify-content-center pb-4">
                    <button type="button" class="btn btn-glow-green px-5 font-weight-bold" data-dismiss="modal" style="font-size: 11px;">OK</button>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.user_profile_panel', [
        'code' => 'HG15',
        'title' => 'TO EVALUATE TRACKING',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <!-- Content Row -->
    <div class="row">
        @php
            $stats = [
                ['label' => __('ui.total_records'), 'val' => count($evaluations), 'icon' => 'bi-files', 'border' => 'primary', 'target' => 'To Notify'],
                ['label' => __('ui.evaluated'), 'val' => $evaluations->filter(fn($e) => in_array(strtoupper(trim((string)$e->status)), ['EVALUATED', 'VERIFIED BY TND']))->count(), 'icon' => 'bi-check-circle', 'border' => 'success', 'target' => 'Evaluated'],
                ['label' => __('ui.to_evaluate'), 'val' => $evaluations->filter(fn($e) => strtoupper(trim((string)$e->status)) === 'TO EVALUATE')->count(), 'icon' => 'bi-clock-history', 'border' => 'warning', 'target' => 'To Evaluate'],
                ['label' => __('ui.synced_employees'), 'val' => \App\Models\Employee::count(), 'icon' => 'bi-people', 'border' => 'info', 'target' => null],
            ];
        @endphp

        @foreach($stats as $stat)
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-{{ $stat['border'] }} shadow h-100 py-2 {{ $stat['target'] ? 'card-clickable' : '' }}" 
                 @if($stat['target']) data-href="{{ route('evaluations.list', ['status' => $stat['target']]) }}" @endif>
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-{{ $stat['border'] }} text-uppercase mb-1">{{ $stat['label'] }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stat['val'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi {{ $stat['icon'] }} fa-2x text-gray-600"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Status Tabs -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-tabs card-header-tabs" id="statusTabs" role="tablist">
                @php 
                    $tabLabels = [
                        'To Notify' => __('ui.to_notify'),
                        'To Evaluate' => __('ui.to_evaluate'),
                        'Evaluated' => __('ui.evaluated'),
                        'Overdue' => __('ui.overdue')
                    ];
                    $tabs = array_keys($tabLabels);
                    $activeTab = request('status', $tabs[0]);
                    if (!in_array($activeTab, $tabs)) $activeTab = $tabs[0];
                @endphp
                @foreach($tabLabels as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab == $key ? 'active' : '' }}" id="{{ Str::slug($key) }}-tab" data-toggle="tab" href="#{{ Str::slug($key) }}" role="tab">
                        {{ $label }} 
                        <span class="badge badge-pill badge-secondary small ml-1" style="font-size: 12px !important;">
                            {{ $evaluations->filter(function($e) use ($key) {
                                $s = strtoupper(trim((string)$e->status));
                                if ($key === 'Evaluated') return in_array($s, ['EVALUATED', 'VERIFIED BY TND']);
                                if ($key === 'To Evaluate') return $s === 'TO EVALUATE';
                                if ($key === 'To Notify') return $s === 'TO NOTIFY';
                                if ($key === 'Overdue') return $s === 'OVERDUE';
                                return false;
                            })->count() }}
                        </span>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body">
            <form id="export-form" method="POST" action="{{ route('evaluations.export') }}">
                @csrf
                <div class="tab-content" id="statusTabsContent">
                    @foreach($tabs as $tab)
                    <div class="tab-pane fade {{ $activeTab == $tab ? 'show active' : '' }}" id="{{ Str::slug($tab) }}" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover evaluationTable" width="100%" cellspacing="0" style="font-size: 12px !important;">
                                <thead class="thead-dark">
                                    <tr style="font-size: 12px !important;">
                                        <th style="width: 40px;"><input type="checkbox" class="select-all"></th>
                                        <th>{{ __('ui.ref_num') }}</th>
                                        <th>{{ __('ui.employee_no') }}</th>
                                        <th>{{ __('ui.name') }}</th>
                                        <th class="allow-wrap">{{ __('ui.topic') }}</th>
                                        <th>{{ __('ui.training_date') }}</th>
                                        <th>{{ __('ui.result') }}</th>
                                        <th>{{ __('ui.evaluation_date') }}</th>
                                        <th>{{ __('ui.due_date') }}</th>
                                        <th>{{ __('ui.action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($evaluations->filter(function($e) use ($tab) {
                                        $s = strtoupper(trim((string)$e->status));
                                        if ($tab === 'Evaluated') return in_array($s, ['EVALUATED', 'VERIFIED BY TND']);
                                        if ($tab === 'To Evaluate') return $s === 'TO EVALUATE';
                                        if ($tab === 'To Notify') return $s === 'TO NOTIFY';
                                        if ($tab === 'Overdue') return $s === 'OVERDUE';
                                        return false;
                                    }) as $eval)
                                    <tr style="font-size: 12px !important;">
                                        <td><input type="checkbox" name="selected_records[]" value="{{ $eval->teid }}" class="record-checkbox"></td>
                                        <td class="font-weight-bold text-primary">{{ $eval->refnum }}</td>
                                        <td>{{ $eval->empno }}</td>
                                        <td class="font-weight-bold">{{ $eval->fullname }}</td>
                                        <td class="allow-wrap" style="white-space: normal !important; min-width: 150px; line-height: 1.2;">{{ $eval->topic }}</td>
                                        <td>{{ $eval->entryin }}</td>
                                        <td>
                                            @php
                                                $resultColor = match($eval->tresult) {
                                                    'Passed' => 'success',
                                                    'Failed' => 'danger',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge badge-{{ $resultColor }}" style="font-size: 12px !important;">
                                                {{ strtoupper($eval->tresult ?? 'PENDING') }}
                                            </span>
                                        </td>
                                        <td>{{ $eval->dtevaluate ?? '-' }}</td>
                                        <td class="{{ $tab == 'Overdue' ? 'text-danger font-weight-bold' : '' }}">
                                            {{ $eval->duedate }}
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                @php 
                                                    $canView = auth()->user()->hasPermission('evaluation_list');
                                                    $canEdit = auth()->user()->hasPermission('evaluation_edit');
                                                    $canPrint = auth()->user()->hasPermission('evaluation_print');
                                                @endphp
                                                
                                                <a href="{{ $canView ? route('evaluations.show', $eval->teid) : 'javascript:void(0)' }}" 
                                                   class="btn btn-xs btn-info {{ !$canView ? 'disabled-action' : '' }}" title="{{ __('ui.view') }}">
                                                    <i class="bi bi-eye" style="font-size: 12px !important;"></i>
                                                </a>
                                                
                                                <a href="{{ $canEdit ? route('evaluations.edit', $eval->teid) : 'javascript:void(0)' }}" 
                                                   class="btn btn-xs btn-primary {{ !$canEdit ? 'disabled-action' : '' }}" title="{{ __('ui.edit') }}">
                                                    <i class="bi bi-pencil" style="font-size: 12px !important;"></i>
                                                </a>
                                                
                                                <a href="{{ $canPrint ? route('evaluations.print', $eval->teid) : 'javascript:void(0)' }}" 
                                                   target="{{ $canPrint ? '_blank' : '' }}"
                                                   class="btn btn-xs btn-secondary {{ !$canPrint ? 'disabled-action' : '' }}" title="{{ __('ui.print') }}">
                                                    <i class="bi bi-printer" style="font-size: 12px !important;"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endforeach
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Success Modal
        const successSession = "{{ session('evaluation_success') }}";
        if (successSession) {
            $('#successModal').modal('show');
        }

        // DataTable Initialization
        $('.evaluationTable').DataTable({
            "pageLength": 10,
            "order": [[ 1, "desc" ]],
            "columnDefs": [
                { "orderable": false, "targets": 0 }
            ]
        });

        // Clickable Stats Cards
        $('.card-clickable').on('click', function() {
            const url = $(this).data('href');
            if (url) {
                window.location.href = url;
            }
        });

        // Handle Select All
        $('.select-all').on('change', function() {
            const isChecked = $(this).prop('checked');
            $(this).closest('table').find('.record-checkbox').prop('checked', isChecked);
            updateExportButton();
        });

        // Handle Individual Checkbox
        $(document).on('change', '.record-checkbox', function() {
            updateExportButton();
        });

        function updateExportButton() {
            const anyChecked = $('.record-checkbox:checked').length > 0;
            $('#btn-export-main').prop('disabled', !anyChecked);
        }

        $('#btn-export-main').on('click', function() {
            $('#export-form').submit();
        });
    });
</script>
@endsection
