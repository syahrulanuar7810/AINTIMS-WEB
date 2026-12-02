<style>
    /* Fixed Full-Height Viewport — No Page Scroll Standard */
    html, body { 
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important; 
        margin: 0 !important;
        background: url('{{ asset('AIN_BG_NEW.png') }}?v={{ time() }}') no-repeat center center fixed !important; 
        background-size: cover !important;
        color: #0f172a !important; 
    }
    
    .fixed-nav-padding {
        padding-top: 53px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .sap-container {
        padding-top: 0 !important;
        padding-left: 0px !important;
        padding-right: 0px !important;
        margin-bottom: 0 !important;
        flex: 1 1 auto !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        height: 100% !important;
        overflow: hidden !important;
    }

    /* HG08 / HG03 Top Panel Aero Slate Frosted Glass Standard */
    .user-profile-panel-sticky {
        position: relative !important;
        top: 0 !important;
        margin-top: 0 !important;
        margin-bottom: 6px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25) !important;
    }

    .row-tight > [class*="col-"] {
        padding-left: 3px !important;
        padding-right: 3px !important;
    }
    .row-tight {
        margin-left: -3px !important;
        margin-right: -3px !important;
    }

    /* --- THEME-AWARE DYNAMIC STYLING --- */

    /* 1. Aero Slate Frosted Glass Mode */
    .theme-section, .theme-section-white {
        background: rgba(255, 255, 255, 0.78) !important;
        backdrop-filter: blur(8px) saturate(160%);
        -webkit-backdrop-filter: blur(8px) saturate(160%);
        border: 1.5px solid rgba(255, 255, 255, 0.65) !important;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.22) !important;
        border-radius: 8px !important;
        transition: all 0.3s ease;
    }

    .theme-input {
        background-color: rgba(255, 255, 255, 0.92) !important;
        border-color: #cbd5e1 !important;
        color: #0f172a !important;
    }

    .theme-input-readonly {
        background-color: rgba(241, 245, 249, 0.75) !important;
        color: #475569 !important;
        border-color: #cbd5e1 !important;
        cursor: not-allowed;
    }

    .section-heading {
        color: #004085 !important;
        border-bottom: 1px solid rgba(203, 213, 225, 0.8) !important;
        font-size: 12px !important;
        font-weight: 700 !important;
    }

    .theme-label {
        color: #495057 !important;
        font-weight: 600 !important;
    }

    .theme-table {
        background-color: #ffffff !important;
        border-color: #dee2e6 !important;
    }

    .theme-thead {
        background-color: #343a40 !important;
        color: #ffffff !important;
    }

    /* 2. Dark Mode Overrides (High-Contrast Standard) */
    [data-theme="dark"] .theme-section, 
    [data-theme="dark"] .theme-section-white {
        background-color: #000000 !important; /* Pure Black Recessed Container */
        border-color: #1e293b !important;
    }

    [data-theme="dark"] .theme-input {
        background-color: #1a1c2c !important; /* Deep Purple Input (Lighter than section) */
        border-color: #334155 !important;
        color: #f1f5f9 !important;
    }
[data-theme="dark"] .theme-input-readonly {
    background-color: #141625 !important;
    color: #cbd5e1 !important;
    border-color: #1e293b !important;
    cursor: not-allowed;
}

[data-theme="dark"] .section-heading {
    color: #ff9f43 !important; /* Amber headings pop on Black */
    border-bottom-color: #1e293b !important;
}

[data-theme="dark"] .theme-label {
    color: #cbd5e1 !important;
}

    [data-theme="dark"] .theme-table {
        background-color: #000000 !important;
        border-color: #1e293b !important;
    }

    [data-theme="dark"] .theme-thead {
        background-color: #1a1c2c !important;
    }



    .theme-input:focus {
        border-color: #ff9f43 !important;
        box-shadow: 0 0 12px rgba(255, 159, 67, 0.4) !important;
    }

    .section-container:hover { border-color: #ff9f43 !important; }
    
    .z-index-1000 { z-index: 1000; }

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

    [data-theme="dark"] .badge-info {
        background-color: #17a2b8 !important;
        color: #fff !important;
    }

    .sap-btn-group { display: flex; gap: 6px; }
    


    /* More visible grey placeholder styling for filter textboxes */
    input[type="date"]:not(.has-value)::-webkit-datetime-edit,
    input[type="date"]:not(.has-value)::-webkit-datetime-edit-fields-wrapper,
    input[type="date"]:not(.has-value)::-webkit-datetime-edit-text,
    input[type="date"]:not(.has-value)::-webkit-datetime-edit-month-field,
    input[type="date"]:not(.has-value)::-webkit-datetime-edit-day-field,
    input[type="date"]:not(.has-value)::-webkit-datetime-edit-year-field {
        color: #7c7c7c !important;
        opacity: 1 !important;
    }
    
    input[type="date"].has-value::-webkit-datetime-edit,
    input[type="date"].has-value::-webkit-datetime-edit-fields-wrapper,
    input[type="date"].has-value::-webkit-datetime-edit-text,
    input[type="date"].has-value::-webkit-datetime-edit-month-field,
    input[type="date"].has-value::-webkit-datetime-edit-day-field,
    input[type="date"].has-value::-webkit-datetime-edit-year-field {
        color: #0f172a !important;
        opacity: 1 !important;
    }

    input::placeholder,
    textarea::placeholder,
    select option[value=""] {
        color: #7c7c7c !important;
        opacity: 1 !important;
        font-style: normal !important;
    }

    /* ═════════════════════════════════════════════════════════════════
       COLUMN 1: SESSION LIST & FILTER CONTROLS (HG06 STANDARD)
       ═════════════════════════════════════════════════════════════════ */

    /* Seamless Unified Search Capsule (Matches HG06 Standard) */
    #groupFilterSearch {
        display: flex !important;
        align-items: stretch !important;
        width: 100% !important;
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 4px !important;
        background-color: #ffffff !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out !important;
    }
    #groupFilterSearch:focus-within {
        border-color: #004085 !important;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.15) !important;
    }
    #groupFilterSearch #filterOjtNo {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: auto !important;
        height: 100% !important;
        line-height: 26px !important;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        background: transparent !important;
        padding: 0 8px !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        border-radius: 0 !important;
        box-sizing: border-box !important;
    }
    #groupFilterSearch #btnFilterList {
        height: 100% !important;
        min-height: 100% !important;
        max-height: 100% !important;
        border: none !important;
        border-left: 1.5px solid #94a3b8 !important;
        border-radius: 0 !important;
        background-color: #004085 !important;
        color: #ffffff !important;
        margin: 0 !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        box-sizing: border-box !important;
        cursor: pointer !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        transition: all 0.2s ease-in-out !important;
    }
    #groupFilterSearch:focus-within #btnFilterList {
        border-left-color: #004085 !important;
    }
    #groupFilterSearch #btnFilterList:hover:not(:disabled) {
        background-color: #ffffff !important;
        color: #004085 !important;
        border-left-color: #004085 !important;
        box-shadow: inset 0 0 8px rgba(0, 64, 133, 0.25) !important;
    }
    #groupFilterSearch #btnFilterList:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Refresh Button Standard (Matches HG06) */
    #btnRefreshList {
        background-color: #004085 !important;
        border-color: #004085 !important;
        color: #ffffff !important;
        transition: all 0.2s ease-in-out !important;
    }
    #btnRefreshList:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }
    #btnRefreshList:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Status Filter Pill Buttons (ALL, OPEN, CLOSED) - Matches HG06 Standard */
    .status-filter-btn {
        flex: 1 1 0;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 3px 6px !important;
        border-radius: 4px !important;
        text-align: center;
        border: 1.5px solid #cbd5e1 !important;
        background-color: #f1f5f9;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease-in-out;
    }
    .status-filter-btn:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .status-filter-btn.active-all {
        background-color: #004085 !important;
        border-color: #004085 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(0, 64, 133, 0.2) !important;
    }
    .status-filter-btn.active-open {
        background-color: #15803d !important;
        border-color: #15803d !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(21, 128, 61, 0.25) !important;
    }
    .status-filter-btn.active-closed {
        background-color: #dc2626 !important;
        border-color: #dc2626 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(220, 38, 38, 0.25) !important;
    }

    /* Session List Container & Items (Matches HG06 Standard) */
    #sessionList {
        display: block !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }
    .session-list-item {
        border-left: 4px solid transparent !important;
        border-bottom: 1px solid #cbd5e1 !important;
        transition: all 0.15s ease;
        background-color: #ffffff !important;
        color: #0f172a !important;
        margin-bottom: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        transform: none !important;
    }

    .badge-vb6 {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 18px;
        padding: 2px 6px;
        border-radius: 3px !important; /* Cornered square style */
        font-size: 8.5px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        white-space: nowrap;
        border: 1.5px solid transparent;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }

    /* Training Title & Metadata (HG05 / HG07 / HG08 Standard) */
    .session-list-item .training-title {
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        line-height: 1.3 !important;
    }
    .session-list-item.active .training-title {
        color: #ffffff !important;
    }
    .session-list-item .ojt-label {
        color: #004085 !important;
        font-weight: 700 !important;
    }
    .session-list-item.active .ojt-label {
        color: #fde047 !important;
    }
    .tr-topic-no {
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-family: monospace !important;
        font-size: 10.5px !important;
        letter-spacing: 0.3px !important;
        white-space: nowrap !important;
    }
    .session-list-item.active .tr-topic-no {
        color: #fca5a5 !important;
    }

    /* HG08 Layout: 2 Main Columns (Left: 27%, Right: 73% with Top & Bottom Cards) - Strictly Aligned with HG05 */
    .hg08-main-row, .ht07-main-row {
        height: calc(var(--aintims-vh, 100vh) - 195px) !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-bottom: 8px !important;
    }
    .hg08-col-left {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        flex: 0 0 27% !important;
        max-width: 27% !important;
    }
    .hg08-col-left > .sap-card {
        height: 100% !important;
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        border-radius: 4px !important;
    }
    .hg08-col-right {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        flex: 0 0 calc(73% - 6px) !important;
        max-width: calc(73% - 6px) !important;
        gap: 6px !important;
    }
    #hg08TopCardContainer {
        flex: 0 0 auto !important;
        width: 100% !important;
    }
    #hg08TopCardContainer > .sap-card {
        height: auto !important;
        margin-bottom: 0 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        border-radius: 4px !important;
    }
    #hg08BottomRosterContainer {
        flex: 1 1 0 !important;
        min-height: 0 !important;
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
    }
    #hg08BottomRosterContainer > .sap-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        border-radius: 4px !important;
    }
    #hg08BottomRosterContainer > .sap-card > .card-body {
        flex: 1 1 auto !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        min-height: 0 !important;
    }

    /* HG05-Style Assessment Checkboxes High-Contrast Enhancement */
    #assessment_method_box .custom-control-input:disabled ~ .custom-control-label {
        cursor: default !important;
    }
    #assessment_method_box .custom-control-input:disabled:checked ~ .custom-control-label::before {
        background-color: #004085 !important;
        border-color: #004085 !important;
    }
    #assessment_method_box .custom-control-input:disabled:checked ~ .custom-control-label::after {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8' viewBox='0 0 8 8'%3e%3cpath fill='%23fff' d='M6.564.75l-3.59 3.612-1.538-1.55L0 4.26 2.974 7.25 8 2.193z'/%3e%3c/svg%3e") !important;
        opacity: 1 !important;
    }
    #assessment_method_box #chk_method_paper:disabled:checked ~ .custom-control-label::before {
        background-color: #004085 !important;
        border-color: #004085 !important;
    }
    #assessment_method_box #chk_method_nr:disabled:checked ~ .custom-control-label::before {
        background-color: #dc2626 !important;
        border-color: #dc2626 !important;
    }
    #assessment_method_box #chk_method_prac:disabled:checked ~ .custom-control-label::before {
        background-color: #0369a1 !important;
        border-color: #0369a1 !important;
    }
    #assessment_method_box #chk_method_tee:disabled:checked ~ .custom-control-label::before {
        background-color: #0284c7 !important;
        border-color: #0284c7 !important;
    }
    #assessment_method_box #chk_method_ojt:disabled:checked ~ .custom-control-label::before {
        background-color: #0d9488 !important;
        border-color: #0d9488 !important;
    }
    
    /* Legacy fallback */
    .ht07-main-row > [class*="col-"] {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
    }
    .ht07-main-row > [class*="col-"] > .sap-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
    }
    .ht07-main-row > [class*="col-"] > .sap-card > .card-body {
        flex: 1 1 auto !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        min-height: 0 !important;
    }

    /* List items & hover standard */
    .session-list-item {
        border-left: 4px solid transparent !important;
        transition: all 0.15s ease;
        background-color: #ffffff !important;
        color: #0f172a !important;
    }

    /* Training Title in Session List (High-Contrast Bold) */
    .session-training-title {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        letter-spacing: -0.1px;
    }
    
    /* Inactive items default text contrast */
    .session-list-item:not(.active) .session-training-title,
    .session-list-item:not(.active) .text-dark {
        color: #0f172a !important;
        font-weight: 800 !important;
    }
    .session-list-item:not(.active) .session-ojt-tag {
        color: #004085 !important;
        font-weight: 700 !important;
    }
    .session-list-item:not(.active) strong.text-primary,
    .session-list-item:not(.active) .session-pax-count.text-primary {
        color: #004085 !important;
        font-weight: 800 !important;
    }
    .session-list-item:not(.active) .text-muted {
        color: #475569 !important;
    }
    
    /* Hover state for inactive items: Skyblue highlight */
    html body .list-group-item.session-list-item:hover:not(.active),
    html body .list-group-item.session-list-item:focus:not(.active) {
        background-color: #e0f2fe !important;
        border-color: #93c5fd !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
    }
    html body .list-group-item.session-list-item:hover:not(.active) .session-training-title,
    html body .list-group-item.session-list-item:hover:not(.active) .text-dark {
        color: #004085 !important;
        font-weight: 800 !important;
    }
    html body .list-group-item.session-list-item:hover:not(.active) .text-muted {
        color: #334155 !important;
        font-weight: 600 !important;
    }

    /* Active / Selected state: Deep Navy Blue Background with Crisp Pure White Title (HG05 Standard) */
    html body .list-group-item.session-list-item.active,
    html body .list-group-item.session-list-item.active:hover,
    html body .list-group-item.session-list-item.active:focus {
        background: linear-gradient(135deg, #004085 0%, #002752 100%) !important;
        border: 1.5px solid #004085 !important;
        border-left: 5px solid #38bdf8 !important;
        box-shadow: 0 4px 14px rgba(0, 64, 133, 0.45) !important;
        color: #ffffff !important;
        z-index: 2;
    }

    /* Training Title on Active Session Card: PURE CRISP WHITE with bold 800 and subtle text-shadow */
    html body .list-group-item.session-list-item.active .text-dark,
    html body .list-group-item.session-list-item.active span.text-dark,
    html body .list-group-item.session-list-item.active strong.text-dark,
    html body .list-group-item.session-list-item.active div.text-dark,
    html body .list-group-item.session-list-item.active .font-weight-bold.text-dark,
    html body .list-group-item.session-list-item.active [class*="text-dark"],
    html body .list-group-item.session-list-item.active .session-training-title,
    html body .session-list-item.active .session-training-title {
        color: #ffffff !important;
        font-weight: 800 !important;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7) !important;
    }

    /* Subtext, date and details on Active Session Card: Crisp Soft White */
    html body .list-group-item.session-list-item.active .text-muted,
    html body .list-group-item.session-list-item.active span.text-muted,
    html body .list-group-item.session-list-item.active div.text-muted,
    html body .list-group-item.session-list-item.active .session-date-val {
        color: #cbd5e1 !important;
        font-weight: 600 !important;
    }
    html body .list-group-item.session-list-item.active i,
    html body .list-group-item.session-list-item.active .bi {
        color: #cbd5e1 !important;
    }

    /* OJT Tag on Active Session Card: Vivid High-Contrast Amber / Yellow */
    html body .list-group-item.session-list-item.active .session-ojt-tag,
    html body .list-group-item.session-list-item.active .session-ojt-tag i {
        color: #fde047 !important;
        font-weight: 800 !important;
    }

    /* Pax label and counts on Active Card */
    html body .list-group-item.session-list-item.active .session-pax-info {
        color: #e2e8f0 !important;
    }
    html body .list-group-item.session-list-item.active .tr-topic-no,
    html body .list-group-item.session-list-item.active strong.text-primary,
    html body .list-group-item.session-list-item.active .text-primary,
    html body .list-group-item.session-list-item.active .session-pax-count.text-primary {
        color: #38bdf8 !important; /* Bright Electric Cyan */
        font-weight: 800 !important;
    }
    html body .list-group-item.session-list-item.active strong.text-danger,
    html body .list-group-item.session-list-item.active .text-danger,
    html body .list-group-item.session-list-item.active .session-pax-count.text-danger {
        color: #fca5a5 !important; /* Bright High-Contrast Coral */
        font-weight: 800 !important;
    }

    /* Badges on Active Session Card: High contrast prevention of washouts */
    html body .list-group-item.session-list-item.active .badge-type-ojt {
        background-color: #ffffff !important;
        color: #004085 !important;
        border: 1px solid #ffffff !important;
        font-weight: 900 !important;
    }
    html body .list-group-item.session-list-item.active .badge-type-internal {
        background-color: #38bdf8 !important;
        color: #0f172a !important;
        border: 1px solid #38bdf8 !important;
        font-weight: 900 !important;
    }
    html body .list-group-item.session-list-item.active .badge-type-external {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border: 1px solid #ffffff !important;
        font-weight: 900 !important;
    }
    html body .list-group-item.session-list-item.active .badge-status-open {
        background-color: #16a34a !important;
        color: #ffffff !important;
        border-color: #86efac !important;
        font-weight: 900 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
    }
    html body .list-group-item.session-list-item.active .badge-status-closed {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        border-color: #fca5a5 !important;
        font-weight: 900 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
    }

    /* TRS Badge - Strictly Vivid Yellow with Pure Black Text */
    .badge-trs,
    html body .badge-trs,
    html body .list-group-item.session-list-item .badge-trs,
    html body .list-group-item.session-list-item.active .badge-trs,
    html body .list-group-item.session-list-item:hover .badge-trs {
        background-color: #fde047 !important; /* Vivid Yellow */
        color: #000000 !important;             /* Pure Black text */
        border: 1px solid #ca8a04 !important;
        font-weight: 800 !important;
        font-size: 10px !important;
        padding: 2px 6px !important;
        font-family: monospace, sans-serif !important;
        border-radius: 3px !important;
        letter-spacing: 0.3px !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
    }

    /* Status Badges */
    .badge-status-open {
        background-color: #dcfce7 !important;
        color: #15803d !important;
        border: 1px solid #86efac !important;
        font-weight: 800 !important;
        font-size: 9px !important;
        padding: 1px 6px !important;
        border-radius: 3px !important;
    }
    .badge-status-closed {
        background-color: #fee2e2 !important;
        color: #dc2626 !important;
        border: 1px solid #fca5a5 !important;
        font-weight: 800 !important;
        font-size: 9px !important;
        padding: 1px 6px !important;
        border-radius: 3px !important;
    }
    .tr-topic-no {
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-size: 10px !important;
        font-family: monospace;
    }

    .badge-type-internal {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        font-size: 8.5px !important;
        padding: 2px 6px !important;
        border-radius: 3px !important;
    }
    .badge-type-external {
        background-color: #64748b !important;
        color: #ffffff !important;
        font-size: 8.5px !important;
        padding: 2px 6px !important;
        border-radius: 3px !important;
    }
    .badge-type-ojt {
        background-color: #004085 !important;
        color: #ffffff !important;
        font-size: 8.5px !important;
        padding: 2px 6px !important;
        border-radius: 3px !important;
    }
    .ht07-list-wrapper {
        flex-grow: 1 !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow-y: auto !important;
    }

    .badge-vb6.badge-open {
        background: #15803d !important; /* Dark Green */
        color: #ffffff !important;
        border: 1px solid #14532d !important;
        font-weight: 700 !important;
    }
    .badge-vb6.badge-confirmed {
        background: #d97706 !important;
        color: #ffffff !important;
        border: 1.5px solid #b45309 !important;
        font-weight: 800 !important;
    }
    .badge-vb6.badge-inprogress {
        background: #004085 !important;
        color: #ffffff !important;
        border: 1.5px solid #004085 !important;
        font-weight: 800 !important;
        box-shadow: 0 0 6px rgba(0, 64, 133, 0.4) !important;
    }
    .badge-vb6.badge-closed {
        background: #15803d !important; /* Dark Green */
        color: #ffffff !important;
        border: 1px solid #14532d !important;
        font-weight: 700 !important;
    }
    .badge-vb6.badge-postponed {
        background: #ca8a04 !important;
        color: #ffffff !important;
        border: 1px solid #a16207 !important;
        font-weight: 700 !important;
    }
    .badge-vb6.badge-cancelled {
        background: #dc2626 !important;
        color: #ffffff !important;
        border: 1px solid #b91c1c !important;
        font-weight: 700 !important;
    }
    .badge-vb6.badge-other {
        background: #004085 !important;
        color: #ffffff !important;
        border: 1px solid #004085 !important;
        font-weight: 700 !important;
    }

    .sap-card {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06) !important;
        border-radius: 4px !important;
        margin-bottom: 0 !important;
        transition: border-color 0.2s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .sap-card > .card-body {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
    }
    .sap-card:hover {
        border-color: #94a3b8 !important;
    }
    .sap-card-header {
        height: 32px !important;
        padding: 0 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        border-top-left-radius: 4px;
        border-top-right-radius: 4px;
    }
    
    .sap-card-title {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        margin: 0;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 8px;
        letter-spacing: 0.5px;
    }

    .sap-card-header .btn {
        background-color: transparent !important;
        border: 1.5px solid #ff9f43 !important;
        color: #ff9f43 !important;
        font-size: 9.5px !important;
        font-weight: 800 !important;
        padding: 2px 8px !important;
        min-height: 20px !important;
        height: 20px !important;
        line-height: 1 !important;
        transition: all 0.2s ease !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-transform: uppercase !important;
        border-radius: 3px !important;
    }
    .sap-card-header .btn:hover:not(:disabled) {
        background-color: #ff9f43 !important;
        color: #000000 !important;
        box-shadow: 0 0 8px rgba(255, 159, 67, 0.4) !important;
    }
    .sap-card-header .btn:disabled {
        border-color: #475569 !important;
        color: #475569 !important;
        background-color: transparent !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    .sap-label {
        font-weight: 800 !important;
        color: #1e293b !important;
        font-size: 10.5px !important;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .sap-input {
        background-color: #ffffff !important;
        border: 1.5px solid #64748b !important;
        color: #000000 !important;
        font-weight: 700 !important;
        border-radius: 6px !important;
        font-size: 12px !important;
        height: 30px !important;
        padding: 4px 10px !important;
        width: 100%;
        transition: all 0.2s ease-in-out;
    }
    .sap-input-readonly {
        background-color: #f8fafc !important;
        color: #0f172a !important;
        border: 1.5px solid #94a3b8 !important;
        font-weight: 700 !important;
        cursor: not-allowed !important;
    }
    .session-list-item:not(.active) span.text-dark {
        color: #000000 !important;
        font-weight: 800 !important;
    }
    .session-list-item:not(.active) .text-muted {
        color: #334155 !important;
        font-weight: 600 !important;
    }
    .session-list-item:not(.active) strong.text-primary {
        color: #004085 !important;
        font-weight: 800 !important;
    }

    /* ═════════════════════════════════════════════════════════════════
       PAX SUMMARY STATS: EXECUTIVE GRADIENT THEME (HG07 Standard)
    ═════════════════════════════════════════════════════════════════ */
    .pax-summary-container {
        background: linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%);
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 4px 6px;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.9), 0 2px 5px rgba(15, 23, 42, 0.05);
    }

    .pax-stat-card {
        border-radius: 6px;
        padding: 4px 8px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 48px;
        position: relative;
        overflow: hidden;
        transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.22s ease;
    }

    .pax-stat-card:hover {
        transform: translateY(-2px);
    }

    /* Target: Deep Navy Theme */
    .pax-stat-target {
        background: linear-gradient(145deg, #ffffff 0%, #f0f7ff 55%, #e0effe 100%);
        border: 1.5px solid #93c5fd;
        box-shadow: 0 2px 6px rgba(0, 64, 133, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }
    .pax-stat-target:hover {
        border-color: #004085;
        box-shadow: 0 4px 14px rgba(0, 64, 133, 0.22);
    }
    .pax-stat-target .pax-card-top .pax-icon-wrap {
        background: #004085;
        color: #ffffff;
    }
    .pax-stat-target .pax-stat-title {
        color: #004085;
    }
    .pax-stat-target .pax-stat-number {
        color: #004085;
    }
    .pax-stat-target .pax-card-foot {
        color: #0369a1;
        border-top: 1px dashed rgba(0, 64, 133, 0.2);
    }

    /* Registered: Ocean Azure Theme */
    .pax-stat-registered {
        background: linear-gradient(145deg, #ffffff 0%, #ecfeff 55%, #cffafe 100%);
        border: 1.5px solid #67e8f9;
        box-shadow: 0 2px 6px rgba(8, 145, 178, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }
    .pax-stat-registered:hover {
        border-color: #0891b2;
        box-shadow: 0 4px 14px rgba(8, 145, 178, 0.22);
    }
    .pax-stat-registered .pax-card-top .pax-icon-wrap {
        background: #0891b2;
        color: #ffffff;
    }
    .pax-stat-registered .pax-stat-title {
        color: #0e7490;
    }
    .pax-stat-registered .pax-stat-number {
        color: #0e7490;
    }
    .pax-stat-registered .pax-card-foot {
        color: #0284c7;
        border-top: 1px dashed rgba(8, 145, 178, 0.2);
    }

    /* Attendee: Forest Emerald Theme */
    .pax-stat-attendee {
        background: linear-gradient(145deg, #ffffff 0%, #f0fdf4 55%, #dcfce7 100%);
        border: 1.5px solid #86efac;
        box-shadow: 0 2px 6px rgba(22, 163, 74, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }
    .pax-stat-attendee:hover {
        border-color: #16a34a;
        box-shadow: 0 4px 14px rgba(22, 163, 74, 0.22);
    }
    .pax-stat-attendee .pax-card-top .pax-icon-wrap {
        background: #15803d;
        color: #ffffff;
    }
    .pax-stat-attendee .pax-stat-title {
        color: #166534;
    }
    .pax-stat-attendee .pax-stat-number {
        color: #15803d;
    }
    .pax-stat-attendee .pax-card-foot {
        color: #16a34a;
        border-top: 1px dashed rgba(22, 163, 74, 0.2);
    }

    .pax-card-top {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .pax-icon-wrap {
        width: 14px;
        height: 14px;
        border-radius: 3px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 8px;
        flex-shrink: 0;
    }

    .pax-stat-title {
        font-size: 8px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .pax-stat-val-wrap {
        display: flex;
        align-items: baseline;
        gap: 3px;
        margin: 1px 0;
    }

    .pax-stat-number {
        font-size: 15px;
        font-weight: 900;
        line-height: 1;
        letter-spacing: -0.5px;
    }

    .pax-stat-unit {
        font-size: 7.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
    }

    .pax-card-foot {
        font-size: 7.5px;
        font-weight: 700;
        text-transform: uppercase;
        padding-top: 2px;
        line-height: 1;
        white-space: nowrap;
    }

    /* Green SAP-style Button for Save Verification & Grade (Solid High Contrast Standard) */
    .sap-btn-success,
    .btn-success {
        background-color: #15803d !important;
        border: 1.5px solid #14532d !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        padding: 5px 14px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer;
    }
    .sap-btn-success i,
    .btn-success i {
        color: #ffffff !important;
    }
    .sap-btn-success:hover,
    .btn-success:hover {
        background-color: transparent !important;
        background-image: none !important;
        border-color: #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 12px rgba(21, 128, 61, 0.45) !important;
    }
    .sap-btn-success:hover i,
    .btn-success:hover i {
        color: #15803d !important;
    }

    /* Black SAP-style Button for Cancel */
    .sap-btn-dark {
        background-color: #ffffff !important;
        border: 1.5px solid #0f172a !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        padding: 5px 14px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer;
    }
    .sap-btn-dark:hover {
        background-color: #0f172a !important;
        border-color: #0f172a !important;
        color: #ffffff !important;
        box-shadow: 0 0 10px rgba(15, 23, 42, 0.4) !important;
    }
    /* HG08 Standard Hover Selection - Dark Blue Accent */
    #attendance_table tbody tr:hover,
    #attendance_table.table-hover tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
    }
    #attendance_table tbody tr:hover td {
        color: #004085 !important;
    }

    #attendance_table th {
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        background-color: #f1f5f9 !important;
    }

    #attendance_table td {
        color: #000000 !important;
        font-weight: 600 !important;
    }
    #attendance_table td.text-muted {
        color: #475569 !important;
        font-weight: 700 !important;
    }

    /* Dark Blue Primary Action Buttons (Internal Content Buttons, keeping Global Gradient on Top Panel) */
    html body #btn_verify_all_hg08,
    html body #btn_save_attendance,
    html body #btnFilter,
    html body #btnQR:not(:disabled),
    html body #btnQuizQR:not(:disabled),
    html body .sap-btn-blue:not(:disabled) {
        background-color: #004085 !important;
        border: 1.5px solid #002d62 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer !important;
    }
    html body #btn_verify_all_hg08[style*="display: none"] {
        display: none !important;
    }
    html body #btn_verify_all_hg08 i,
    html body #btn_save_attendance i,
    html body #btnFilter i,
    html body #btnQR:not(:disabled) i,
    html body #btnQuizQR:not(:disabled) i,
    html body .sap-btn-blue:not(:disabled) i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }
    html body #btnQuizQR:not(:disabled) i.text-warning {
        color: #facc15 !important;
    }

    /* On Mouse Hover: Hollow, Dark Blue Border, Dark Blue Text, Blue Glow */
    html body #btn_verify_all_hg08:hover:not(:disabled),
    html body #btn_save_attendance:hover:not(:disabled),
    html body #btnQR:hover:not(:disabled),
    html body #btnQuizQR:hover:not(:disabled),
    html body .sap-btn-blue:hover:not(:disabled) {
        background-color: transparent !important;
        background-image: none !important;
        border: 1.5px solid #004085 !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 0 12px rgba(0, 64, 133, 0.45) !important;
    }
    html body #btn_verify_all_hg08:hover:not(:disabled) i,
    html body #btn_save_attendance:hover:not(:disabled) i,
    html body #btnQR:hover:not(:disabled) i,
    html body #btnQuizQR:hover:not(:disabled) i,
    html body .sap-btn-blue:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* HG07 / HG08 Filter Button Standard */
    html body #btnFilter,
    html body .btn-hg07-filter {
        background:
            linear-gradient(180deg,
                #0284c7 0%,
                #0369a1 48%,
                #004085 52%,
                #002d62 100%
            ) !important;
        border: 1.5px solid #002d62 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        height: 26px !important;
        min-height: 26px !important;
        line-height: 1 !important;
        padding: 0 10px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.4),
            inset 0 -1px 1px rgba(0, 0, 0, 0.4),
            0 2px 6px rgba(15, 23, 42, 0.25) !important;
        position: relative !important;
        overflow: hidden !important;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        width: 100% !important;
    }
    html body #btnFilter::before,
    html body .btn-hg07-filter::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }
    html body #btnFilter:hover:not(:disabled),
    html body .btn-hg07-filter:hover:not(:disabled) {
        background: transparent !important;
        color: #004085 !important;
        border: 1.5px solid #004085 !important;
        text-shadow: none !important;
        box-shadow:
            0 0 14px rgba(0, 64, 133, 0.45),
            inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        transform: translateY(-1px) !important;
    }
    html body #btnFilter:hover:not(:disabled) i,
    html body .btn-hg07-filter:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Disabled State for QR and SAP Buttons (High Contrast & Clear Readability) */
    #btnQR:disabled,
    #btnQuizQR:disabled,
    html body .sap-btn:disabled {
        background-color: #e2e8f0 !important;
        background-image: none !important;
        border: 1.5px solid #cbd5e1 !important;
        color: #64748b !important;
        text-shadow: none !important;
        opacity: 0.65 !important;
        cursor: not-allowed !important;
    }
    #btnQR:disabled i,
    #btnQuizQR:disabled i,
    html body .sap-btn:disabled i {
        color: #64748b !important;
        text-shadow: none !important;
    }

    /* ═══ HG08 Flow Category Tabs — Exact HG03 Titanium Aero Glass Marble Style ═══ */
    .custom-flow-tabs {
        border-bottom: none !important;
        padding-bottom: 0px !important;
        margin-bottom: 0px !important;
        gap: 4px !important;
    }

    .flow-tab-btn {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 9px !important;
        padding: 4px 8px !important;
        border: 1.5px solid #475569 !important;
        border-radius: 7px !important;
        /* Exact HG03 Aero Glass & Titanium Marble Gradient */
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(241, 245, 249, 0.85) 48%,
                rgba(226, 232, 240, 0.75) 50%,
                rgba(203, 213, 225, 0.95) 100%
            ) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        line-height: 1.2 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.95),
            inset 0 -1px 1px rgba(0, 0, 0, 0.08),
            0 2px 6px rgba(15, 23, 42, 0.06) !important;
        min-height: 48px !important;
        position: relative !important;
        overflow: hidden !important;
    }

    .flow-tab-btn::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255,255,255,0.6) 0%, rgba(255,255,255,0.05) 100%) !important;
        pointer-events: none !important;
    }

    /* Hover: Coral / Red Glow matching HG03 / HG15 */
    .flow-tab-btn:hover:not(:disabled):not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        transform: translateY(-2px) scale(1.008) !important;
        box-shadow:
            0 0 22px rgba(239, 68, 68, 0.6),
            0 8px 18px rgba(0, 0, 0, 0.15),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }

    .flow-tab-btn:hover:not(:disabled):not(.active) i,
    .flow-tab-btn:hover:not(:disabled):not(.active) span {
        color: #dc2626 !important;
    }

    /* Active: Exact HG03 Obsidian Black Marble + Sky Blue Neon Glow */
    .flow-tab-btn.active,
    .flow-tab-btn.active:hover,
    .flow-tab-btn.active:focus {
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.38) 0%,
                rgba(255, 255, 255, 0.12) 48%,
                rgba(0, 0, 0, 0.65) 50%,
                rgba(15, 23, 42, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.35), transparent 75%),
            #090d16 !important;
        color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.85),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 22px rgba(56, 189, 248, 0.7),
            0 8px 18px rgba(0, 0, 0, 0.4) !important;
    }

    .flow-tab-btn.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 10px rgba(56, 189, 248, 0.8) !important;
    }

    .flow-tab-btn.active span {
        color: #ffffff !important;
    }

    /* Disabled State: Clean Subdued Frosted Slate */
    .flow-tab-btn:disabled {
        opacity: 0.50 !important;
        cursor: not-allowed !important;
        background: linear-gradient(180deg, #f1f5f9 0%, #e2e8f0 100%) !important;
        border-color: #cbd5e1 !important;
        box-shadow: none !important;
        transform: none !important;
    }
    .flow-tab-btn:disabled i,
    .flow-tab-btn:disabled span {
        color: #94a3b8 !important;
        text-shadow: none !important;
    }

    /* ═══ HG08 Attendance Record Roster Filter Tabs (Matching HG11 Aero Glass Standard) ═══ */
    .roster-filter-tab {
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        font-size: 9.5px !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        padding: 3.5px 9px !important;
        border-radius: 5px !important;
        cursor: pointer !important;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        line-height: 1.2 !important;
        outline: none !important;
        overflow: hidden !important;
        user-select: none !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
    }

    .roster-filter-tab::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.65) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

    .roster-filter-tab i {
        font-size: 11px !important;
        line-height: 1 !important;
        transition: all 0.22s ease !important;
    }

    .roster-filter-tab .filter-count-badge {
        font-weight: 800 !important;
        font-size: 9px !important;
        padding: 1px 5px !important;
        border-radius: 4px !important;
        line-height: 1.2 !important;
        display: inline-block !important;
        transition: all 0.22s ease !important;
    }

    /* --- TAB: ALL --- */
    .roster-filter-tab.tab-all {
        background: linear-gradient(180deg,
            rgba(255, 255, 255, 0.95) 0%,
            rgba(241, 245, 249, 0.88) 48%,
            rgba(226, 232, 240, 0.80) 50%,
            rgba(203, 213, 225, 0.95) 100%
        ) !important;
        border: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.95), inset 0 -1px 1px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(15, 23, 42, 0.08) !important;
    }
    .roster-filter-tab.tab-all i {
        color: #0369a1 !important;
    }
    .roster-filter-tab.tab-all .filter-count-badge {
        background: rgba(15, 23, 42, 0.08) !important;
        color: #0f172a !important;
        border: 1px solid rgba(15, 23, 42, 0.15) !important;
    }

    /* Tab All: Hover (HG11 Sky Blue Glow & Lift) */
    .roster-filter-tab.tab-all:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #f0f9ff 100%) !important;
        border-color: #0284c7 !important;
        color: #004085 !important;
        transform: translateY(-1.5px) scale(1.02) !important;
        box-shadow:
            0 0 16px rgba(14, 165, 233, 0.55),
            0 4px 10px rgba(0, 0, 0, 0.12),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }
    .roster-filter-tab.tab-all:hover:not(.active) i {
        color: #0284c7 !important;
    }
    .roster-filter-tab.tab-all:hover:not(.active) .filter-count-badge {
        background: #004085 !important;
        color: #ffffff !important;
        border-color: #004085 !important;
    }

    /* Tab All: Active (Exact HG11 Obsidian Black Marble & Sky Blue Neon Glow) */
    .roster-filter-tab.tab-all.active,
    .roster-filter-tab.tab-all.active:hover {
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.38) 0%,
                rgba(255, 255, 255, 0.12) 48%,
                rgba(0, 0, 0, 0.65) 50%,
                rgba(15, 23, 42, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.35), transparent 75%),
            #090d16 !important;
        color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.85),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 18px rgba(56, 189, 248, 0.7),
            0 4px 12px rgba(0, 0, 0, 0.4) !important;
    }
    .roster-filter-tab.tab-all.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 8px rgba(56, 189, 248, 0.8) !important;
    }
    .roster-filter-tab.tab-all.active .filter-count-badge {
        background: #0284c7 !important;
        color: #ffffff !important;
        border: 1px solid #38bdf8 !important;
        box-shadow: 0 0 8px rgba(56, 189, 248, 0.6) !important;
    }

    /* --- TAB: PENDING --- */
    .roster-filter-tab.tab-pending {
        background: linear-gradient(180deg, #ffffff 0%, #fef2f2 100%) !important;
        border: 1.5px solid #fca5a5 !important;
        color: #991b1b !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.95), inset 0 -1px 1px rgba(0, 0, 0, 0.05), 0 2px 4px rgba(239, 68, 68, 0.08) !important;
    }
    .roster-filter-tab.tab-pending i {
        color: #dc2626 !important;
    }
    .roster-filter-tab.tab-pending .filter-count-badge {
        background: #fee2e2 !important;
        color: #991b1b !important;
        border: 1px solid #fca5a5 !important;
    }

    /* Tab Pending: Hover (HG11 Crimson / Red Glow & Lift) */
    .roster-filter-tab.tab-pending:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        transform: translateY(-1.5px) scale(1.02) !important;
        box-shadow:
            0 0 18px rgba(239, 68, 68, 0.6),
            0 4px 10px rgba(0, 0, 0, 0.12),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }
    .roster-filter-tab.tab-pending:hover:not(.active) i {
        color: #ef4444 !important;
    }
    .roster-filter-tab.tab-pending:hover:not(.active) .filter-count-badge {
        background: #dc2626 !important;
        color: #ffffff !important;
        border-color: #dc2626 !important;
    }

    /* Tab Pending: Active (HG11 Obsidian Black Marble & Crimson Neon Glow) */
    .roster-filter-tab.tab-pending.active,
    .roster-filter-tab.tab-pending.active:hover {
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.38) 0%,
                rgba(255, 255, 255, 0.12) 48%,
                rgba(0, 0, 0, 0.65) 50%,
                rgba(26, 5, 5, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(248, 113, 113, 0.45), transparent 75%),
            #150505 !important;
        color: #ffffff !important;
        border: 2px solid #f87171 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.85),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 18px rgba(239, 68, 68, 0.75),
            0 4px 12px rgba(0, 0, 0, 0.4) !important;
    }
    .roster-filter-tab.tab-pending.active i {
        color: #f87171 !important;
        text-shadow: 0 0 8px rgba(239, 68, 68, 0.8) !important;
    }
    .roster-filter-tab.tab-pending.active .filter-count-badge {
        background: #dc2626 !important;
        color: #ffffff !important;
        border: 1px solid #f87171 !important;
        box-shadow: 0 0 8px rgba(239, 68, 68, 0.7) !important;
    }

    /* --- TAB: VERIFIED --- */
    .roster-filter-tab.tab-verified {
        background: linear-gradient(180deg, #ffffff 0%, #f0fdf4 100%) !important;
        border: 1.5px solid #86efac !important;
        color: #166534 !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.95), inset 0 -1px 1px rgba(0, 0, 0, 0.05), 0 2px 4px rgba(22, 163, 74, 0.08) !important;
    }
    .roster-filter-tab.tab-verified i {
        color: #15803d !important;
    }
    .roster-filter-tab.tab-verified .filter-count-badge {
        background: #dcfce7 !important;
        color: #166534 !important;
        border: 1px solid #86efac !important;
    }

    /* Tab Verified: Hover (HG11 Emerald Green Glow & Lift) */
    .roster-filter-tab.tab-verified:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #dcfce7 100%) !important;
        border-color: #16a34a !important;
        color: #15803d !important;
        transform: translateY(-1.5px) scale(1.02) !important;
        box-shadow:
            0 0 18px rgba(22, 163, 74, 0.6),
            0 4px 10px rgba(0, 0, 0, 0.12),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }
    .roster-filter-tab.tab-verified:hover:not(.active) i {
        color: #16a34a !important;
    }
    .roster-filter-tab.tab-verified:hover:not(.active) .filter-count-badge {
        background: #15803d !important;
        color: #ffffff !important;
        border-color: #15803d !important;
    }

    /* Tab Verified: Active (HG11 Obsidian Black Marble & Emerald Neon Glow) */
    .roster-filter-tab.tab-verified.active,
    .roster-filter-tab.tab-verified.active:hover {
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.38) 0%,
                rgba(255, 255, 255, 0.12) 48%,
                rgba(0, 0, 0, 0.65) 50%,
                rgba(5, 26, 12, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(74, 222, 128, 0.45), transparent 75%),
            #041a0b !important;
        color: #ffffff !important;
        border: 2px solid #4ade80 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.85),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 18px rgba(34, 197, 94, 0.75),
            0 4px 12px rgba(0, 0, 0, 0.4) !important;
    }
    .roster-filter-tab.tab-verified.active i {
        color: #4ade80 !important;
        text-shadow: 0 0 8px rgba(74, 222, 128, 0.8) !important;
    }
    .roster-filter-tab.tab-verified.active .filter-count-badge {
        background: #15803d !important;
        color: #ffffff !important;
        border: 1px solid #4ade80 !important;
        box-shadow: 0 0 8px rgba(34, 197, 94, 0.7) !important;
    }



    /* Executive Light Mode High-Contrast Acknowledgement Button */
    .sap-btn-ack {
        background-color: #15803d !important;
        background-image: none !important;
        border: 1.5px solid #14532d !important;
        color: #ffffff !important;
        font-size: 11.5px !important;
        font-weight: 800 !important;
        padding: 6px 18px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        box-shadow: 0 2px 6px rgba(21, 128, 61, 0.4) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        transition: all 0.2s ease-in-out !important;
    }
    .sap-btn-ack:hover, .sap-btn-ack:focus {
        background-color: transparent !important;
        background-image: none !important;
        border: 1.5px solid #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(21, 128, 61, 0.35) !important;
        text-decoration: none !important;
    }
    .sap-btn-ack:hover i, .sap-btn-ack:focus i {
        color: #15803d !important;
    }
</style>
