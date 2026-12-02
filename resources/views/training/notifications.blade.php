@extends('layouts.app')

@section('title', 'Employee Training Notifications')

@section('content')
<div class="container-fluid py-4">
    @include('layouts.user_profile_panel', [
        'code' => 'HT02',
        'title' => 'TRAINING TO NOTIFY',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <div class="card shadow-sm main-card">
        <div class="card-header theme-card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Employee Training Notifications (To Evaluate Tracking)</h4>
            <a href="{{ route('training.attendance') }}" class="btn btn-sm btn-light">
                <i class="bi bi-plus-circle"></i> New Attendance Entry
            </a>
        </div>
        <div class="card-body">
            <div class="alert alert-info py-2 small mb-4">
                <i class="bi bi-info-circle-fill"></i> This list shows all employees currently in the 6-month evaluation phase. 
                Records where the <strong>Due Date</strong> has passed or is today have already been automatically emailed to supervisors.
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover theme-table" id="notificationsTable">
                    <thead class="theme-thead">
                        <tr>
                            <th>Ref No</th>
                            <th>Emp No</th>
                            <th>Employee Name</th>
                            <th class="allow-wrap">Training Topic</th>
                            <th>Training Date</th>
                            <th>Evaluation Due</th>
                            <th>Supervisor</th>
                            <th>Supervisor Email</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notifications as $record)
                        <tr>
                            <td class="font-weight-bold text-primary">{{ $record->refnum }}</td>
                            <td>{{ $record->empno }}</td>
                            <td class="font-weight-bold">{{ $record->fullname }}</td>
                            <td class="allow-wrap" style="white-space: normal !important; min-width: 150px; line-height: 1.2;">{{ $record->topic }}</td>
                            <td>{{ $record->entryin }}</td>
                            <td>
                                @php
                                    $dueDate = \Carbon\Carbon::parse($record->duedate);
                                    $isPast = $dueDate->isPast();
                                    $isToday = $dueDate->isToday();
                                @endphp
                                <span class="{{ $isPast ? 'text-danger font-weight-bold' : ($isToday ? 'text-warning font-weight-bold' : '') }}">
                                    {{ $record->duedate }}
                                    @if($isPast && !$isToday)
                                        <br><span class="badge badge-danger" style="font-size: 8px;">NOTIFIED</span>
                                    @elseif($isToday)
                                        <br><span class="badge badge-warning" style="font-size: 8px;">NOTIFYING TODAY</span>
                                    @else
                                        @php
                                            $monthsLeft = max(1, round(now()->diffInMonths($dueDate, false)));
                                        @endphp
                                        <br><small class="text-muted italic" style="font-size: 9px;">Observation ({{ $monthsLeft }}m remaining)</small>
                                    @endif
                                </span>
                            </td>
                            <td>{{ $record->ename }}</td>
                            <td class="text-muted" style="color: rgba(255,255,255,0.5) !important;">{{ $record->eemail }}</td>
                            <td class="text-center">
                                @php 
                                    $status = trim($record->Status);
                                    $badgeClass = ($status === 'OPEN') ? 'badge-open' : (($status === 'CLOSED') ? 'badge-closed' : 'badge-secondary');
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .main-card {
        background-color: var(--bg-card) !important;
        border-color: var(--border-color) !important;
    }
    .theme-card-header {
        background-color: var(--card-header-bg) !important;
        border-bottom: 1px solid var(--border-color) !important;
    }
    .theme-card-header h4 {
        color: var(--text-body) !important;
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    .theme-table {
        color: var(--text-body) !important;
        background-color: transparent !important; /* Let glass-morphism shine through */
        border: none !important;
    }
    
    /* Soften Table Borders to reduce "busy" look */
    .theme-table th, 
    .theme-table td {
        border-color: rgba(255, 255, 255, 0.05) !important; /* Very faint lines */
        font-size: 12px !important;
        color: #e2e8f0 !important; /* Brighter text for dark mode visibility */
    }

    .theme-thead {
        background-color: rgba(255, 255, 255, 0.03) !important;
        color: #fff !important;
    }
    
    [data-theme="light"] .theme-thead {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    .theme-thead th {
        font-size: 12px !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    [data-theme="light"] .theme-thead th {
        border-bottom: 2px solid #cbd5e1 !important;
    }

    [data-theme="light"] .theme-table td {
        color: #000000 !important;
    }
    .italic { font-style: italic; }
</style>

@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        $('#notificationsTable').DataTable({
            "order": [[ 5, "asc" ]],
            "pageLength": 25
        });
    });
</script>
@endsection
