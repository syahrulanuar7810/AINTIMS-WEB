@extends('layouts.app')

@section('title', 'System Settings - Admin')

@section('styles')
<style>
    /* Professional Settings Theme */
    .settings-card {
        background-color: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-left: .25rem solid #6366f1 !important; /* Indigo accent */
    }

    .settings-label {
        font-size: 12px;
        color: #cbd5e1;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 5px;
    }

    .table-settings td, .table-settings th {
        border-color: rgba(255, 255, 255, 0.05) !important;
        vertical-align: middle !important;
    }

    [data-theme="dark"] .table-settings thead th {
        background-color: rgba(0, 0, 0, 0.3) !important;
        color: #ff9f43 !important;
    }



    /* Custom Toggle Styling */
    .custom-switch .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
    }

    /* Light mode fixes for dark-stuck fields */
    [data-theme="light"] .compact-input,
    [data-theme="light"] input.compact-input,
    [data-theme="light"] select.compact-input {
        background-color: #ffffff !important;
        color: var(--text-body) !important;
        border: 1px solid #94a3b8 !important;
    }
    [data-theme="light"] .compact-input::placeholder {
        color: #64748b !important;
    }
    [data-theme="light"] .card-header.bg-black {
        background-color: var(--card-header-bg) !important;
        border-color: var(--border-color) !important;
    }
    [data-theme="light"] .card-header .text-white {
        color: var(--text-body) !important;
    }
    [data-theme="light"] #user-search {
        background-color: #ffffff !important;
        color: var(--text-body) !important;
    }
    [data-theme="light"] .input-group-text.bg-dark {
        background-color: #e2e8f0 !important;
        color: #334155 !important;
        border-color: #94a3b8 !important;
    }
    [data-theme="light"] .alert.bg-dark {
        background-color: #eef2f7 !important;
        color: #475569 !important;
        border-color: #cbd5e1 !important;
    }
    [data-theme="light"] td.text-white-50 {
        color: #475569 !important;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4">
    @include('layouts.user_profile_panel', [
        'code' => 'AD02',
        'title' => 'SYSTEM SETTINGS',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])
    
    <div class="card shadow-sm settings-card mb-4">
        <div class="card-header bg-black py-2 border-bottom border-secondary">
            <h6 class="m-0 font-weight-bold text-white small text-uppercase">
                <i class="bi bi-clock-history mr-2 text-info"></i>1. Evaluation Timeframe Configuration
            </h6>
        </div>
        <div class="card-body p-3">
            <form action="{{ route('admin.settings.update') }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-5 border-right border-secondary">
                        <div class="settings-label">Default Observation Period</div>
                        <p class="small text-muted mb-2">Duration a supervisor observes staff before evaluation.</p>
                        <div class="input-group input-group-sm">
                            <select name="observation_period_months" class="compact-input text-warning" style="flex: 1;" onchange="this.form.submit()">
                                @for($i=1; $i<=12; $i++)
                                    <option value="{{ $i }}" {{ ($settings['observation_period_months'] ?? 6) == $i ? 'selected' : '' }}>{{ $i }} Month{{ $i > 1 ? 's' : '' }}{{ $i == 6 ? ' (Standard Minimum)' : '' }}</option>
                                @endfor
                            </select>
                            <div class="input-group-append">
                                <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-calendar-check"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="settings-label">Completion Window</div>
                        <p class="small text-muted mb-2">Days allowed for supervisor to complete the form.</p>
                        <div class="input-group input-group-sm">
                            <select name="evaluation_window_days" class="compact-input text-success" style="flex: 1;">
                                @foreach([7, 10, 14, 21, 30] as $days)
                                    <option value="{{ $days }}" {{ ($settings['evaluation_window_days'] ?? 14) == $days ? 'selected' : '' }}>{{ $days }} Working Days</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                                <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-stopwatch"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end justify-content-end">
                        <button type="submit" class="btn btn-warning btn-sm btn-glow-orange font-weight-bold w-100" style="height: 31px; color:#000;">
                            <i class="bi bi-save mr-1"></i> UPDATE
                        </button>
                    </div>
                </div>
                <input type="hidden" name="bulk_update" value="1">
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="card shadow-sm settings-card mb-4" style="border-left-color: #06b6d4 !important;">
                <div class="card-header bg-black py-2 d-flex justify-content-between align-items-center border-bottom border-secondary">
                    <h6 class="m-0 font-weight-bold text-white small text-uppercase">
                    <i class="bi bi-database-fill-check mr-2 text-info"></i>2. Local Employee Metadata
                    </h6>
                    <form action="{{ route('admin.settings') }}" method="GET" class="d-flex" style="width: 220px;">
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" id="user-search" class="compact-input" 
                                placeholder="Search EmpNo..." 
                                value="{{ $search ?? '' }}"
                                style="border-radius: 4px 0 0 4px !important; border-right: none !important; flex: 1;">
                            <div class="input-group-append">
                                <button type="submit" class="input-group-text bg-dark border-secondary text-muted" 
                                    style="border-radius: 0 4px 4px 0 !important; border-left: 1px solid rgba(255,255,255,0.1) !important; height: 30px; cursor: pointer;">
                                    <i class="bi bi-search" style="font-size: 12px;"></i>
                                </button>                                   
                            </div>                      
                        </div>
                        @if($search)
                            <a href="{{ route('admin.settings') }}" class="btn btn-sm btn-link text-muted p-0 ml-2 d-flex align-items-center" title="Clear Search">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        @endif
                    </form>
                        </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="height: 420px; max-height: 420px; overflow-y: auto;">
                        <table class="table table-settings table-hover mb-0" id="user-role-table" style="font-size: 12px;">
                            <thead class="sticky-top bg-light" style="z-index: 5;">
                                <tr>
                                    <th class="px-3">EMP NO</th>
                                    <th>NAME</th>
                                    <th>EMAIL</th>
                                    <th class="text-center">STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employees as $emp)
                                <tr class="user-row">
                                    <td class="px-3 font-weight-bold text-info">{{ $emp->emp_no }}</td>
                                    <td>{{ $emp->name }}</td>
                                    <td class="text-muted">{{ $emp->email }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-success" style="font-size: 12px;">SYNCED</span>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center py-4">No records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-2 border-top border-secondary d-flex justify-content-between align-items-center bg-light" style="height: 44px; min-height: 44px; box-sizing: border-box;">
                        <span class="text-secondary font-weight-bold" style="font-size: 11px;">
                            <i class="bi bi-person-lines-fill mr-1 text-primary"></i> Free Scroll User Directory
                        </span>
                        <span class="badge badge-primary px-2.5 py-1 font-monospace" style="font-size: 11px; font-weight: 800;">
                            TOTAL: {{ count($employees) }} USERS
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card shadow-sm settings-card mb-4" style="border-left-color: #eab308 !important;">
                <div class="card-header bg-black py-2 border-bottom border-secondary">
                    <h6 class="m-0 font-weight-bold text-white small text-uppercase">
                        <i class="bi bi-gear-wide-connected mr-2 text-warning"></i>3. Global System Settings
                    </h6>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('admin.settings.update') }}" method="POST" class="mb-3">
                        @csrf
                        <div class="settings-label">Application Mode</div>
                        <input type="hidden" name="key" value="app_mode">
                        @php $currentMode = $settings['app_mode'] ?? 'production'; @endphp
                        <select name="value" class="compact-input" onchange="this.form.submit()">
                            <option value="production" {{ $currentMode == 'production' ? 'selected' : '' }}>PRODUCTION</option>
                            <option value="maintenance" {{ $currentMode == 'maintenance' ? 'selected' : '' }}>MAINTENANCE</option>
                            <option value="development" {{ $currentMode == 'development' ? 'selected' : '' }}>DEVELOPMENT</option>
                        </select>
                    </form>

                    <form action="{{ route('admin.settings.update') }}" method="POST" class="mb-3">
                        @csrf
                        <div class="settings-label">Notification Email (HR)</div>
                        <input type="hidden" name="key" value="hr_notification_email">
                        <div class="input-group input-group-sm">
                            <input type="email" name="value" class="compact-input" value="{{ $settings['hr_notification_email'] ?? '' }}" placeholder="hr@example.com">
                            <div class="input-group-append">
                                <button class="btn btn-warning btn-sm btn-glow-orange px-3" type="submit" style="color:#000; font-weight:bold;">SET</button>
                            </div>
                        </div>
                    </form>

                    <div class="alert bg-dark border-secondary mb-0 p-2" style="font-size: 12px; color: #cbd5e1;">
                        <i class="bi bi-info-circle text-info mr-2"></i> These settings override all local configurations globally.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm settings-card mb-4" style="border-left-color: #22c55e !important;">
        <div class="card-header bg-black py-2 border-bottom border-secondary">
            <h6 class="m-0 font-weight-bold text-white small text-uppercase">
                <i class="bi bi-shield-lock-fill mr-2 text-success"></i>4. Page Access Permissions
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-settings mb-0" style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th class="px-3">MODULE / PAGE</th>
                            @foreach($allLevels as $level)
                            <th class="text-center">LVL {{ $level }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modules as $module)
                        <tr>
                            <td class="px-3 font-weight-bold text-uppercase text-white-50">{{ str_replace('_', ' ', $module) }}</td>
                            @foreach($allLevels as $level)
                            <td class="text-center">
                                @php
                                    $isAllowed = isset($permissions[$level]) && $permissions[$level]->where('module', $module)->first() && $permissions[$level]->where('module', $module)->first()->is_allowed;
                                @endphp
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input permission-toggle" 
                                           id="perm_{{ $level }}_{{ $module }}"
                                           data-level="{{ $level }}"
                                           data-module="{{ $module }}"
                                           {{ $isAllowed || $level === '04' ? 'checked' : '' }}
                                           {{ $level === '04' ? 'disabled' : '' }}>                                    <label class="custom-control-label" for="perm_{{ $level }}_{{ $module }}"></label>
                                </div>
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Permission toggle logic
    $('.permission-toggle').on('change', function() {
        const level = $(this).data('level');
        const module = $(this).data('module');
        const is_allowed = $(this).is(':checked') ? 1 : 0;

        // Start Global Progress Overlay
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('UPDATING PERMISSION...', 'Adjusting access levels across the system.');
        }

        $.ajax({
            url: "{{ route('admin.permissions.update') }}",
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                level: level,
                module: module,
                is_allowed: is_allowed
            },
            success: function(response) {
                console.log('Permission updated');
                // Stop Global Progress Overlay
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
            },
            error: function(xhr) {
                // Stop Global Progress Overlay
                if (typeof window.stopProcessing === 'function') {
                    window.stopProcessing();
                }
                showAlert('danger', 'Error', 'Failed to update permission.');
                $(this).prop('checked', !$(this).is(':checked'));
            }
        });
    });

    // User Search Logic - Auto-submit on type (Debounced)
    let searchTimeout;
    $('#user-search').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            $(this).closest('form').submit();
        }, 800);
    });

    // Employee Lookup Logic
    $('#btn-lookup-user').click(function() {
        const empno = $('#modal_emp_no').val();
        if(!empno) return;

        $('#lookup-status').text('Checking...').attr('class', 'form-text text-muted');
        
        $.ajax({
            url: '/api/employees/' + empno,
            method: 'GET',
            success: function(data) {
                $('#lookup-status').html('<i class="bi bi-check-circle-fill"></i> Found in System: <strong>' + (data.name || data.empname) + '</strong>').attr('class', 'form-text text-success');
                $('#local-fields').hide();
                $('#modal_register_local').val('0');
                $('#modal_name, #modal_email').prop('required', false);
            },
            error: function() {
                $('#lookup-status').html('<i class="bi bi-info-circle-fill"></i> Not found in Legacy. Register as local user?').attr('class', 'form-text text-warning');
                $('#local-fields').slideDown();
                $('#modal_register_local').val('1');
                $('#modal_name, #modal_email').prop('required', true);
            }
        });
    });
});
</script>
@endsection
