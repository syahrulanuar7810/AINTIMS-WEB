@extends('layouts.app')

@section('title', 'HGR1 - TRAINING RELATED REPORTS')
@section('program_code', 'HGR1')

@section('styles')
    @include('evaluations.reports.partials.styles')
@endsection

@section('content')
<div class="sap-container">
    @include('layouts.user_profile_panel', [
        'code' => 'HGR1',
        'title' => 'TRAINING RELATED REPORTS',
        'buttons' => '
            <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <div class="hgr1-viewport-row row">
        <!-- LEFT SIDEBAR: Report Catalog Navigation (Full-Height Card) -->
        @include('evaluations.reports.partials.catalog_sidebar')

        <!-- RIGHT STAGE: Report Workbench (Full-Height Card) -->
        <div class="col-xl-9 col-lg-8 hgr1-col-right">
            <div class="hgr1-card">
                <!-- HG05 Gradient Card Header -->
                <div class="sap-card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important;">
                    <h5 class="sap-card-title mb-0">
                        <i class="bi bi-file-earmark-bar-graph" style="color: #fde047;"></i>
                        <span id="active-report-title">REPORT 1: EMPLOYEE TRAINING HISTORY</span>
                    </h5>
                    <span class="badge badge-warning text-dark font-weight-extrabold px-2 py-0.5" style="font-size: 10px; letter-spacing: 0.5px; border-radius: 3px;" id="report-code-badge">CODE: HGR1-01</span>
                </div>

                <!-- Integrated Filter Panel Bar -->
                @include('evaluations.reports.partials.filter_bar')

                <!-- Document Stage & Viewer Toolbar -->
                @include('evaluations.reports.partials.document_stage')

                @if($canViewGmpMatrix)
                    <iframe id="gmp-matrix-frame" class="d-none" data-src="{{ route('training.gmp_matrix', ['embedded' => 1]) }}" title="GMP Training Qualification Matrix"></iframe>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="hgr1-large-report-modal" tabindex="-1" role="dialog" aria-labelledby="hgr1-large-report-title" aria-describedby="hgr1-large-report-description" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg">
            <div class="modal-header py-2 px-3">
                <h5 id="hgr1-large-report-title" class="modal-title font-weight-bold">
                    <i class="bi bi-exclamation-triangle-fill text-warning mr-2" aria-hidden="true"></i> Large Report
                </h5>
            </div>
            <div class="modal-body" id="hgr1-large-report-description">
                <p>This report is estimated to be <strong><span id="hgr1-large-report-page-count"></span> A4 pages</strong>. It may take longer to generate, print, or save as PDF.</p>
                <p class="mb-0">Choose <strong>Cancel</strong> to narrow the filters or run the report in smaller parts, such as separate date ranges. Choose <strong>OK</strong> to generate the full report.</p>
            </div>
            <div class="modal-footer py-2 px-3">
                <button type="button" id="hgr1-large-report-cancel" class="btn btn-sm btn-secondary px-3" data-dismiss="modal">Cancel</button>
                <button type="button" id="hgr1-large-report-ok" class="btn btn-sm btn-primary px-4" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @include('evaluations.reports.partials.scripts.reports_ojt')
    @include('evaluations.reports.partials.scripts.reports_individual')
    @include('evaluations.reports.partials.scripts.engine')
    <script defer src="{{ asset('assets/vendor/hgr1-pdf/html2canvas-1.4.1.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/hgr1-pdf/pdf-lib-1.17.1.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/hgr1-pdf.js') }}"></script>
@endsection
