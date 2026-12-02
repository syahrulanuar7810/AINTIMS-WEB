@extends('layouts.app')

@section('title', 'HG03 - TRAINING TOPIC MASTER')
@section('program_code', 'HG03')

@section('styles')
    @include('training.topics.partials.styles')
    @include('training.partials.listing_panel_styles')
@endsection

@section('content')
<div class="sap-container">

    @include('layouts.user_profile_panel', [
        'code' => 'HG03',
        'title' => 'TRAINING TOPIC MASTER',
        'buttons' => '
            <button type="button" id="btnCancel" class="sap-btn sap-btn-secondary font-weight-bold" onclick="cancelEditMode()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-slash-circle"></i> Cancel</button>
            <button type="button" id="btnNew" class="sap-btn sap-btn-blue font-weight-bold" onclick="initNewTopic()"><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn sap-btn-blue font-weight-bold" onclick="enableEditMode()"><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-secondary font-weight-bold" onclick="submitMainForm()" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger font-weight-bold" onclick="deleteActiveTopic()"><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn sap-btn-blue font-weight-bold" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="bi bi-printer"></i> Print</button>
            <a href="' . url('/dashboard') . '" class="sap-btn sap-btn-danger font-weight-bold"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    @if(session('success'))
        <div class="alert alert-success py-2 small mb-3 shadow-sm"><i class="bi bi-check-circle-fill mr-1"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 small mb-3 shadow-sm"><i class="bi bi-exclamation-triangle-fill mr-1"></i> {{ session('error') }}</div>
    @endif

    <div class="row row-tight hg03-main-row" data-listing-layout="hg03">
        <button type="button" class="listing-reopen" aria-controls="hg03TopicListing" aria-expanded="true" aria-label="Show Registered Training Topics" title="Show Registered Training Topics">
            <i class="bi bi-chevron-double-right text-warning" aria-hidden="true"></i>
            <span>Registered Training Topics</span>
        </button>

        <!-- LEFT: Training Topics High-Density Directory -->
        @include('training.topics.partials.sidebar_filter')

        <!-- RIGHT: Fiori Tab Panels -->
        @include('training.topics.partials.detail_tabs')
    </div>
</div>

<!-- All Modals for HG03 -->
@include('training.topics.partials.modals')
@endsection

@section('scripts')
    @include('training.topics.partials.scripts.topic_master')
    @include('training.topics.partials.scripts.ojt_criteria')
    @include('training.partials.listing_panel_script')
@endsection
