@extends('layouts.app')

@section('title', 'HG01 - EMPLOYEE TRAINING RECORD (DEPARTMENTAL)')

@section('program_code', 'HG01')

@section('styles')
    @include('hr.partials.hg01._styles')
    @include('training.partials.listing_reopen_glow')
@endsection

@section('content')
<!-- Top Panel / Greeting bar extension -->
@push('greeting_extra')
<span class="badge-sys-pill badge-program-id" style="background-color: #f59e0b !important; color: #000000 !important; font-weight: 800;">
    <i class="bi bi-person-workspace mr-1"></i> PROGRAM: HG01
</span>
@endpush

<div class="sap-container">
    <!-- SAP-style Sticky Header (HG08 / HG03 Unified Standard) -->
    <div style="position: relative; top: 0; z-index: 1020; background: transparent !important; padding-bottom: 0px; margin-top: 0px !important; margin-bottom: 6px !important; flex-shrink: 0;">
        @include('layouts.user_profile_panel', [
            'code' => 'HG01',
            'title' => 'EMPLOYEE TRAINING RECORD (DEPARTMENTAL)',
            'mode' => 'NORMAL MODE',
            'buttons' => '
                <button type="button" id="btnCancel" class="sap-btn sap-btn-secondary font-weight-bold" onclick="cancelAction()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-x-circle"></i> Cancel</button>
                <button type="button" id="btnNew" class="sap-btn sap-btn-blue font-weight-bold" onclick="triggerNewMode()"><i class="bi bi-file-earmark-plus"></i> New</button>
                <button type="button" id="btnSave" class="sap-btn sap-btn-secondary font-weight-bold" onclick="confirmSave()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-save"></i> Save</button>
                <button type="button" id="btnEdit" class="sap-btn sap-btn-secondary font-weight-bold" onclick="triggerEditMode()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-pencil-square"></i> Edit</button>
                <button type="button" id="btnUpdate" class="sap-btn sap-btn-secondary font-weight-bold" onclick="confirmBulkUpdate()" disabled title="Update Evaluation Period & Status for all session participants" style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-arrow-repeat"></i> Update</button>
                <button type="button" id="btnDelete" class="sap-btn sap-btn-danger font-weight-bold" onclick="confirmDelete()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-trash"></i> Delete</button>
                <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger font-weight-bold"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])
    </div>

    <!-- ═══ 2-COLUMN VIEWPORT LAYOUT (MATCHING LEGACY VB6 HG01 & HG02 UI) ═══ -->
    <div class="hg01-main-layout">
        
        <!-- Docked Reopen Tab (Visible only when Topic Listing is collapsed) -->
        <div id="topic-reopen-dock" class="topic-reopen-dock" onclick="toggleTopicListing()" title="Reopen Topic Listing (Expand Sidebar)">
            <i class="bi bi-chevron-double-right text-warning mb-2" style="font-size: 14px;"></i>
            <span class="topic-reopen-text">TOPIC LISTING</span>
        </div>

        <!-- ════════════════════════════════════════════════════════════════
             COLUMN 1 (LEFT ~30%): TOPIC FINDER & FULL-HEIGHT LISTING
             ════════════════════════════════════════════════════════════════ -->
        <div class="hg01-col hg01-col-left">
            @include('hr.partials.hg01._ojt_catalog')
        </div>

        <!-- ════════════════════════════════════════════════════════════════
             COLUMN 2 (RIGHT ~70%): SESSION FORM, PARTICIPANTS & MULTI-VIEW
             ════════════════════════════════════════════════════════════════ -->
        <div class="hg01-col hg01-col-right">
            <form id="hg01-main-form" autocomplete="off" onsubmit="return false;" class="d-flex flex-column h-100" style="gap: 6px; overflow: hidden;">
                <div style="display: none !important;">
                    <input type="hidden" id="form-mode" value="NEW">
                </div>

                <!-- Card 2.1: Training Session Details -->
                @include('hr.partials.hg01._session_form')

                <!-- Card 2.2: Participants Frame (3 Equal Columns Matching VB6) -->
                @include('hr.partials.hg01._participants_frame')

                <!-- Card 2.3: Multi-View Tabbed Grid (Updated Training by Topic / by Emp No) -->
                @include('hr.partials.hg01._history_tabs')
            </form>
        </div>

    </div>
</div>

<!-- Modal Dialogs -->
@include('hr.partials.hg01._modals')
@endsection

@section('scripts')
    @include('hr.partials.hg01._scripts')
@endsection
