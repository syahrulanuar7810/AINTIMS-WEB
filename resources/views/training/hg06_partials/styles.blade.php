<style>
    body { 
        background: #f3f4f6 !important; 
        color: #0f172a !important; 
        overflow-y: auto !important; 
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
        margin-bottom: 30px;
    }

    /* 3-Column / Viewport Height Standard (Matching HG05) */
    .hg06-row {
        height: calc(var(--aintims-vh, 100vh) - 195px) !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-bottom: 8px !important;
    }
    
    .hg06-col {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        min-width: 0 !important;
    }

    .hg06-col .sap-card {
        height: 100% !important;
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06) !important;
        border-radius: 4px !important;
        overflow: hidden !important;
    }

    .row-tight > [class*="col-"] {
        padding-left: 3px !important;
        padding-right: 3px !important;
    }
    .row-tight {
        margin-left: -3px !important;
        margin-right: -3px !important;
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
        flex-shrink: 0 !important;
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

    /* Executive High-Contrast Action Buttons */
    html body .sap-btn,
    html body .sap-btn-primary,
    html body #btnRefreshList,
    html body #btnRegisterPax,
    html body #btnFilterList,
    html body .btn-primary {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        padding: 4px 14px !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
        height: 28px !important;
        line-height: 1 !important;
        cursor: pointer !important;
    }

    html body .sap-btn i,
    html body .sap-btn-primary i,
    html body #btnRefreshList i,
    html body #btnRegisterPax i,
    html body #btnFilterList i,
    html body .btn-primary i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }

    /* On Mouse Hover: Hollow, Dark Blue Border, Dark Blue Text, Soft Glow */
    html body .sap-btn:hover:not(:disabled),
    html body .sap-btn-primary:hover:not(:disabled),
    html body #btnRefreshList:hover:not(:disabled),
    html body #btnRegisterPax:hover:not(:disabled),
    html body #btnFilterList:hover:not(:disabled),
    html body .btn-primary:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        text-decoration: none !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }
    html body .sap-btn:hover:not(:disabled) i,
    html body .sap-btn-primary:hover:not(:disabled) i,
    html body #btnRefreshList:hover:not(:disabled) i,
    html body #btnRegisterPax:hover:not(:disabled) i,
    html body #btnFilterList:hover:not(:disabled) i,
    html body .btn-primary:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Disabled State */
    html body .sap-btn:disabled,
    html body .sap-btn-primary:disabled,
    html body #btnRegisterPax:disabled,
    html body .btn-primary:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    html body .sap-btn:disabled i,
    html body #btnRegisterPax:disabled i {
        color: #94a3b8 !important;
    }

    /* Inputs & Form Controls */
    .sap-label {
        font-size: 9px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 2px;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .sap-input {
        background-color: #ffffff !important;
        border: 1px solid #94a3b8 !important;
        color: #0f172a !important;
        border-radius: 4px;
        font-size: 11px;
        padding: 3px 6px;
    }

    .sap-input-readonly {
        background-color: #f8fafc !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
        cursor: default;
    }

    .input-pure-yellow {
        background-color: #fef08a !important;
        color: #000000 !important;
        border-color: #eab308 !important;
    }

    /* Seamless Unified Search Capsule */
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

    /* Status Filter Pill Buttons (ALL, OPEN, CLOSED) */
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

    /* SAP Table standard */
    .sap-table {
        font-size: 11px;
        color: #0f172a;
    }
    .sap-table thead th {
        background-color: #f1f5f9;
        color: #004085;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        border-bottom: 2px solid #cbd5e1;
        padding: 5px 8px;
    }
    .sap-table tbody td {
        padding: 5px 8px;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
    }
    .sap-table tbody tr:hover {
        background-color: #e0f2fe !important;
    }

    /* Staff Training Records Compact Single-Row Table (HG05 Exact Match) */
    #staffHistTable {
        table-layout: fixed !important;
        width: 100% !important;
        border-collapse: separate !important;
    }
    #staffHistTable thead th {
        padding: 3px 6px !important;
        font-size: 9px !important;
        background-color: #f1f5f9 !important;
        color: #004085 !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        border-bottom: 1.5px solid #cbd5e1 !important;
        white-space: nowrap !important;
    }
    #staffHistTable tbody td {
        padding: 2px 6px !important;
        line-height: 1.2 !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    #staffHistTable tbody tr {
        height: 22px !important;
        max-height: 22px !important;
    }
    #staffHistTable tbody tr:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }

    /* Auto-search Typeahead Dropdown */
    .emp-autocomplete-dropdown {
        background: #ffffff;
        border: 1.5px solid #004085;
        border-radius: 4px;
        max-height: 220px;
        overflow-y: auto;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1055;
    }
    .emp-autocomplete-item {
        padding: 6px 10px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .emp-autocomplete-item:hover,
    .emp-autocomplete-item.active {
        background-color: #e0f2fe !important;
    }

    /* HG06 Layout Heights: Swapped Top Row & Bottom Roster */
    #hg06TopCardsRow {
        flex: 0 0 485px !important;
        height: 485px !important;
        max-height: 485px !important;
        overflow: hidden !important;
    }
    #addParticipantSection,
    #colSessionSetup {
        height: 485px !important;
        max-height: 485px !important;
        overflow: hidden !important;
    }
    #colSessionSetup .card-body {
        padding: 8px 10px !important;
        overflow: hidden !important;
    }
    #hg06BottomRosterRow {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }
    #colRosterDetails {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
</style>
