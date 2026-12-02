@extends('layouts.app')

@section('title', 'HG06 - TRAINING REGISTRATION (PARTICIPANTS)')

@section('program_code', 'HG06')

@section('styles')
    @include('training.hg06_partials.styles')
@endsection

@section('content')
@php
    $signedEmpNo = trim(auth()->user()->EmpNo ?? '');
    $signedEmpName = trim(auth()->user()->EmpName ?? '');
    $userLevel = auth()->user()->level ?? '01';
    $closeUrl = in_array($userLevel, ['03', '04']) ? route('dashboard') : route('user.dashboard');
@endphp

<div class="sap-container">
    <!-- User Profile Card -->
    @include('layouts.user_profile_panel', [
        'code' => 'HG06',
        'title' => 'TRAINING REGISTRATION (PARTICIPANTS)',
        'mode' => 'NORMAL MODE',
        'show_mode' => true,
        'buttons' => '
            <button type="button" id="btnCancel" class="sap-btn sap-btn-warning font-weight-bold" disabled><i class="bi bi-x-circle"></i> Cancel</button>
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . $closeUrl . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <!-- Main Workspace (Matches HG05 with Swapped Top Row) -->
    <div class="row row-tight hg06-row">
        <!-- COLUMN 1: Training List (Left, Width 27% - Remained as current) -->
        @include('training.hg06_partials.column_listing')

        <!-- RIGHT AREA: Columns 2 & 3 Combined (Width 73%) -->
        <div class="col-md-9 hg06-col d-flex flex-column" id="colRightArea" style="flex: 0 0 calc(73% - 6px) !important; max-width: calc(73% - 6px) !important; gap: 6px; overflow: hidden; height: 100%;">
            
            <!-- TOP ROW: Swapped Column 2 (Participant Details) & Column 3 (Training Session Details) -->
            <div class="row row-tight flex-shrink-0" id="hg06TopCardsRow" style="margin-bottom: 0; gap: 6px; display: flex;">
                <!-- Column 2 (SWAPPED TO LEFT): Participant Details & Staff Training Records (~46%) -->
                <div class="d-flex flex-column" style="flex: 0 0 calc(46% - 3px) !important; max-width: calc(46% - 3px) !important; overflow: hidden; height: 100%;">
                    @include('training.hg06_partials.column_pax_card')
                </div>

                <!-- Column 3 (SWAPPED TO RIGHT): Training Session Details (~54% - Excluded refresh/new button) -->
                <div class="d-flex flex-column" style="flex: 0 0 calc(54% - 3px) !important; max-width: calc(54% - 3px) !important; overflow: hidden; height: 100%;">
                    @include('training.hg06_partials.column_form')
                </div>
            </div>

            <!-- BOTTOM ROW: Participant List expanding to occupy whole width of Column 2 & 3 -->
            <div class="row row-tight flex-grow-1" id="hg06BottomRosterRow" style="min-height: 0; margin-bottom: 0;">
                <div class="col-12 h-100" style="padding: 0 !important;">
                    @include('training.hg06_partials.column_roster')
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Directory Employee Lookup Modal -->
@include('training.hg06_partials.modal_lookup')

@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('training.partials.roster_updates')
    @include('training.hg06_partials.scripts')
@endsection
