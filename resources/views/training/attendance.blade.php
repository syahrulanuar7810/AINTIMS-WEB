@extends('layouts.app')

@section('title', 'HG08 - EMPLOYEE TRAINING ATTENDANCE')
@section('program_code', 'HG08')

@section('styles')
    @include('training.attendance_partials.styles')
    @include('training.partials.listing_panel_styles')
@endsection

@section('content')
<div class="sap-container">
    @include('training.attendance_partials.toolbar')

    <div class="row row-tight hg08-main-row" data-listing-layout="hg08">
        <button type="button" class="listing-reopen" aria-controls="hg08SessionListing" aria-expanded="true" aria-label="Show List of Training Session" title="Show List of Training Session">
            <i class="bi bi-chevron-double-right text-warning" aria-hidden="true"></i>
            <span>List of Training Session</span>
        </button>

        @include('training.attendance_partials.column_sessions')
        <div class="col-md-9 hg08-col-right" id="colRightArea" data-listing-content style="overflow: hidden;">
            <div id="hg08TopCardContainer" style="flex: 0 0 auto; width: 100%; margin-bottom: 0;">
                @include('training.attendance_partials.column_details')
            </div>
            <div id="hg08BottomRosterContainer" style="flex: 1 1 0; min-height: 0; width: 100%; display: flex; flex-direction: column; overflow: hidden; margin-bottom: 0;">
                @include('training.attendance_partials.column_roster')
            </div>
        </div>
    </div>
</div>

@include('training.attendance_partials.modals.qr_modals')
@include('training.attendance_partials.modals.verification_modal')
@include('training.attendance_partials.modals.quiz_builder_modal')
@endsection

@section('scripts')
    @include('training.partials.roster_updates')
    @include('training.attendance_partials.scripts.core')
    @include('training.attendance_partials.scripts.verification')
    @include('training.attendance_partials.scripts.session_list')
    @include('training.attendance_partials.scripts.session_details')
    @include('training.attendance_partials.scripts.roster_table')
    <script src="{{ asset('assets/qrcode-generator-2.0.4.js') }}"></script>
    @include('training.attendance_partials.scripts.qr_logic')
    @include('training.partials.listing_panel_script')
@endsection
