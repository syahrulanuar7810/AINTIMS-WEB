@extends('layouts.app')

@section('title', 'AD03: Audit Trail - Admin')

@section('styles')
<style>
    /* Mandatory High-Contrast Executive Light Mode for AD03 */
    body {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    .audit-filter-card,
    .audit-table-card {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06) !important;
    }

    .audit-filter-card .card-body {
        background-color: #ffffff !important;
        border-radius: 8px !important;
        padding: 16px 20px !important;
    }

    /* Input & Search controls */
    .theme-filter-label {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .theme-filter-input {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border: 1.5px solid #94a3b8 !important;
        height: 36px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        border-radius: 4px !important;
    }

    .theme-filter-input:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.2) !important;
        background-color: #ffffff !important;
        color: #0f172a !important;
    }

    /* Buttons */
    .btn-audit-search {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        height: 36px !important;
        padding: 0 18px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
    }
    .btn-audit-search:hover {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }

    .btn-audit-clear {
        background-color: #f1f5f9 !important;
        border: 1.5px solid #94a3b8 !important;
        color: #334155 !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        height: 36px !important;
        padding: 0 16px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: all 0.2s ease-in-out !important;
    }
    .btn-audit-clear:hover {
        background-color: #e2e8f0 !important;
        color: #0f172a !important;
        border-color: #64748b !important;
        text-decoration: none !important;
    }

    .btn-audit-export {
        background-color: #15803d !important;
        border: 1.5px solid #15803d !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        height: 32px !important;
        padding: 0 16px !important;
        border-radius: 4px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
        transition: all 0.2s ease-in-out !important;
    }
    .btn-audit-export:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(21, 128, 61, 0.35) !important;
    }
    .btn-audit-export:disabled {
        background-color: #cbd5e1 !important;
        border-color: #cbd5e1 !important;
        color: #64748b !important;
        cursor: not-allowed !important;
    }

    /* Table styling & Executive Contrast */
    .audit-table {
        background-color: #ffffff !important;
        margin-bottom: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    html body [data-theme="light"] .audit-table thead th,
    html body .audit-table thead th {
        background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%) !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        border-top: none !important;
        border-bottom: 2px solid #ea580c !important;
        padding: 10px 12px !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
    }

    html body .audit-table tbody tr {
        background-color: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
        transition: background-color 0.15s ease, color 0.15s ease !important;
    }

    html body .audit-table tbody tr:nth-of-type(even) {
        background-color: #f8fafc !important;
    }

    html body .audit-table tbody td {
        padding: 9px 12px !important;
        vertical-align: middle !important;
        border-top: none !important;
        border-bottom: 1px solid #e2e8f0 !important;
        font-size: 11.5px !important;
        color: #0f172a !important;
    }

    /* Table Row Mouse Hover Standard (HG08 Standard) */
    .audit-table tbody tr:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    .audit-table tbody tr:hover td:first-child {
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    .audit-table tbody tr:hover .text-col-user {
        color: #004085 !important;
    }
    .audit-table tbody tr:hover .text-col-page {
        color: #004085 !important;
    }

    /* High-contrast columns */
    .text-col-user {
        color: #004085 !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px;
    }
    .text-col-name {
        color: #0f172a !important;
        font-weight: 700 !important;
    }
    .text-col-page {
        color: #0369a1 !important;
        font-weight: 700 !important;
        letter-spacing: 0.3px;
    }
    .text-col-desc {
        color: #1e293b !important;
        font-weight: 500 !important;
        line-height: 1.35 !important;
    }
    .text-col-time {
        color: #334155 !important;
        font-weight: 700 !important;
        font-family: monospace, sans-serif !important;
        font-size: 11.5px !important;
    }

    /* Action Badges */
    .badge-act-view {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }
    .badge-act-insert {
        background-color: #15803d !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }
    .badge-act-update {
        background-color: #b45309 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }
    .badge-act-delete {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }
    .badge-act-login {
        background-color: #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }
    .badge-act-default {
        background-color: #475569 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
    }

    /* Details Eye Button */
    .btn-log-view {
        background-color: #f1f5f9 !important;
        border: 1.5px solid #004085 !important;
        color: #004085 !important;
        width: 30px !important;
        height: 30px !important;
        border-radius: 4px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }
    .btn-log-view:hover {
        background-color: #004085 !important;
        color: #ffffff !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.4) !important;
    }

    /* Light Mode Modal Details */
    #logDetailModal .modal-content {
        background-color: #ffffff !important;
        border: 2px solid #004085 !important;
        border-radius: 8px !important;
        color: #0f172a !important;
    }
    #logDetailModal .modal-header {
        background: linear-gradient(90deg, #0f172a 0%, #004085 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        color: #ffffff !important;
        padding: 12px 20px !important;
    }
    #logDetailModal .modal-header .modal-title {
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 13px !important;
        letter-spacing: 0.5px !important;
    }
    #logDetailModal .modal-header .close {
        color: #ffffff !important;
        opacity: 0.85 !important;
    }
    #logDetailModal .modal-header .close:hover {
        opacity: 1 !important;
    }
    #logDetailModal .modal-footer {
        background-color: #f8fafc !important;
        border-top: 1px solid #cbd5e1 !important;
    }
    #logDetailModal pre {
        background-color: #0f172a !important;
        color: #38bdf8 !important;
        border: 1px solid #334155 !important;
        border-radius: 6px !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
    }
</style>
@endsection

@section('content')
@include('layouts.user_profile_panel', [
    'code' => 'AD03',
    'title' => 'AUDIT TRAIL',
    'buttons' => '
        <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
        <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
        <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
        <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
        <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
        <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
    '
])

<!-- Search and Date Filter -->
<div class="card audit-filter-card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit') }}" class="row align-items-end">
            <div class="col-md-4">
                <label class="theme-filter-label"><i class="bi bi-search mr-1"></i> Search Query</label>
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control theme-filter-input" placeholder="Search user ID, name, action, page, or description...">
                    @if(request('search'))
                        <div class="input-group-append">
                            <a href="{{ route('admin.audit') }}" class="btn btn-outline-secondary d-flex align-items-center"><i class="bi bi-x"></i></a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-md-2">
                <label class="theme-filter-label"><i class="bi bi-calendar3 mr-1"></i> From Date</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control theme-filter-input">
            </div>
            <div class="col-md-2">
                <label class="theme-filter-label"><i class="bi bi-calendar3 mr-1"></i> To Date</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control theme-filter-input">
            </div>
            <div class="col-md-4 d-flex align-items-end" style="gap: 8px;">
                <button type="submit" class="btn-audit-search flex-grow-1"><i class="bi bi-funnel-fill"></i> Filter Records</button>
                <a href="{{ route('admin.audit') }}" class="btn-audit-clear"><i class="bi bi-arrow-counterclockwise mr-1"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2 px-1">
    <div class="d-flex align-items-center" style="gap: 12px;">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" id="select-all" class="custom-control-input">
            <label for="select-all" class="custom-control-label font-weight-bold" style="color: #0f172a; font-size: 11.5px; cursor: pointer;">SELECT ALL</label>
        </div>
        <button type="button" id="btn-export" class="btn-audit-export {{ !auth()->user()->hasPermission('audit_trail') ? 'disabled-action' : '' }}" disabled>
            <i class="bi bi-file-earmark-arrow-down-fill"></i> Export Selected
        </button>
    </div>
    <div class="font-weight-bold" style="color: #475569; font-size: 11px;">
        <i class="bi bi-shield-shaded text-primary mr-1"></i> Showing latest records: <span class="badge badge-dark text-white px-2 py-1" style="font-size: 11px;">{{ number_format(count($logs)) }} total</span>
    </div>
</div>

<div class="card audit-table-card">
    <div class="table-responsive" style="max-height: calc(100vh - 290px); overflow-y: auto;">
        <form id="export-form" method="POST" action="{{ route('admin.audit.export') }}">
            @csrf
            <table class="table audit-table align-middle">
                <thead class="sticky-top bg-light" style="z-index: 5;">
                    <tr>
                        <th style="width: 38px;" class="text-center"></th>
                        <th style="width: 45px;" class="text-center">#</th>
                        <th style="width: 90px;">User ID</th>
                        <th style="width: 140px;">User Name</th>
                        <th style="width: 90px;" class="text-center">Action</th>
                        <th style="width: 160px;">Page / Screen</th>
                        <th>Description</th>
                        <th style="width: 95px;" class="text-center">Date</th>
                        <th style="width: 85px;" class="text-center">Time</th>
                        <th style="width: 60px;" class="text-center">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="text-center">
                            <div class="custom-control custom-checkbox" style="min-height: 1.2rem;">
                                <input type="checkbox" name="selected_records[]" value="{{ $log->ID }}" class="custom-control-input record-checkbox" id="check-{{ $log->ID }}">
                                <label class="custom-control-label" for="check-{{ $log->ID }}" style="cursor: pointer;"></label>
                            </div>
                        </td>
                        <td class="text-center font-weight-bold" style="color: #64748b;">
                            {{ $loop->iteration }}
                        </td>
                        <td class="text-col-user">{{ $log->USER_ID }}</td>
                        <td class="text-col-name">{{ $log->USER_NAME }}</td>
                        <td class="text-center">
                            @php
                                $act = strtolower($log->ACTION_TYPE);
                                $badgeClass = match ($act) {
                                    'insert', 'create' => 'badge-act-insert',
                                    'update' => 'badge-act-update',
                                    'delete', 'cancel' => 'badge-act-delete',
                                    'view' => 'badge-act-view',
                                    'login' => 'badge-act-login',
                                    default => 'badge-act-default'
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">{{ strtoupper($log->ACTION_TYPE) }}</span>
                        </td>
                        <td class="text-col-page">{{ $log->PAGE_NAME }}</td>
                        <td class="text-col-desc" style="white-space: normal !important; min-width: 260px;">{{ $log->DESCRIPTION }}</td>
                        <td class="text-center text-col-time">{{ $log->ADDDATE }}</td>
                        <td class="text-center text-col-time">{{ $log->ADDTIME }}</td>
                        <td class="text-center">
                            <button type="button" class="btn-log-view view-log-detail" 
                                    data-old="{{ json_encode($log->OLD_VALUES) }}" 
                                    data-new="{{ json_encode($log->NEW_VALUES) }}"
                                    data-purpose="{{ $log->SIGNATURE_PURPOSE }}"
                                    data-esign="{{ $log->ESIGN_DATE }}"
                                    data-id="{{ $log->ID }}"
                                    title="View Detailed Payload">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 font-weight-bold" style="color: #64748b; font-size: 13px;">
                            <i class="bi bi-inbox d-block mb-2" style="font-size: 28px; color: #94a3b8;"></i>
                            No audit trail records found matching filter criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </form>
    </div>
</div>

<!-- Modal for Log Details -->
<div class="modal fade" id="logDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-check mr-2 text-warning"></i>Audit Log Record Details</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-4 px-4" style="background-color: #ffffff;">
                <!-- E-Sign Header -->
                <div id="esign-section" class="mb-4 p-3 rounded d-none" style="background: #eff6ff; border: 1.5px solid #bfdbfe; border-left: 5px solid #004085;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small font-weight-bold text-uppercase" style="color: #004085;">GAMP 5 Electronic Signature Verification</div>
                            <h6 id="detail-purpose" class="font-weight-bold mb-0" style="color: #0f172a;">PURPOSE</h6>
                        </div>
                        <div class="text-right">
                            <div class="small font-weight-bold text-uppercase" style="color: #64748b;">Signed Timestamp</div>
                            <div id="detail-esign-date" class="small font-weight-bold" style="color: #15803d; font-family: monospace;">DATE</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 border-right" style="border-color: #e2e8f0 !important;">
                        <h6 class="font-weight-bold small text-uppercase mb-2" style="color: #dc2626;"><i class="bi bi-dash-circle-fill mr-1"></i> Original (Old Values)</h6>
                        <div id="old-values-content" class="overflow-auto" style="max-height: 320px;">
                            <pre class="p-2.5 mb-0"></pre>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="font-weight-bold small text-uppercase mb-2" style="color: #15803d;"><i class="bi bi-plus-circle-fill mr-1"></i> Updated (New Values)</h6>
                        <div id="new-values-content" class="overflow-auto" style="max-height: 320px;">
                            <pre class="p-2.5 mb-0"></pre>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary font-weight-bold px-4" data-dismiss="modal" style="font-size: 11px; height: 32px;">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="card-footer bg-light border border-secondary rounded py-2 px-3 d-flex justify-content-between align-items-center mt-3 mb-5" style="height: 50px; min-height: 50px; box-sizing: border-box;">
    <div class="font-weight-bold" style="color: #475569; font-size: 11.5px;">
        <i class="bi bi-shield-lock-fill mr-1 text-primary"></i> Free Scroll Audit Trail (Displaying latest {{ count($logs) }} log entries)
    </div>
    <span class="badge badge-primary px-3 py-1 font-monospace" style="font-size: 11.5px; font-weight: 800;">
        {{ count($logs) }} RECORDS
    </span>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('#select-all').change(function() {
        $('.record-checkbox').prop('checked', $(this).prop('checked'));
        updateExportButton();
    });

    $('.record-checkbox').change(function() {
        updateExportButton();
        if(!$(this).prop('checked')) {
            $('#select-all').prop('checked', false);
        }
    });

    function updateExportButton() {
        var anyChecked = $('.record-checkbox:checked').length > 0;
        $('#btn-export').prop('disabled', !anyChecked);
    }

    $('#btn-export').click(function() {
        $('#export-form').submit();
    });

    $('.view-log-detail').click(function() {
        const oldData = $(this).data('old');
        const newData = $(this).data('new');
        const purpose = $(this).data('purpose');
        const esignDate = $(this).data('esign');

        // Populate JSON views
        $('#old-values-content pre').text(JSON.stringify(oldData, null, 4) || 'N/A');
        $('#new-values-content pre').text(JSON.stringify(newData, null, 4) || 'N/A');

        // E-Sign Section
        if (purpose || esignDate) {
            $('#esign-section').removeClass('d-none');
            $('#detail-purpose').text(purpose || 'AUTHENTICATION ONLY');
            $('#detail-esign-date').text(esignDate || 'N/A');
        } else {
            $('#esign-section').addClass('d-none');
        }

        $('#logDetailModal').modal('show');
    });
});
</script>
@endsection
