@extends('layouts.app')

@section('title', 'HG05 - TRAINING SESSION REGISTRATION')

@section('program_code', 'HG05')

@section('styles')
    @include('training.session_partials.styles')
    @include('training.partials.listing_panel_styles')
@endsection

@section('content')
<div class="sap-container">
    @include('training.session_partials.toolbar')

    <div class="row row-tight ht05-row" data-listing-layout="hg05">
        <button type="button" class="listing-reopen" aria-controls="hg05SessionListing" aria-expanded="true" aria-label="Show List of Training Session" title="Show List of Training Session">
            <i class="bi bi-chevron-double-right text-warning" aria-hidden="true"></i>
            <span>List of Training Session</span>
        </button>

        <!-- COLUMN 1: Training List (Left, Width 27%) -->
        @include('training.session_partials.column_listing')

        <!-- RIGHT AREA: Columns 2 & 3 Combined (Width 73%) -->
        <div class="col-md-9 ht05-col d-flex flex-column" id="colRightArea" data-listing-content style="gap: 6px;">
            <form id="hg05Form" action="{{ route('training.session.store_hg05') }}" method="POST" class="d-flex flex-column h-100 w-100 mb-0" style="gap: 6px; min-height: 0;">
                @csrf
                <input type="hidden" id="formMethod" name="_method" value="POST">

                <!-- TOP ROW: Column 2 (Training Session Setup) & Column 3 (Participant Details & Staff Training Records) -->
                <div class="row row-tight flex-shrink-0" id="hg05TopCardsRow" style="margin-bottom: 0;">
                    <div class="col-md-7 d-flex flex-column" style="flex: 0 0 58% !important; max-width: 58% !important; overflow: hidden;">
                        @include('training.session_partials.column_form')
                    </div>
                    <div class="col-md-5 d-flex flex-column" style="flex: 0 0 42% !important; max-width: 42% !important; overflow: hidden;">
                        @include('training.session_partials.column_pax_card')
                    </div>
                </div>

                <!-- BOTTOM ROW: Participant List expanding to occupy whole width of Column 2 & 3 -->
                <div class="row row-tight flex-grow-1" id="hg05BottomRosterRow" style="min-height: 0; margin-bottom: 0;">
                    <div class="col-12 h-100">
                        @include('training.session_partials.column_roster')
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Employee Lookup Modal for Participant Section -->
<div class="modal fade" id="modalPaxLookup" tabindex="-1" role="dialog" aria-labelledby="modalPaxLookupLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow-lg border" style="border-color: #cbd5e1 !important; border-radius: 8px;">
            <div class="modal-header py-2 px-3" style="background-color: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold mb-0" id="modalPaxLookupLabel" style="font-size: 12px; color: #ffffff;">
                    <i class="bi bi-person-bounding-box mr-1"></i> Select Employee
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background-color: #f8fafc;">
                <div class="mb-2">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text font-weight-bold bg-white"><i class="bi bi-search"></i></span>
                        </div>
                        <input type="text" id="paxLookupSearch" class="form-control sap-input font-weight-bold" placeholder="Search by Employee No or Name..." oninput="onPaxLookupSearchInput(this.value)" autocomplete="off">
                    </div>
                </div>
                <div class="table-responsive border rounded bg-white" style="max-height: 320px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0 sap-table">
                        <thead class="bg-light sticky-top">
                            <tr>
                                <th style="width: 90px; font-size: 10px;">Emp No</th>
                                <th style="font-size: 10px;">Name</th>
                                <th style="width: 75px; font-size: 10px;">Dept</th>
                                <th style="width: 80px; font-size: 10px;">Grade</th>
                                <th style="font-size: 10px;">Position</th>
                                <th style="width: 60px; font-size: 10px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="paxLookupResultsBody">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted font-italic font-weight-bold">
                                    Type in search box above to find employees...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-1.5 px-3 bg-light d-flex justify-content-between" style="border-top: 1px solid #cbd5e1;">
                <small class="text-muted font-italic" id="paxLookupStatus">Showing search results</small>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold px-3 py-1" data-dismiss="modal" style="font-size: 11px;">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('training.partials.roster_updates')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('training.session_partials.scripts.core')
@include('training.session_partials.scripts.session_list')
@include('training.session_partials.scripts.session_details')
@include('training.session_partials.scripts.dropdowns')
@include('training.session_partials.scripts.participants')
@include('training.session_partials.scripts.submission')
@include('training.partials.listing_panel_script')
@endsection
