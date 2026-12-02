@extends('layouts.app')

@section('title', __('ui.training_repository_system'))

@section('program_code', 'HG01')

@section('styles')
<style>
    .clickable-row, .clickable-row * { cursor: pointer !important; transition: 0.2s; }
    .clickable-row:hover { background-color: rgba(255, 159, 67, 0.1) !important; color: #ff9f43 !important; }

    /* Penggayaan Hasil Carian */
    .search-overlay {
        z-index: 1000;
        background-color: #1a1c2c;
        border: 1px solid #ff9f43;
        max-height: 200px;
        overflow-y: auto;
    }

    [data-theme="dark"] .table-dark-sys { background-color: transparent !important; }
    
    /* Pastikan kad mempunyai penggayaan obsidian mendalam yang konsisten */
    .main-card {
        background-color: var(--bg-card) !important;
        border: 1px solid rgba(255, 159, 67, 0.2) !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .main-card .card-header h6 {
        font-size: 14px !important;
        letter-spacing: 0.5px !important;
    }

    /* Penggayaan agresif untuk memastikan perubahan visual */
    #training_list_content .repo-item {
        padding: 6px 10px !important;
        margin-bottom: 6px !important;
        background: #11141d !important;
        border: 1px solid rgba(255, 159, 67, 0.1) !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        transition: all 0.1s ease !important;
        display: flex !important;
        align-items: start !important;
        gap: 10px !important;
    }
    
    #training_list_content .repo-item:hover { 
        background: #1a1c2c !important; 
        border-color: #ff9f43 !important;
    }

    #training_list_content .repo-item.active {
        background: #1a1c2c !important;
        border-color: #ff9f43 !important;
    }

    #training_list_content .repo-stats {
        display: flex !important;
        gap: 5px !important;
        border-right: 1px solid rgba(255,255,255,0.05) !important;
        padding-right: 8px !important;
        flex-shrink: 0 !important;
        border-bottom: none !important;
        padding-bottom: 0 !important;
    }

    #training_list_content .repo-badge {
        font-size: 12px !important;
        font-weight: 800 !important;
        color: #ff9f43 !important;
        text-transform: uppercase !important;
        background: rgba(255,159,67,0.1);
        padding: 2px 5px;
        border-radius: 3px;
    }

    #training_list_content .repo-title {
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #ffffff !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        flex-grow: 1 !important;
    }

    .detail-grid { display: grid; grid-template-columns: 80px 1fr; gap: 5px; }
    .detail-label { font-size: 12px; color: #cbd5e1; font-weight: 800; text-transform: uppercase; }

    /* Pencari Kakitangan & Maklumat Latihan Bersepadu — span mengelakkan label tema global {} / kejanggalan bootstrap */
    .compact-row { display: flex; align-items: center; margin-bottom: 4px; gap: 8px; }
    .tr-rec-field-cap {
        display: inline-block;
        box-sizing: border-box;
        font-size: 12px !important;
        line-height: 1.2 !important;
        font-weight: 700 !important;
        color: #cbd5e1;
        text-transform: uppercase;
        width: 100px;
        flex-shrink: 0;
        margin: 0 !important;
        padding: 0 !important;
        white-space: nowrap;
        vertical-align: baseline;
    }
    .compact-input { 
        background-color: transparent !important; 
        border: none !important; 
        color: #fff !important; 
        font-size: 12px !important; 
        height: auto !important; 
        padding: 0 !important; 
        flex-grow: 1; 
        font-weight: 700; 
        font-family: var(--font-condensed) !important; 
    }
    .compact-input-warning { color: #ff9f43 !important; }

    /* Penggantian kebolehbacaan mod terang */
    [data-theme="light"] .main-card {
        background-color: #e5e7eb !important; /* Kelabu seperti yang diminta */
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.08) !important;
    }
    [data-theme="light"] .main-card .bg-black,
    [data-theme="light"] .main-card .card-header,
    [data-theme="light"] .main-card .card-footer {
        background-color: #dbe1e8 !important;
        border-color: #cbd5e1 !important;
    }
    [data-theme="light"] .main-card .text-white {
        color: var(--text-body) !important;
    }
    [data-theme="light"] .main-card .text-muted {
        color: var(--text-muted) !important;
    }
    [data-theme="light"] .main-card .card-body[style*="background-color: #000"] {
        background-color: #eef2f7 !important;
    }
    [data-theme="light"] .main-card h6.text-warning,
    [data-theme="light"] .main-card h6 .text-warning {
        color: #0f172a !important;
    }
    [data-theme="light"] #emp_info_display .tr-rec-field-cap,
    [data-theme="light"] #training_info_card .tr-rec-field-cap {
        font-size: 12px !important;
        color: #475569 !important;
    }
    [data-theme="light"] #emp_info_display .compact-input,
    [data-theme="light"] #training_info_card .compact-input {
        font-size: 12px !important;
        color: #0f172a !important;
    }
    [data-theme="light"] .records-grid .main-card {
        margin-bottom: 0.5rem !important;
    }
    [data-theme="light"] #training_list_content .repo-item {
        background: #ffffff !important;
        border: 1px solid #dbe3ea !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06) !important;
    }
    [data-theme="light"] #training_list_content .repo-item:hover {
        background: #f8fafc !important;
        border-color: #0d6efd !important;
    }
    [data-theme="light"] #training_list_content .repo-item.active {
        background: #eef2ff !important;
        border-color: #0d6efd !important;
    }
    [data-theme="light"] .search-overlay {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
    }
    [data-theme="light"] .search-overlay .list-group-item,
    [data-theme="light"] .search-overlay .bg-dark.text-white {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border-color: #e2e8f0 !important;
    }
    [data-theme="light"] .search-overlay .list-group-item:hover,
    [data-theme="light"] .search-overlay .list-group-item:hover.bg-dark {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }
    [data-theme="light"] h5.text-white {
        color: var(--text-body) !important;
    }
    [data-theme="light"] #employee_search.bg-dark,
    [data-theme="light"] #repo_topic_search_field.bg-dark,
    [data-theme="light"] #year_filter.bg-dark,
    [data-theme="light"] #tee_filter.bg-dark {
        background-color: #ffffff !important;
        color: var(--text-body) !important;
        border-color: #94a3b8 !important;
    }
    [data-theme="light"] #search_results .bg-dark {
        background-color: #ffffff !important;
        color: var(--text-body) !important;
    }
    [data-theme="light"] .main-card[style*="background-color: #000"] {
        background-color: var(--bg-card) !important;
    }
    [data-theme="light"] #training_info_card {
        background: rgba(15, 23, 42, 0.04) !important;
        border-bottom: 1px solid #dbe3ea !important;
    }
    [data-theme="light"] #training_info_card .compact-input {
        color: var(--text-body) !important;
    }
    
    /* Kunci fon: 12px sepadan dengan tema --font-size-label / --font-size-data */
    #page_training_records #staff_finder_card #emp_info_display .tr-rec-field-cap,
    #page_training_records #staff_finder_card #emp_info_display .compact-input,
    #page_training_records #attendees_card #topic_active_label,
    #page_training_records #training_info_card .tr-rec-field-cap,
    #page_training_records #training_info_card .compact-input,
    #page_training_records #attendees_card .table thead th,
    #page_training_records #attendees_card .table tbody td,
    #page_training_records #attendees_card .table tbody td * {
        font-size: 12px !important;
    }

    /* Peningkatan Kebolehlihatan Sejarah Latihan */
    #emp_history_content td {
        font-size: 12px !important;
        padding-top: 5px !important;
        padding-bottom: 5px !important;
        vertical-align: middle !important;
    }

    #emp_history_content .font-weight-bold {
        font-size: 12px !important;
    }

    #emp_history_content .badge {
        font-size: 10px !important;
        padding: 2px 8px !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        border: none !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.3) !important;
    }

    /* Lencana Status Kontras Tinggi */
    .badge-status-history {
        background-color: #28a745 !important; /* Vibrant Green */
        color: #ffffff !important; /* Strict White */
    }

    .badge-tee-found {
        background-color: #004085 !important; /* Darker Navy Blue */
        color: #ffffff !important; /* Strict White */
    }
</style>
@endsection

@section('content')
<div class="container-fluid" id="page_training_records">
    @include('layouts.user_profile_panel', [
        'code' => 'HG01',
        'title' => 'EMPLOYEE TRAINING RECORD (DEPARTMENTAL)',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    <div class="row no-gutters records-grid">
        <!-- LEFT COLUMN: Staff Finder & Topic Repo -->
        <div class="col-md-4 px-2">
            <!-- 1. Staff Finder Card -->
            <div id="staff_finder_card" class="card shadow-sm main-card mb-3" style="height: 32vh; border: 1px solid rgba(255, 159, 67, 0.2) !important; overflow: visible !important;">
                <div class="card-header bg-black border-bottom border-secondary py-2">
                    <h6 class="m-0 font-weight-bold text-warning text-uppercase"><i class="bi bi-person-search mr-2"></i>{{ __('ui.staff_finder') }}</h6>
                </div>
                <div class="card-body p-3" style="overflow: visible !important;">
                    <div class="mb-3">
                        <div class="position-relative">
                            <input type="text" id="employee_search" class="form-control bg-dark text-white border-warning" placeholder="{{ __('ui.search_placeholder') }}" autocomplete="off" style="border-radius: 4px; padding: 8px 12px; font-size: 12px;">
                            <div id="search_results" class="search-overlay list-group position-absolute w-100" style="display: none; border: 1px solid #ff9f43; box-shadow: 0 10px 30px rgba(0,0,0,0.8); top: 100%; left: 0; z-index: 1000;"></div>
                        </div>
                    </div>

                    <div id="emp_info_display">
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">{{ __('ui.full_name') }}</span>
                            <input type="text" id="emp_disp_name" class="compact-input" readonly placeholder="...">
                        </div>
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">{{ __('ui.employee_no') }}</span>
                            <input type="text" id="emp_disp_no" class="compact-input compact-input-warning" style="width: 55px; flex-grow: 0;" readonly placeholder="...">
                            <span class="tr-rec-field-cap" style="width: 70px;">{{ __('ui.joined') }}</span>
                            <input type="text" id="emp_disp_joined" class="compact-input" readonly placeholder="...">
                        </div>
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">{{ __('ui.department') }}</span>
                            <input type="text" id="emp_disp_dept" class="compact-input compact-input-info" readonly placeholder="...">
                        </div>
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">{{ __('ui.position') }}</span>
                            <input type="text" id="emp_disp_pos" class="compact-input" readonly placeholder="...">
                        </div>
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">{{ __('ui.supervisor') }}</span>
                            <input type="text" id="emp_disp_sup" class="compact-input compact-input-warning" readonly placeholder="...">
                        </div>
                        <div class="compact-row">
                            <span class="tr-rec-field-cap">E-mail</span>
                            <input type="text" id="emp_disp_sup_email" class="compact-input text-info" readonly placeholder="...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Topic Repo Card -->
            <div id="topic_repo_card" class="card shadow-sm main-card d-flex flex-column" style="height: 50vh; border: 1px solid rgba(255, 159, 67, 0.2) !important;">
                <div class="card-header bg-black border-bottom border-secondary d-flex justify-content-between align-items-center py-2">
                    <h6 class="m-0 font-weight-bold text-warning text-uppercase"><i class="bi bi-journal-album mr-2"></i>{{ __('ui.topic_repo') }}</h6>
                    <div class="d-flex align-items-center">
                        <select id="year_filter" class="bg-dark text-warning border-warning x-small px-1" style="border-radius: 4px; outline: none; border: 1px solid rgba(255,159,67,0.5); font-size: 12px;">
                            @for($i = date('Y') + 1; $i >= 2020; $i--)
                                <option value="{{ $i }}" {{ $i == date('Y') ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                        <select id="tee_filter" class="bg-dark text-warning border-warning x-small px-1 ml-2" style="border-radius: 4px; outline: none; border: 1px solid rgba(255,159,67,0.5); font-size: 12px;">
                            <option value="all">ALL</option>
                            <option value="with_tee">With TEE</option>
                            <option value="without_tee">Without TEE</option>
                        </select>
                    </div>
                </div>
                <div class="card-body p-0 d-flex flex-column overflow-hidden">
                    <div class="px-2 py-2 border-bottom border-secondary" style="background: rgba(255,255,255,0.02);">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-transparent border-warning text-warning" style="border-right: none;"><i class="bi bi-search" style="font-size: 12px;"></i></span>
                            </div>
                            <input type="text" id="repo_topic_search_field" class="form-control bg-dark text-white border-warning small" placeholder="{{ __('ui.topic_search_placeholder') }}" autocomplete="new-password" style="border-left: none; font-size: 12px; height: 28px;">
                        </div>
                    </div>
                    
                    <div class="p-0 overflow-auto flex-grow-1">
                        <div id="training_list_loader" class="text-center py-5" style="display: none;">
                            <div class="spinner-border spinner-border-sm text-warning"></div>
                        </div>
                        <div id="training_list_content" class="p-2"></div>
                    </div>
                </div>
                <div class="card-footer bg-light border-top border-secondary py-2 px-3 d-flex justify-content-between align-items-center" id="training_pagination" style="height: 46px; min-height: 46px; box-sizing: border-box;"></div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Training History & Attendees -->
        <div class="col-md-8 px-2">
            <!-- 3. Training History Card -->
            <div class="card shadow-sm main-card mb-3" style="height: 32vh; border: 1px solid rgba(255, 159, 67, 0.2) !important;">
                <div class="card-header bg-black border-bottom border-secondary py-2">
                    <h6 class="m-0 font-weight-bold text-white text-uppercase"><i class="bi bi-clock-history mr-2"></i>{{ __('ui.training_history') }}</h6>
                </div>
                <div class="card-body p-0 overflow-auto h-100">
                    <div class="table-responsive">
                        <table class="table table-dark-sys table-hover mb-0">
                            <thead class="sticky-top bg-black" style="z-index: 5;">
                                <tr>
                                    <th class="border-0 px-3 py-1 text-muted" style="font-size: 12px; width: 100px;">{{ __('ui.start_date') }}</th>
                                    <th class="border-0 py-1 text-muted" style="font-size: 12px;">{{ __('ui.training_title') }}</th>
                                    <th class="border-0 py-1 text-center text-muted" style="font-size: 12px; width: 100px;">{{ __('ui.status') }}</th>
                                    <th class="border-0 px-3 py-1 text-end text-muted" style="font-size: 12px; width: 120px;">TEE</th>
                                </tr>
                            </thead>
                            <tbody id="emp_history_content">
                                <tr><td colspan="4" class="text-center py-5"><p class="text-muted small italic">{{ __('ui.select_employee_hint') }}</p></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 4. Attendees Card -->
            <div id="attendees_card" class="card shadow-sm main-card d-flex flex-column" style="height: 50vh; border: 1px solid rgba(255, 159, 67, 0.2) !important;">
                <div class="card-header bg-black border-bottom border-secondary d-flex justify-content-between align-items-center py-2">
                    <h6 class="m-0 font-weight-bold text-white text-uppercase"><i class="bi bi-people-fill mr-2"></i>{{ __('ui.attendees') }}</h6>
                    <span class="x-small text-muted italic" id="topic_active_label" style="font-size: 12px !important;">{{ __('ui.select_topic_hint') }}</span>
                </div>
                <div class="card-body p-0 d-flex flex-column overflow-hidden">
                    <!-- Training Information (Integrated) -->
                    <div id="training_info_card" style="display: none; background: rgba(255,159,67,0.05); border-bottom: 1px solid rgba(255,159,67,0.2); padding: 10px; flex-shrink: 0;">
                        <div class="row no-gutters g-2">
                            <div class="col-md-4">
                                <div class="compact-row"><span class="tr-rec-field-cap">TRS</span><input type="text" id="train_disp_trs" class="compact-input compact-input-warning" readonly></div>
                                <div class="compact-row"><span class="tr-rec-field-cap">{{ __('ui.start_date') }}</span><input type="text" id="train_disp_date" class="compact-input" readonly></div>
                                <div class="compact-row"><span class="tr-rec-field-cap">{{ __('ui.venue') }}</span><input type="text" id="train_disp_venue" class="compact-input" readonly></div>
                            </div>
                            <div class="col-md-8">
                                <div class="compact-row"><span class="tr-rec-field-cap">{{ __('ui.training_title') }}</span><input type="text" id="train_disp_title" class="compact-input" readonly></div>
                                <div class="compact-row"><span class="tr-rec-field-cap">{{ __('ui.trainer_name') }}</span><input type="text" id="train_disp_trainer" class="compact-input" readonly></div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive flex-grow-1 overflow-auto">
                        <table class="table table-dark-sys table-hover mb-0">
                            <thead class="sticky-top bg-black" style="z-index: 5;">
                                <tr>
                                    <th class="border-0 px-3 py-2 text-muted" style="font-size: 12px !important; width: 100px;">{{ __('ui.start_date') }}</th>
                                    <th class="border-0 py-2 text-muted" style="font-size: 12px !important; width: 80px;">{{ __('ui.employee_no') }}</th>
                                    <th class="border-0 py-2 text-muted" style="font-size: 12px !important;">{{ __('ui.name') }}</th>
                                    <th class="border-0 py-2 text-center text-muted" style="font-size: 12px !important; width: 80px;">TEE</th>
                                    <th class="border-0 px-3 py-2 text-end text-muted" style="font-size: 12px !important; width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="participant_list_content">
                                <tr><td colspan="5" class="text-center py-5"><p class="text-muted small italic">{{ __('ui.select_topic_hint') }}</p></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light border-top border-secondary py-2 px-3 d-flex justify-content-between align-items-center" id="participant_pagination" style="height: 46px; min-height: 46px; box-sizing: border-box; display: none !important;"></div>
            </div>
        </div>
    </div>
</div>

{{-- Parsed after linked CSS: 12px density (same as theme --font-size-label) for Staff Finder + Attendees --}}
<style id="training_records_typography_killshot">
@media all {
    #staff_finder_card #emp_info_display .tr-rec-field-cap,
    #staff_finder_card #emp_info_display input.compact-input,
    #training_info_card .tr-rec-field-cap,
    #training_info_card input.compact-input,
    #topic_active_label,
    #attendees_card .table thead th,
    #attendees_card .table tbody td,
    #attendees_card .table tbody td * {
        font-size: 12px !important;
        line-height: 1.25 !important;
    }
    
    /* Automatically force all table records, list items, and input displays in repository to uppercase only, excluding E-mail input */
    #page_training_records input:not(#emp_disp_sup_email),
    #page_training_records td,
    #page_training_records th,
    #page_training_records .repo-item,
    #page_training_records .repo-item *,
    #page_training_records .compact-input:not(#emp_disp_sup_email),
    #page_training_records .tr-rec-field-cap,
    #page_training_records #topic_active_label,
    #page_training_records .badge {
        text-transform: uppercase !important;
    }
    
    /* E-mail field must remain lowercase */
    #page_training_records #emp_disp_sup_email {
        text-transform: lowercase !important;
    }
}
</style>

<!-- Evaluation Document Modal -->
<div class="modal fade modal-obsidian modal-border-info" id="evalDocModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg" style="height: 90vh;">
            <div class="modal-header">
                <h6 class="modal-title font-weight-bold"><i class="bi bi-file-earmark-pdf mr-2 text-info"></i>Evaluation Preview</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 bg-white overflow-hidden">
                <iframe id="eval_doc_iframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => { clearTimeout(timeout); func(...args); };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    const yearFilter = document.getElementById('year_filter');
    const topicSearch = document.getElementById('repo_topic_search_field');
    const empSearch = document.getElementById('employee_search');
    const searchResults = document.getElementById('search_results');
    const trainListContent = document.getElementById('training_list_content');
    const trainListLoader = document.getElementById('training_list_loader');
    const trainPagination = document.getElementById('training_pagination');
    const partPagination = document.getElementById('participant_pagination');
    const empInfoDisplay = document.getElementById('emp_info_display');
    const empPlaceholder = document.getElementById('emp_info_placeholder');


    let currentTrs = null;
    let currentTopicTitle = null;

    topicSearch.value = ''; // Kosongkan awalan
    setTimeout(() => { topicSearch.value = ''; }, 100); // Atasi kelewatan autoisi pelayar
    setTimeout(() => { topicSearch.value = ''; }, 500); // Kosongan sekunder agresif
    loadTrainings(yearFilter.value);

    // 0. Logik Carian Topik
    topicSearch.addEventListener('input', debounce(function(e) {
        loadTrainings(yearFilter.value, 1, e.target.value);
    }, 400));

    // 1. Logik Kakitangan
    empSearch.addEventListener('input', debounce(function(e) {
        const term = e.target.value;
        if (term.length < 2) { searchResults.style.display = 'none'; return; }
        fetch(`/employee/search?term=${encodeURIComponent(term)}`)
            .then(res => res.json())
            .then(data => {
                searchResults.innerHTML = '';
                if (data.length > 0) {
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'list-group-item list-group-item-action bg-dark text-white border-secondary small py-2';
                        div.style.cursor = 'pointer';
                        div.innerHTML = `<strong>${item.empno}</strong> - ${item.empname}`;
                        div.onclick = () => selectEmployee(item.empno);
                        searchResults.appendChild(div);
                    });
                    searchResults.style.display = 'block';
                } else { searchResults.style.display = 'none'; }
            });
    }, 300));

    // Klik luar untuk menutup menu lungsur automuktamad
    document.addEventListener('click', function(e) {
        if (e.target !== empSearch && e.target !== searchResults && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });

    function selectEmployee(empNo) {
        searchResults.style.display = 'none';
        topicSearch.value = ''; // Pastikan carian topik kosong seperti yang diminta
        fetch(`/api/employee/${empNo}/details-full`)
            .then(res => res.json())
            .then(employee => {
                empSearch.value = `${employee.empno} - ${employee.name}`; // Autoisi dengan butiran kakitangan
                empInfoDisplay.style.display = 'block';
                document.getElementById('emp_disp_name').value = employee.name;
                document.getElementById('emp_disp_no').value = employee.empno;
                document.getElementById('emp_disp_dept').value = employee.department;
                document.getElementById('emp_disp_pos').value = employee.position;
                document.getElementById('emp_disp_sup').value = employee.supervisor;
                document.getElementById('emp_disp_sup_email').value = employee.supervisor_email || 'N/A';
                document.getElementById('emp_disp_joined').value = employee.datejoin;
                loadEmployeeHistory(empNo);
            });
    }

    function loadEmployeeHistory(empNo) {
        const body = document.getElementById('emp_history_content');
        body.innerHTML = '<tr><td colspan="4" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
        fetch(`/api/employee/${empNo}/training-history`)
            .then(res => res.json())
            .then(data => {
                body.innerHTML = '';
                if (data.length === 0) {
                    body.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted x-small italic">No history found.</td></tr>';
                } else {
                    data.forEach(h => {
                        const tr = document.createElement('tr');
                        tr.className = 'clickable-row';
                        tr.onclick = () => previewEval(h.evaluation_id);
                        tr.innerHTML = `
                            <td class="ps-3 py-2"><small class="text-muted" style="font-size: 8pt;">${h.TSDate}</small></td>
                            <td class="py-2"><div class="font-weight-bold" style="font-size: 8pt;">${h.TName}</div></td>
                            <td class="py-2 text-center"><span class="badge badge-status-history">${h.participant_status}</span></td>
                            <td class="py-2 text-end pe-3">${h.evaluation_id ? `<span class="badge badge-tee-found">TEE FOUND</span>` : '<span class="text-muted" style="font-size: 8pt;">N/A</span>'}</td>
                        `;
                        body.appendChild(tr);
                    });
                }
            });
    }

    function renderPagination(container, data, callback) {
        container.innerHTML = '';
        if (!data || data.last_page <= 1) {
            container.style.setProperty('display', 'none', 'important');
            return;
        }
        container.style.setProperty('display', 'flex', 'important');

        const prevBtn = document.createElement('button');
        prevBtn.className = 'btn btn-xs btn-outline-warning';
        prevBtn.innerHTML = '<i class="bi bi-chevron-left"></i>';
        prevBtn.disabled = !data.prev_page_url;
        prevBtn.onclick = () => callback(data.current_page - 1);

        const info = document.createElement('span');
        info.className = 'text-muted x-small font-weight-bold';
        info.innerText = `Page ${data.current_page} of ${data.last_page}`;

        const nextBtn = document.createElement('button');
        nextBtn.className = 'btn btn-xs btn-outline-warning';
        nextBtn.innerHTML = '<i class="bi bi-chevron-right"></i>';
        nextBtn.disabled = !data.next_page_url;
        nextBtn.onclick = () => callback(data.current_page + 1);

        container.appendChild(prevBtn);
        container.appendChild(info);
        container.appendChild(nextBtn);
    }

    // 2. Logik Repositori
    function loadTrainings(year = null, page = 1, search = null) {
        if (year === null) year = yearFilter.value;
        if (search === null) search = topicSearch.value;
        const teeFilter = document.getElementById('tee_filter').value;
        
        trainListLoader.style.display = 'block';
        trainListContent.innerHTML = '';
        fetch(`/api/training/all?year=${year}&page=${page}&search=${encodeURIComponent(search)}&tee_filter=${teeFilter}`)
            .then(res => res.json())
            .then(data => {
                trainListLoader.style.display = 'none';
                const trainings = data.data || [];
                if (trainings.length === 0) {
                    trainListContent.innerHTML = `<div class="text-center py-5 text-muted x-small">No topics ${search ? 'matching your search' : 'in ' + year}.</div>`;
                    trainPagination.style.setProperty('display', 'none', 'important');
                    return;
                }
                
                trainings.forEach((t, index) => {
                    const globalIndex = ((data.current_page - 1) * data.per_page) + index + 1;
                    const div = document.createElement('div');
                    div.className = 'repo-item';
                    if (currentTrs === t.TRS) div.classList.add('active');
                    div.setAttribute('data-trs', t.TRS);
                    
                    div.innerHTML = `
                        <div style="flex-shrink: 0; min-width: 22px; height: 20px; padding: 0 4px; background: #004085; color: #ffffff; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 10px; margin-top: 1px;">
                            ${globalIndex}
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="display: flex; gap: 8px; margin-bottom: 2px; align-items: center;">
                                <span style="font-size: 10px !important; font-weight: 800; color: #004085; letter-spacing: 0.3px; text-transform: uppercase;">${t.TSDate}</span>
                                <span style="font-size: 10px !important; font-weight: 800; color: #0369a1; letter-spacing: 0.3px; text-transform: uppercase;">${t.total_attended} STAFF</span>
                                ${t.has_tee ? '<span class="badge bg-warning text-dark font-weight-extrabold" style="font-size: 9px; padding: 1px 5px; border-radius: 3px;">TEE REQ</span>' : ''}
                            </div>
                            <div style="font-size: 12px !important; font-weight: 700 !important; color: #0f172a !important; line-height: 1.25 !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                ${t.TName} ${t.TRS_Raw && t.TRS_Raw !== 'Legacy' ? `<span class="text-muted font-weight-normal" style="font-size: 10px;">(${t.TRS_Raw})</span>` : ''}
                            </div>
                        </div>
                    `;
                    
                    div.addEventListener('click', () => selectTopic(t.TRS, t.TName));
                    trainListContent.appendChild(div);
                });

                trainPagination.innerHTML = `
                    <span class="text-secondary font-weight-bold" style="font-size: 11px;"><i class="bi bi-collection-play-fill text-primary mr-1"></i> Free Scroll Sessions</span>
                    <span class="badge badge-primary px-2.5 py-1 font-monospace" style="font-size: 11px; font-weight: 800;">${trainings.length} SESSIONS</span>
                `;
                trainPagination.style.setProperty('display', 'flex', 'important');
            });
    }

    function selectTopic(trs, title, page = 1) {
        topicSearch.value = ''; // Pastikan carian topik kosong
        currentTrs = trs;
        currentTopicTitle = title;
        document.querySelectorAll('.repo-item').forEach(i => {
            if (i.getAttribute('data-trs') === trs) {
                i.classList.add('active');
            } else {
                i.classList.remove('active');
            }
        });
        document.getElementById('topic_active_label').innerText = title.substring(0, 35) + (title.length > 35 ? '...' : '');
        
        // Tunjukkan dan isi kad Maklumat Latihan
        const infoCard = document.getElementById('training_info_card');
        infoCard.style.display = 'block';
        
        // Dapatkan butiran penuh latihan
        fetch(`/training/details/${encodeURIComponent(trs)}`)
            .then(res => res.json())
            .then(data => {
                if (data.training) {
                    const t = data.training;
                    document.getElementById('train_disp_trs').value = t.TRS;
                    document.getElementById('train_disp_title').value = t.TName;
                    document.getElementById('train_disp_date').value = t.TSDate + (t.TEDate && t.TEDate !== t.TSDate ? ' to ' + t.TEDate : '');
                    document.getElementById('train_disp_venue').value = t.Venue || 'N/A';
                    document.getElementById('train_disp_trainer').value = t.Trainer || 'N/A';
                }
            });

        const body = document.getElementById('participant_list_content');
        body.innerHTML = '<tr><td colspan="5" class="text-center py-5"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
        fetch(`/api/training/${encodeURIComponent(trs)}/participants?page=${page}`)
            .then(res => res.json())
            .then(data => {
                body.innerHTML = '';
                const participants = data.data || [];
                if (participants.length === 0) {
                    body.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted x-small">No historical records.</td></tr>';
                    partPagination.style.setProperty('display', 'none', 'important');
                } else {
                    participants.forEach(p => {
                        const tr = document.createElement('tr');
                        tr.className = 'clickable-row';
                        tr.onclick = () => previewEval(p.evaluation_id);
                        
                        let teeBadge = '<span class="text-muted" style="font-size: 11px;">N/A</span>';
                        if (p.evaluation_id) {
                            const evalStatus = (p.evaluation_status || '').toUpperCase();
                            if (evalStatus.indexOf('VERIFIED') !== false || evalStatus.indexOf('TND') !== false) {
                                teeBadge = `<span class="badge bg-success text-white font-weight-extrabold" style="font-size: 10px; padding: 2px 6px;">VERIFIED</span>`;
                            } else if (evalStatus.indexOf('EVALUATED') !== false) {
                                teeBadge = `<span class="badge bg-primary text-white font-weight-extrabold" style="font-size: 10px; padding: 2px 6px;">EVALUATED</span>`;
                            } else {
                                teeBadge = `<span class="badge bg-warning text-dark font-weight-extrabold" style="font-size: 10px; padding: 2px 6px;">FOUND</span>`;
                            }
                        }

                        tr.innerHTML = `
                            <td class="ps-3"><span style="font-size: 12px !important;" class="text-muted">${p.formatted_date}</span></td>
                            <td style="font-size: 12px !important;" class="font-weight-bold">${p.EmpNo}</td>
                            <td style="font-size: 12px !important; font-weight: 700;">${p.name || 'UNKNOWN'} <small class="text-muted font-weight-normal">(${p.dept || 'N/A'})</small></td>
                            <td class="text-center">${teeBadge}</td>
                            <td class="text-end pe-3">
                                ${p.evaluation_id ? `
                                    <button type="button" class="btn btn-xs btn-primary font-weight-bold" style="font-size: 11px; padding: 2px 8px; background: #004085; border-color: #004085;" onclick="event.stopPropagation(); previewEval(${p.evaluation_id})" title="Print / Preview TEE Form">
                                        <i class="bi bi-printer"></i> PRINT
                                    </button>
                                ` : `
                                    <i class="bi bi-chevron-right small text-muted" style="font-size: 12px !important;"></i>
                                `}
                            </td>
                        `;
                        body.appendChild(tr);
                    });
                    partPagination.innerHTML = `
                        <span class="text-secondary font-weight-bold" style="font-size: 11px;"><i class="bi bi-people-fill text-info mr-1"></i> Free Scroll Attendees</span>
                        <span class="badge badge-info px-2.5 py-1 font-monospace" style="font-size: 11px; font-weight: 800;">${participants.length} ATTENDEES</span>
                    `;
                    partPagination.style.setProperty('display', 'flex', 'important');
                }
            });
    }

    yearFilter.addEventListener('change', function() { loadTrainings(this.value); });
    document.getElementById('tee_filter').addEventListener('change', function() { loadTrainings(yearFilter.value); });

    window.previewEval = (id) => {
        if (!id) {
            showConfirmCard('TEE Not Found', 'No TEE found for this training topic.', 'OK', null, 'warning');
            return;
        }
        document.getElementById('eval_doc_iframe').src = `/evaluations/${id}/print`;
        $('#evalDocModal').modal('show');
    };

    window.printEvalDoc = () => { document.getElementById('eval_doc_iframe').contentWindow.print(); };

    function showConfirmCard(title, message, btnText, callback, type = 'primary') {
        const oldModal = document.getElementById('dynamicConfirmModal');
        if (oldModal) $(oldModal).modal('hide').remove();
        
        let headerColor = '#004085';
        let textColor = '#ffffff';
        let borderColor = 'modal-border-info';
        let iconClass = 'bi-info-circle-fill text-info';
        let btnColorClass = 'btn-glow-blue';
        let headerTitle = 'NOTIFICATION';

        if (type === 'success') {
            headerColor = '#22c55e';
            textColor = '#000000';
            borderColor = 'modal-border-success';
            iconClass = 'bi-check-circle-fill text-success';
            btnColorClass = 'btn-glow-green';
            headerTitle = 'SUCCESS';
        } else if (type === 'warning') {
            headerColor = '#ff9f43';
            textColor = '#000000';
            borderColor = 'modal-border-orange';
            iconClass = 'bi-exclamation-triangle-fill text-warning';
            btnColorClass = 'btn-glow-orange';
            headerTitle = 'WARNING';
        } else if (type === 'danger' || type === 'error') {
            headerColor = '#ef4444';
            textColor = '#ffffff';
            borderColor = 'modal-border-danger';
            iconClass = 'bi-exclamation-octagon-fill text-danger';
            btnColorClass = 'btn-glow-red';
            headerTitle = 'ERROR';
        }

        // Dialog Obsidian Mendalam Berstandard (lebar 450px)
        const modalHtml = `
            <div class="modal fade modal-obsidian ${borderColor}" id="dynamicConfirmModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 10000;">
                <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px;">
                    <div class="modal-content shadow-lg">
                        <div class="modal-header justify-content-center" style="background-color: ${headerColor}; border-bottom: none !important;">
                            <h6 class="modal-title font-weight-bold text-uppercase mb-0" style="letter-spacing: 1px; font-size: 11px; color: ${textColor} !important;">${headerTitle}</h6>
                        </div>
                        <div class="modal-body text-center py-4 px-4">
                            <i class="bi ${iconClass} mb-3 d-block" style="font-size: 2.5rem; filter: drop-shadow(0 0 10px rgba(255,159,67,0.15));"></i>
                            <h6 class="font-weight-bold text-uppercase mb-2" style="color: var(--text-body); font-size: 13px;">${title}</h6>
                            <p class="mb-0" style="color: var(--text-muted); font-size: 12px; line-height: 1.5;">${message}</p>
                        </div>
                        <div class="modal-footer justify-content-center pb-4">
                            <button type="button" class="btn ${btnColorClass} px-5 font-weight-bold" data-dismiss="modal" style="font-size: 11px;">
                                ${btnText}
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;
            
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        const $modal = $('#dynamicConfirmModal');
        $modal.on('hidden.bs.modal', function() { $modal.remove(); if (callback) callback(); });
        $modal.modal('show');
    }
});
</script>
@endsection
