@extends('layouts.app')

@section('title', 'HG09 - TRAINING VERIFICATION STATUS / EVALUATION')

@section('program_code', 'HG09')

@section('styles')
<style>
    /* Light mode top-area readability fix */
    [data-theme="light"] .verification-page-title {
        color: #0f172a !important; 
        text-shadow: 1px 1px 0px rgba(255,255,255,0.8), 1px 1px 2px rgba(0,0,0,0.1) !important; /* 3D effect */
    }
    [data-theme="light"] .verification-note-text {
        color: #1e293b !important;
        font-weight: 500 !important;
    }
    [data-theme="light"] .text-muted {
        color: #334155 !important; /* Darker Slate */
    }
    [data-theme="light"] .text-info {
        color: #004085 !important;
    }
    [data-theme="light"] .text-warning {
        color: #004085 !important; /* Deep Blue in Light Mode */
    }
    [data-theme="light"] .verification-note-header {
        color: #3730a3 !important; /* Indigo-800 for high contrast */
        text-shadow: 0.5px 0.5px 0px rgba(255,255,255,0.5);
    }
    [data-theme="light"] .compact-input.text-warning {
        color: #004085 !important;
        font-weight: 700;
        background: #ffffff !important;
    }
    
    .verification-card {
        background-color: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 12px !important;
        overflow: hidden !important;
    }

    /* Table High-Contrast Hardening */
    .table-verification td,
    .table-verification th {
        font-size: 12px !important;
        color: var(--text-body) !important;
        vertical-align: middle !important;
    }

    /* Narrow font for compact columns */
    .font-narrow {
        font-family: 'Arial Narrow', 'Saira Condensed', sans-serif !important;
        letter-spacing: -0.2px !important;
    }

    /* Larger Toggle Switch for "Done?" column */
    .status-toggle-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 40px;
    }
    .custom-switch.lg .custom-control-label::before {
        height: 1.75rem !important;
        width: 3.25rem !important;
        border-radius: 1rem !important;
        cursor: pointer;
    }
    .custom-switch.lg .custom-control-label::after {
        width: calc(1.75rem - 4px) !important;
        height: calc(1.75rem - 4px) !important;
        border-radius: calc(1.75rem - 4px) !important;
        cursor: pointer;
    }
    .custom-switch.lg .custom-control-input:checked ~ .custom-control-label::after {
        transform: translateX(1.5rem) !important;
    }
    .custom-switch.lg .custom-control-label {
        padding-left: 3.5rem !important;
        padding-top: 0.25rem !important;
    }

    [data-theme="light"] .table-verification thead th {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }

    [data-theme="dark"] .table-verification thead th {
        background-color: #11141d !important;
        color: #cbd5e1 !important;
        border-bottom: 2px solid rgba(255,255,255,0.05) !important;
    }
    .alert .verification-note-text,
    .alert .verification-note-text *,
    .alert .badge,
    .alert i {
        font-size: 12px !important;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 pt-2"> 
    @php
        $emp = Auth::user()->employee;
        $preferName = $emp && !empty(trim($emp->prefername)) ? trim($emp->prefername) : trim(Auth::user()->EmpName);
        
        $clientIp = request()->ip();
        $host = gethostbyaddr($clientIp);
        $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
        if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
            $workstation = gethostname();
        }
        $workstation = strtoupper($workstation);
    @endphp

    @include('layouts.user_profile_panel', [
        'code' => 'HG09',
        'title' => 'TRAINING VERIFICATION STATUS / EVALUATION',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('user.dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <!-- Baris Tajuk dan Penapis (Dipindahkan ke bawah Panel Maklumat Pengguna) -->
    <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
        <div>
            <h4 class="mb-0 font-weight-bold verification-page-title" style="color: var(--text-body); font-size: 14px !important;">
                <i class="bi bi-shield-check mr-2 text-info"></i>{{ __('ui.training') }} {{ __('ui.verification') }}
            </h4>
            <p class="text-muted mb-0" style="font-size: 10px;">{{ __('ui.professional_dev_summary') }}</p>
        </div>
        
        <div class="d-flex align-items-center" style="gap: 15px;">
            <form action="{{ route('training.verification.index') }}" method="GET" class="d-flex align-items-center" style="gap: 10px;">
                <span class="text-muted small font-weight-bold">{{ __('ui.search') }}:</span>
                <select name="filter" class="compact-input text-info" style="width: 140px; font-size: 12px !important;" onchange="this.form.submit()">
                    <option value="PENDING" {{ $filter === 'PENDING' ? 'selected' : '' }}>{{ __('ui.pending') }} {{ __('ui.verify') }}</option>
                    <option value="OPEN" {{ $filter === 'OPEN' ? 'selected' : '' }}>{{ __('ui.open') }} ONLY</option>
                    <option value="ALL" {{ $filter === 'ALL' ? 'selected' : '' }}>{{ __('ui.all_training_records') }}</option>
                </select>

                <span class="text-muted small font-weight-bold ml-2">YEAR:</span>
                <select name="year" class="compact-input text-warning" style="width: 90px; font-size: 12px !important;" onchange="this.form.submit()">
                    @for($i = date('Y'); $i >= 2020; $i--)
                        <option value="{{ $i }}" {{ $year == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </form>
        </div>
    </div>

    <div class="alert shadow-sm d-flex align-items-center py-2 px-4 mb-3" 
         style="background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.25); border-left: 6px solid #6366f1 !important; border-radius: 8px;">
        <i class="bi bi-info-circle-fill mr-4 text-info" style="font-size: 1.2rem;"></i>
        <div class="verification-note-text" style="color: var(--text-body); font-size: 11px; line-height: 1.3;">
            <span class="font-weight-bold verification-note-header" style="font-size: 12px; color: #6366f1; display: block; margin-bottom: 1px;">{{ __('ui.verification_note_title') }}</span> 
            {!! __('ui.verification_note_desc') !!}
        </div>
    </div>


    <div class="card shadow-sm verification-card">
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: calc(100vh - 290px); overflow-y: auto;">
                <table class="table table-hover table-verification mb-0" style="font-size: 12px !important;">
                    <thead class="sticky-top bg-light" style="z-index: 5;">
                        <tr>
                            <th class="ps-4">{{ __('ui.training_code') }}</th>
                            <th>{{ __('ui.training_title') }}</th>
                            <th>{{ __('ui.date_issued') }}</th>
                            <th class="text-center">{{ __('ui.completed') }}?</th>
                            <th>{{ __('ui.status') }}</th>
                            <th>TEE</th>
                            <th>{{ __('ui.methodology') }}</th>
                            <th>{{ __('ui.observation') }}</th>
                            <th class="text-end pe-4">{{ __('ui.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($trainings as $training)
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td class="ps-4 font-weight-bold text-info">{{ $training->TRS }}</td>
                            <td class="font-weight-bold" style="color: var(--text-body);">{{ $training->TName }}</td>
                            <td class="text-muted" style="font-size: 11px !important;">{{ \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') }}</td>
                            <td class="text-center" style="background-color: rgba(255, 159, 67, 0.03);">
                                @php $canTM = auth()->user()->hasPermission('training_management'); @endphp
                                <div class="status-toggle-container">
                                    <div class="custom-control custom-switch lg {{ !$canTM ? 'disabled-action' : '' }}">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                            id="status-{{ $training->TRS }}" 
                                            data-trs="{{ $training->TRS }}"
                                            {{ $training->Status === 'No' ? 'checked' : '' }}
                                            {{ !$canTM ? 'disabled' : '' }}>
                                        <label class="custom-control-label" for="status-{{ $training->TRS }}"></label>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span id="badge-{{ $training->TRS }}" class="badge badge-status-sys {{ $training->Status === 'Yes' ? 'badge-open' : 'badge-closed' }}" style="font-size: 10px !important;">
                                    {{ $training->Status === 'Yes' ? __('ui.open') : __('ui.closed') }}
                                </span>
                            </td>
                            <td>
                                @if($training->TEE_Status === 'Yes')
                                    <span class="badge badge-status-sys bg-info" style="font-size: 10px !important;">{{ __('ui.required') }}</span>
                                @else
                                    <span class="badge badge-status-sys bg-dark" style="opacity: 0.6; font-size: 10px !important;">N/A</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $methodVal = strtoupper(trim($training->methodology ?? ''));
                                    $isOJob = (strpos($methodVal, 'JOB') !== false || strpos($methodVal, 'OBSERVATION') !== false);
                                    $isTest = (strpos($methodVal, 'TEST') !== false || strpos($methodVal, 'PRACTICAL') !== false || strpos($methodVal, 'PAPER') !== false || strpos($methodVal, 'WRITTEN') !== false);
                                    $isDummy = (strpos($methodVal, 'DUMMY') !== false || strpos($methodVal, 'PROJECT') !== false);
                                @endphp
                                <select class="compact-input methodology-select text-warning font-weight-bold font-narrow" 
                                        data-trs="{{ $training->TRS }}" 
                                        style="width: 125px; font-size: 11px !important; border: 1px solid rgba(255,255,255,0.1) !important; border-radius: 4px; padding: 2px 5px;"
                                        {{ $training->TEE_Status !== 'Yes' ? 'disabled' : '' }}>
                                    <option value="On the job observation" {{ $isOJob ? 'selected' : '' }}>{{ __('ui.on_the_job_observation') }}</option>
                                    <option value="Written or Practical Test" {{ $isTest ? 'selected' : '' }}>{{ __('ui.written_practical_test') }}</option>
                                    <option value="Dummy Project" {{ $isDummy ? 'selected' : '' }}>{{ __('ui.dummy_project') }}</option>
                                </select>
                            </td>
                            <td>
                                <select class="compact-input observation-period-select text-info font-weight-bold font-narrow" 
                                            data-trs="{{ $training->TRS }}" 
                                            style="width: 90px; font-size: 11px !important; border: 1px solid rgba(255,255,255,0.1) !important; border-radius: 4px; padding: 2px 5px;"
                                            {{ $training->TEE_Status !== 'Yes' ? 'disabled' : '' }}>
                                        <option value="" style="font-size: 11px !important;">{{ __('ui.default') }} (6m)</option>
                                        @for($m = 6; $m <= 12; $m++)
                                            <option value="{{ $m }}" {{ $training->Observation_Period == $m ? 'selected' : '' }} style="font-size: 11px !important;">
                                                {{ $m }} {{ __('ui.months') }}
                                            </option>
                                        @endfor
                                    </select>
                                </td>
                            <td class="text-end pe-4">
                                <a href="{{ $canTM ? route('training.verification.show', $training->TRS) : 'javascript:void(0)' }}" 
                                   class="btn btn-xs btn-outline-info font-weight-bold {{ !$canTM ? 'disabled-action' : '' }}">
                                    <i class="bi bi-people-fill mr-1"></i> {{ __('ui.verify') }}
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted italic">
                                <i class="bi bi-folder-x d-block h2 mb-2"></i>
                                {{ __('ui.no_training_found') ?: 'No training sessions found' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light border-top border-secondary py-2 px-4 d-flex justify-content-between align-items-center" style="height: 52px; min-height: 52px; box-sizing: border-box;">
            <span class="text-secondary font-weight-bold" style="font-size: 11.5px;">
                <i class="bi bi-shield-check text-primary mr-1"></i> Attendance Verification List (Free Scroll)
            </span>
            <span class="badge badge-primary px-3 py-1 font-monospace" style="font-size: 11.5px; font-weight: 800;">
                TOTAL: {{ count($trainings) }} SESSIONS
            </span>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.status-toggle').on('change', function() {
        const trs = $(this).data('trs');
        const isFinished = $(this).is(':checked');
        const status = isFinished ? 'No' : 'Yes'; // No = DITUTUP, Yes = DIBUKA
        const checkbox = $(this);

        // Mulakan Lapisan Kemajuan Global
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('UPDATING STATUS...', 'Updating session status and synchronizing records.');
        }

        $.ajax({
            url: `/training/verification/${trs}/toggle-status`,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: status
            },
            success: function(response) {
                // Hentikan Lapisan Kemajuan Global
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }

                if(response.success) {
                    // Kemas kini warna lencana dan teks
                    const badge = $(`#badge-${trs}`);
                    if (status === 'No') {
                        badge.removeClass('badge-open').addClass('badge-closed').text('CLOSED');
                    } else {
                        badge.removeClass('badge-closed').addClass('badge-open').text('OPEN');
                    }
                    showAlert('success', 'Status Updated', response.message);
                }
            },
            error: function() {
                // Hentikan Lapisan Kemajuan Global
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                // Kembalikan kotak pilihan jika gagal
                checkbox.prop('checked', !isFinished);
                showAlert('danger', 'Error', 'Failed to update training status.');
            }
        });
    });

    $('.observation-period-select').on('change', function() {
        const trs = $(this).data('trs');
        const period = $(this).val();

        if (typeof window.startProcessing === 'function') {
            window.startProcessing('SAVING PERIOD...', 'Updating individual observation period for this training.');
        }

        $.ajax({
            url: `/training/verification/${trs}/observation-period`,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                observation_period: period
            },
            success: function(response) {
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                if(response.success) {
                    showAlert('success', 'Period Updated', response.message);
                }
            },
            error: function() {
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                showAlert('danger', 'Error', 'Failed to update observation period.');
            }
        });
    });

    $('.methodology-select').on('change', function() {
        const trs = $(this).data('trs');
        const methodology = $(this).val();

        if (typeof window.startProcessing === 'function') {
            window.startProcessing('SAVING METHODOLOGY...', 'Updating default methodology for this training.');
        }

        $.ajax({
            url: `/training/verification/${trs}/methodology`,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                methodology: methodology
            },
            success: function(response) {
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                if(response.success) {
                    showAlert('success', 'Methodology Updated', response.message);
                }
            },
            error: function() {
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                showAlert('danger', 'Error', 'Failed to update methodology.');
            }
        });
    });

    // Jam Langsung untuk suasana stesen kerja
    function updateClock() {
        const now = new Date();
        const hrs = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const secs = String(now.getSeconds()).padStart(2, '0');
        const timeStr = `${hrs}:${mins}:${secs}`;
        const clockEl = document.getElementById('clock');
        if (clockEl) {
            clockEl.innerText = timeStr;
        }
    }
    setInterval(updateClock, 1000);
    updateClock();
});
</script>
@endsection
