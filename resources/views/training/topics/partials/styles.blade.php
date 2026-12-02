<style>
    /* Fixed Full-Height Viewport — No Page Scroll Standard (HG08 / HG03 Unified Standard) */
    html, body { 
        height: var(--aintims-vh, 100vh) !important;
        max-height: var(--aintims-vh, 100vh) !important;
        overflow: hidden !important; 
        overflow-y: hidden !important;
        overflow-x: hidden !important;
        margin: 0 !important;
        background: #f3f4f6 !important; 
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

    /* Main Cards Screen Height Balance (Matches HG06 & HG08) */
    .hg03-main-row {
        height: calc(var(--aintims-vh, 100vh) - 195px) !important; /* Uses zoom-compensated viewport height matching HG06 */
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-left: -3px !important;
        margin-right: -3px !important;
        margin-bottom: 8px !important;
    }
    .badge-forest-green {
        background-color: #15803d !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }
    .hg03-pagination-container {
        padding-top: 3px !important;
        padding-bottom: 3px !important;
        margin-top: auto !important;
        flex-shrink: 0 !important;
        background: #ffffff !important;
        border-top: 1px solid #e2e8f0 !important;
    }
    .hg03-pagination-container .pagination {
        margin-bottom: 0 !important;
        justify-content: center !important;
    }
    .hg03-pagination-container .page-link {
        padding: 2px 7px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
    }
    .hg03-main-row > [class*="col-"] {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
        min-height: 0 !important;
    }
    .hg03-main-row > .hg03-col-right {
        flex: 0 0 calc(73% - 6px) !important;
        max-width: calc(73% - 6px) !important;
    }
    .hg03-main-row > [class*="col-"] > .sap-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
    }
    .hg03-main-row > [class*="col-"] > .sap-card > .card-body {
        flex-grow: 1 !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        min-height: 0 !important;
    }
    .hg03-list-wrapper {
        flex: 1 1 0 !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow-y: auto !important;
    }
    .hg03-col .sap-card {
        height: 100%;
        display: flex;
        flex-direction: column;
        margin-bottom: 0 !important;
    }
    .hg03-col .sap-card .card-body {
        flex-grow: 1;
        overflow-y: auto;
    }

    /* List panel scrollable config */
    .sap-list-panel {
        flex-grow: 1;
        overflow-y: auto;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        padding: 6px !important;
        max-height: none !important; /* Managed by card-body flex */
    }
    
    /* SAP Corporate Action Toolbar */
    .sap-toolbar {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-bottom: 3px solid #004085; /* Fiori Accent Blue */
        padding: 8px 16px;
        border-radius: 4px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .sap-btn-group {
        display: flex;
        gap: 8px;
    }
    

    
    /* SAP Flat Design Cards */
    .sap-card {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06) !important;
        border-radius: 4px !important;
        margin-bottom: 0 !important;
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
    
    /* Split Directory Listing */
    .sap-list-container {
        max-height: 480px;
        overflow-y: auto;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
    }
    
    .sap-list-item {
        border: 1px solid #cbd5e1 !important;
        border-left: 4px solid #dc2626 !important; /* Red indicator for topics */
        border-radius: 6px !important;
        margin-bottom: 8px !important;
        background-color: #F8F9FA !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        padding: 10px 12px;
        cursor: pointer;
    }
    
    .sap-list-item:hover:not(.active) {
        background-color: #fff5f5 !important;
        border-color: #ef4444 !important; /* Highlighted Red Border */
        border-left-color: #dc2626 !important; /* Vibrant Red Left Border */
        transform: translateY(-1.5px);
        box-shadow: 0 0 15px rgba(239, 68, 68, 0.5), 0 4px 12px rgba(239, 68, 68, 0.2) !important; /* RED GLOW */
        cursor: pointer;
        z-index: 5;
        position: relative;
    }
    
    .sap-list-item:hover .sap-list-title {
        color: #dc2626 !important;
    }
    
    .sap-list-item:hover .sap-list-sub {
        color: #991b1b !important;
    }

    .sap-list-item:hover .sap-badge-info {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
    }
    
    .sap-list-item.active {
        background: linear-gradient(135deg, #004085 0%, #002752 100%) !important; /* Deep Navy active background */
        border: 1px solid #004085 !important;
        border-left: 5px solid #ef4444 !important;
        box-shadow: 0 4px 15px rgba(0, 64, 133, 0.35) !important;
    }
    
    .sap-list-item.active .sap-list-title,
    .sap-list-item.active .sap-list-sub,
    .sap-list-item.active .sap-card-topic-code,
    .sap-list-item.active .sap-card-ojt-code {
        color: #ffffff !important;
        font-weight: 800 !important;
        text-shadow: 0 1px 2px rgba(0,0,0,0.5);
    }

    .sap-list-item.active .thick-v-divider {
        background-color: #ffffff !important;
        box-shadow: 0 0 6px rgba(255,255,255,0.6);
    }

    .sap-list-item.active .sap-pill-dept {
        background-color: rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
    }
    
    .sap-list-item.active .sap-pill-sect {
        background-color: rgba(255, 255, 255, 0.18) !important;
        color: #f1f5f9 !important;
    }
    
    .sap-list-title {
        font-weight: 700;
        font-size: 12px;
        color: #0f172a;
    }
    
    .sap-list-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    
    /* Clean SAP Labels & Form Controls */
    .sap-label {
        font-weight: 600 !important;
        color: #475569 !important;
        font-size: 11px !important;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .sap-input {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
        border-radius: 4px !important;
        font-size: 12px !important;
        height: 28px !important;
        padding: 2px 8px !important;
        width: 100%;
        transition: all 0.15s ease;
    }
    
    .sap-input:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(10, 110, 209, 0.15) !important;
        outline: none;
    }
    
    .sap-input-readonly {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        cursor: not-allowed;
    }

    .sap-input-new {
        background-color: #16a34a !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        text-align: center !important;
        border-color: #15803d !important;
    }

    /* ═══ Grade Mapping & Retraining Frequency Executive Styling ═══ */
    .grade-chk-item {
        transition: background 0.15s ease, border-color 0.15s ease;
        border: 1px solid transparent;
        padding-left: 20px;
        padding-top: 1px;
        padding-bottom: 1px;
        border-radius: 4px;
    }
    .grade-chk-item.is-selected {
        background-color: #e0f2fe !important;
        border-color: #bae6fd !important;
    }
    .grade-chk-item.is-selected .grade-label {
        color: #004085 !important;
        font-weight: 800 !important;
    }
    .custom-control-input.grade-input:disabled:checked ~ .custom-control-label::before {
        background-color: #004085 !important;
        border-color: #004085 !important;
        opacity: 1 !important;
    }
    
    /* ═══ Master Hub Tabs — Exact HG15 Titanium Aero Glass Marble Style ═══ */
    .nav-tabs-master {
        border-bottom: 2.5px solid #004085 !important;
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        padding-bottom: 6px !important;
        margin-bottom: 8px !important;
    }

    .nav-tabs-master .nav-item {
        margin-bottom: 0 !important;
    }

    .nav-tabs-master .nav-link {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        padding: 5px 14px !important;
        border: 1.5px solid #475569 !important;
        border-radius: 8px !important;
        /* Aero Glass & Titanium Marble Gradient */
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
        gap: 8px !important;
        line-height: 1.2 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.95),
            inset 0 -1px 1px rgba(0, 0, 0, 0.08),
            0 4px 12px rgba(15, 23, 42, 0.08) !important;
        min-height: 44px !important;
        position: relative !important;
        overflow: hidden !important;
    }

    .nav-tabs-master .nav-link::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255,255,255,0.6) 0%, rgba(255,255,255,0.05) 100%) !important;
        pointer-events: none !important;
    }

    /* Hover: Red glow matching HG15 */
    .nav-tabs-master .nav-link:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        transform: translateY(-2px) scale(1.008) !important;
        box-shadow:
            0 0 22px rgba(239, 68, 68, 0.6),
            0 8px 18px rgba(0, 0, 0, 0.15),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }

    .nav-tabs-master .nav-link:hover:not(.active) i,
    .nav-tabs-master .nav-link:hover:not(.active) span,
    .nav-tabs-master .nav-link:hover:not(.active) .subtext-tab {
        color: #dc2626 !important;
    }

    /* Active: Obsidian Black Marble + Sky Blue Glow — exact HG15 */
    .nav-tabs-master .nav-link.active,
    .nav-tabs-master .nav-link.active:hover,
    .nav-tabs-master .nav-link.active:focus {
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

    .nav-tabs-master .nav-link.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 10px rgba(56, 189, 248, 0.8) !important;
    }

    .nav-tabs-master .nav-link.active span,
    .nav-tabs-master .nav-link.active .subtext-tab {
        color: #ffffff !important;
    }

    .nav-tabs-master .nav-link .font-weight-extrabold {
        font-size: 11px !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        display: block !important;
        text-transform: uppercase !important;
    }

    .nav-tabs-master .nav-link .subtext-tab {
        font-size: 9px !important;
        font-weight: 700 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        margin-top: 1px !important;
        color: #64748b !important;
        text-transform: uppercase !important;
    }
    
    /* Legible High Contrast Tables */
    .sap-table { font-size: 11px !important; background-color: transparent; }
    .sap-table th { 
        background: #1e293b !important; 
        color: #ffffff !important; 
        font-weight: 700 !important; 
        border-bottom: 2px solid #0f172a !important; 
        padding: 8px 12px !important; 
        font-size: 11px !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .sap-table td { 
        color: #334155 !important; 
        border-bottom: 1px solid #e2e8f0 !important; 
        padding: 8px 12px !important; 
        vertical-align: middle; 
        font-size: 11px !important;
    }
    
    /* Scrollable Sub Panels */
    .sap-scroll-panel {
        max-height: 200px;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        background: #ffffff;
    }
    
    /* Status Badges */
    .sap-badge {
        font-size: 9.5px !important;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 4px;
        text-transform: uppercase;
    }
    
    .sap-badge-success { background-color: #dcfce7; color: #166534; }
    .sap-badge-warning { background-color: #fef9c3; color: #854d0e; }
    .sap-badge-info { background-color: #e0f2fe; color: #075985; }
    
    /* Step Checklist indicators */
    .migrate-step {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        margin-bottom: 6px;
    }
    .migrate-step .step-title {
        font-size: 11.5px;
        font-weight: 600;
        color: #334155;
    }

    /* Seamless Search Input-Group */
    .input-group {
        display: flex !important;
        align-items: stretch !important;
    }
    
    .input-group .sap-input {
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border-right: none !important;
        height: 28px !important;
    }
    
    .input-group .input-group-append {
        margin-left: 0 !important;
        display: flex !important;
    }
    
    .input-group .input-group-append .btn,
    .input-group .input-group-append button {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border: 1px solid #cbd5e1 !important;
        height: 28px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 12px !important;
        margin: 0 !important;
    }

    /* HG03 Compact Density Layout Overrides */
    .sap-tabs {
        margin-bottom: 6px !important;
    }
    .sap-tabs .nav-link {
        padding: 4px 12px !important;
        font-size: 11px !important;
    }
    #topicTabsContent {
        padding: 6px 12px !important;
    }
    #mainTopicForm > .row {
        margin-left: -4px !important;
        margin-right: -4px !important;
        margin-bottom: 2px !important;
    }
    #mainTopicForm > .row > [class*="col-"] {
        padding-left: 4px !important;
        padding-right: 4px !important;
    }
    #detailsPanel .row {
        margin-bottom: 2px !important;
    }
    #detailsPanel .mb-2 {
        margin-bottom: 4px !important;
    }
    #detailsPanel .sap-card {
        margin-bottom: 4px !important;
    }
    #detailsPanel .sap-scroll-panel {
        max-height: 220px !important;
    }
    #tableApp th, #tableSop th, #tablePosition th, #tableTrainer th {
        padding: 4px 6px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #004085 !important;
        background-color: #f8fafc !important;
        border-bottom: 2px solid #cbd5e1 !important;
        line-height: 1.25 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.3px;
        vertical-align: middle !important;
    }
    #tableApp td, #tableSop td, #tablePosition td, #tableTrainer td, #tableTrSessions td, #tableTrCompletions td {
        padding: 4px 6px !important;
        font-size: 11.5px !important;
        line-height: 1.3 !important;
        color: #0f172a !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    #tableApp tbody tr:hover, #tableSop tbody tr:hover, #tableTrainer tbody tr:hover, #tableTrSessions tbody tr:hover, #tableTrCompletions tbody tr:hover {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    tr.selected-pos-row, tr.selected-pos-row td {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
        font-weight: 700 !important;
    }
    .tr-card-header {
        height: auto !important;
        min-height: 48px !important;
        padding: 8px 14px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        border-top-left-radius: 4px;
        border-top-right-radius: 4px;
    }
    /* Vertical Tab Navigation for Training Records (Matching "TRAINING DETAILS" HG15 Titanium Aero Glass / Obsidian Style) */
    .tr-vertical-nav {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        flex: 0 0 230px !important;
        width: 230px !important;
        max-width: 230px !important;
    }

    .btn-tr-toggle {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        padding: 5px 8px !important;
        border: 1.5px solid #475569 !important;
        border-radius: 8px !important;
        /* Aero Glass & Titanium Marble Gradient (Exact HG15 Standard) */
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(241, 245, 249, 0.85) 48%,
                rgba(226, 232, 240, 0.75) 50%,
                rgba(203, 213, 225, 0.95) 100%
            ) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        line-height: 1.2 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.95),
            inset 0 -1px 1px rgba(0, 0, 0, 0.08),
            0 4px 12px rgba(15, 23, 42, 0.08) !important;
        height: 48px !important;
        min-height: 48px !important;
        max-height: 48px !important;
        position: relative !important;
        overflow: hidden !important;
        text-align: left !important;
        text-decoration: none !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

    .btn-tr-toggle::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255,255,255,0.6) 0%, rgba(255,255,255,0.05) 100%) !important;
        pointer-events: none !important;
    }

    /* Hover: Red glow matching HG15 */
    .btn-tr-toggle:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        transform: translateY(-2px) scale(1.008) !important;
        box-shadow:
            0 0 22px rgba(239, 68, 68, 0.6),
            0 8px 18px rgba(0, 0, 0, 0.15),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }

    .btn-tr-toggle:hover:not(.active) i,
    .btn-tr-toggle:hover:not(.active) span,
    .btn-tr-toggle:hover:not(.active) .subtext-tab {
        color: #dc2626 !important;
    }

    .btn-tr-toggle:hover:not(.active) .tr-count-badge {
        background-color: transparent !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
    }

    /* Active: Obsidian Black Marble + Sky Blue Glow — exact HG15 */
    .btn-tr-toggle.active,
    .btn-tr-toggle.active:hover,
    .btn-tr-toggle.active:focus {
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
        transform: none !important;
    }

    .btn-tr-toggle.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 10px rgba(56, 189, 248, 0.8) !important;
    }

    .btn-tr-toggle.active span,
    .btn-tr-toggle.active .subtext-tab {
        color: #ffffff !important;
    }

    .btn-tr-toggle.active .tr-count-badge {
        background: #004085 !important;
        border: 1px solid #38bdf8 !important;
        color: #ffffff !important;
        box-shadow: 0 0 8px rgba(56, 189, 248, 0.5) !important;
    }

    .btn-tr-toggle .font-weight-extrabold {
        font-size: 10.5px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        text-transform: uppercase !important;
        white-space: nowrap !important;
    }

    .btn-tr-toggle .subtext-tab {
        font-size: 8.5px !important;
        font-weight: 700 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        margin-top: 1px !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        white-space: nowrap !important;
    }

    .tr-count-badge {
        background-color: #000000 !important;
        color: #ffffff !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        min-width: 22px !important;
        text-align: center !important;
        display: inline-block !important;
        border: 1px solid #64748b !important;
        line-height: 1.2 !important;
        transition: all 0.2s ease-in-out !important;
        flex-shrink: 0 !important;
    }
    .action-del-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 24px !important;
        height: 24px !important;
        background-color: #fee2e2 !important;
        border: 1.5px solid #f87171 !important;
        border-radius: 4px !important;
        color: #dc2626 !important;
        padding: 0 !important;
        cursor: pointer !important;
        transition: all 0.15s ease-in-out !important;
        box-shadow: 0 1px 2px rgba(220, 38, 38, 0.2) !important;
    }
    .action-del-btn:hover {
        background-color: #dc2626 !important;
        border-color: #b91c1c !important;
        color: #ffffff !important;
        box-shadow: 0 2px 5px rgba(220, 38, 38, 0.4) !important;
        transform: scale(1.12) !important;
    }
    .action-del-btn i {
        font-size: 13px !important;
        line-height: 1 !important;
    }
    .custom-control-input:disabled ~ .custom-control-label {
        color: #0f172a !important;
        font-weight: 700 !important;
        opacity: 0.95 !important;
    }
    .custom-control-label {
        font-size: 11.5px !important;
        color: #0f172a !important;
        font-weight: 700 !important;
    }
    #tableTrainerSearch tbody tr {
        transition: background-color 0.15s ease;
    }
    #tableTrainerSearch tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    #tableTrainerSearch tbody tr:hover td {
        color: #004085 !important;
    }
    .btn-show-training-list {
        background-color: #228b22 !important;
        border: 1.5px solid #228b22 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 10px !important;
        line-height: 1.2 !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        height: 54px !important;
        text-transform: uppercase !important;
        white-space: normal !important;
    }
    /* Form Action Buttons (Add SOP, Add Trainer, Add Position, Setup Quiz & OJT Checklist) */
    html body .btn-primary,
    html body .btn-outline-primary,
    html body #btnAddAppDirect,
    html body #btnAddSopDirect,
    html body #btnAddTrainer,
    html body #btnAddPosition {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        height: 28px !important;
        padding: 4px 14px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer !important;
    }
    
    html body .btn-xs,
    html body #btnAddAppDirect,
    html body #btnAddSopDirect,
    html body #btnAddTrainer,
    html body #btnAddPosition {
        height: 24px !important;
        padding: 2px 10px !important;
        font-size: 10.5px !important;
    }

    html body .btn-primary i,
    html body .btn-outline-primary i,
    html body #btnAddAppDirect i,
    html body #btnAddSopDirect i,
    html body #btnAddTrainer i,
    html body #btnAddPosition i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }

    html body .btn-primary:hover:not(:disabled),
    html body .btn-outline-primary:hover:not(:disabled),
    html body #btnAddAppDirect:hover:not(:disabled),
    html body #btnAddSopDirect:hover:not(:disabled),
    html body #btnAddTrainer:hover:not(:disabled),
    html body #btnAddPosition:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }
    html body .btn-primary:hover:not(:disabled) i,
    html body .btn-outline-primary:hover:not(:disabled) i,
    html body #btnAddAppDirect:hover:not(:disabled) i,
    html body #btnAddSopDirect:hover:not(:disabled) i,
    html body #btnAddTrainer:hover:not(:disabled) i,
    html body #btnAddPosition:hover:not(:disabled) i {
        color: #004085 !important;
    }

    html body .btn-primary:disabled,
    html body .btn-outline-primary:disabled,
    html body #btnAddAppDirect:disabled,
    html body #btnAddSopDirect:disabled,
    html body #btnAddTrainer:disabled,
    html body #btnAddPosition:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    html body .btn-primary:disabled i,
    html body .btn-outline-primary:disabled i,
    html body #btnAddAppDirect:disabled i,
    html body #btnAddSopDirect:disabled i,
    html body #btnAddTrainer:disabled i,
    html body #btnAddPosition:disabled i {
        color: #94a3b8 !important;
    }

    /* Green Assessment Setup Buttons (Setup Quiz & Setup Observ Criteria): Solid Forest Green, Hollow on Hover */
    html body #btnSetupHandoutQuiz,
    html body #btnSetupOjtChecklist {
        background-color: #15803d !important;
        border: 1.5px solid #15803d !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer !important;
    }
    html body #btnSetupHandoutQuiz i,
    html body #btnSetupOjtChecklist i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }
    html body #btnSetupHandoutQuiz:hover:not(:disabled),
    html body #btnSetupOjtChecklist:hover:not(:disabled) {
        background-color: transparent !important;
        border-color: #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(21, 128, 61, 0.35) !important;
    }
    html body #btnSetupHandoutQuiz:hover:not(:disabled) i,
    html body #btnSetupOjtChecklist:hover:not(:disabled) i {
        color: #15803d !important;
    }
    html body #btnSetupHandoutQuiz:disabled,
    html body #btnSetupOjtChecklist:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    html body #btnSetupHandoutQuiz:disabled i,
    html body #btnSetupOjtChecklist:disabled i {
        color: #94a3b8 !important;
    }

    /* ═══ Show Training List Button: Exactly match NEW button styling & hover effect ═══ */
    html body .btn-show-training-list {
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
        font-size: 11.5px !important;
        height: 36px !important;
        min-height: 36px !important;
        padding: 6px 14px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.4),
            inset 0 -1px 1px rgba(0, 0, 0, 0.4),
            0 2px 6px rgba(15, 23, 42, 0.25) !important;
        position: relative !important;
        overflow: hidden !important;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        line-height: 1 !important;
        width: 100% !important;
    }

    html body .btn-show-training-list::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

    html body .btn-show-training-list i {
        color: #ffffff !important;
        margin-right: 4px;
        transition: color 0.2s ease-in-out !important;
    }

    /* Exact NEW Button Hollow Hover Effect */
    html body .btn-show-training-list:hover:not(:disabled) {
        background: transparent !important;
        color: #004085 !important;
        border: 1.5px solid #004085 !important;
        text-shadow: none !important;
        box-shadow:
            0 0 14px rgba(0, 64, 133, 0.45),
            inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        transform: translateY(-1px) !important;
    }

    html body .btn-show-training-list:hover:not(:disabled) i {
        color: #004085 !important;
    }

    html body .btn-show-training-list:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }

    html body .btn-show-training-list:disabled i {
        color: #94a3b8 !important;
    }

    /* HG03 Topic No Search Suggestions (Executive Light Mode Standard) */
    #topicSuggestBox {
        border-color: #004085 !important;
        box-shadow: 0 10px 25px -5px rgba(0, 64, 133, 0.25), 0 8px 10px -6px rgba(0, 64, 133, 0.2) !important;
    }
    #topicSuggestBox .list-group-item:hover {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    /* HG03 Training Records History Full Height Expansion */
    #recordsHistoryPanel.active {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 0 !important;
        height: 100% !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }
    #recordsHistoryPanel > .sap-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 0 !important;
        min-height: 0 !important;
    }
    #recordsHistoryPanel .tr-card-body-wrap {
        flex: 1 1 0 !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }
    #recordsHistoryPanel .tr-tables-container {
        flex: 1 1 0 !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        height: 100% !important;
    }
    #recordsHistoryPanel #trSessionsPanel,
    #recordsHistoryPanel #trCompletionsPanel {
        flex: 1 1 0 !important;
        height: 100% !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow-y: auto !important;
    }
    #tableTrSessions thead th,
    #tableTrCompletions thead th {
        position: sticky !important;
        top: 0 !important;
        z-index: 5 !important;
        background: #f8fafc !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06) !important;
    }

    /* ==========================================================================
       HG03 Unified Typography & List Box / List Item Standardization
       Enforce consistent 'Roboto Condensed' font family and uniform font sizes
       ========================================================================== */
    html body .sap-container,
    html body .sap-container select,
    html body .sap-container select option,
    html body .sap-container .form-control,
    html body .sap-container .sap-input,
    html body .sap-container .sap-list-item,
    html body .sap-container .sap-list-item *,
    html body .sap-container table,
    html body .sap-container table th,
    html body .sap-container table td,
    html body .modal,
    html body .modal select,
    html body .modal select option,
    html body .modal .form-control,
    html body .modal table,
    html body .modal table th,
    html body .modal table td {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

    /* Standardized Select / Listbox Input & Option Sizes Across HG03 */
    html body .sap-container select,
    html body .sap-container select option,
    html body .sap-container .sap-input,
    html body .sap-container .form-control,
    html body .modal select,
    html body .modal select option,
    html body .modal .form-control {
        font-size: 11px !important;
    }

    /* Standardize table cell font sizes */
    html body .sap-container .sap-table td,
    html body .sap-container .sap-table th,
    html body .modal table td,
    html body .modal table th {
        font-size: 11px !important;
    }

    /* Standardize sidebar list items */
    .sap-list-item:not(.active) .sap-card-topic-code {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #004085 !important;
    }
    .sap-list-item:not(.active) .sap-card-ojt-code {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #dc2626 !important;
    }
    .sap-list-item:hover:not(.active) .sap-card-topic-code {
        color: #004085 !important;
    }
    .sap-list-item.active .sap-card-topic-code,
    .sap-list-item.active .sap-card-ojt-code {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0,0,0,0.5) !important;
    }
    .sap-list-item .sap-list-sub {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 11.5px !important;
    }
    .sap-list-item .topic-meta span {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 10px !important;
    }

    /* OJT Code No. Listbox font sizing: Never bigger than the form label */
    #app_ojt_input,
    #app_ojt_input option,
    #posOJTCode,
    #posOJTCode option {
        font-size: 9.5px !important;
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
    }

    /* Square 3-Dotted SOP Lookup Button */
    #btnOpenSopLookupModal {
        border: 1px solid #94a3b8 !important;
        background-color: #ffffff !important;
        color: #004085 !important;
        transition: all 0.15s ease-in-out;
    }
    #btnOpenSopLookupModal:hover:not(:disabled) {
        background-color: #e0f2fe !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 1px 3px rgba(0, 64, 133, 0.2) !important;
    }
    #btnOpenSopLookupModal:disabled {
        background-color: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        cursor: not-allowed !important;
        opacity: 0.65;
    }

    /* SOP Master Modal Table HG08 Standard Row Hover */
    #tableSopMasterModal tbody tr.sop-master-modal-row:hover {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    #tableSopMasterModal tbody tr.sop-master-modal-row:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }

    /* HG08 Standard Row Hover & Active Selection for Topic Directory & SOP Search Modal */
    #tbl-topic-search-results tbody tr:hover,
    #modal-tbl-sop-results tbody tr:hover {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        cursor: pointer;
    }
    #tbl-topic-search-results tbody tr:hover td,
    #modal-tbl-sop-results tbody tr:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    #tbl-topic-search-results tbody tr.table-active,
    #tbl-topic-search-results tbody tr.active {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    #tbl-topic-search-results tbody tr.table-active td,
    #tbl-topic-search-results tbody tr.active td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        font-weight: 700 !important;
    }

    /* ═══ HG02-Aligned Dense Filter & Table Styles for HG03 ═══ */
    .lbl-dense {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        color: #0f172a !important;
        margin-bottom: 0 !important;
        white-space: nowrap !important;
        letter-spacing: 0.3px;
        line-height: 1.2 !important;
    }

    .form-row-dense {
        display: flex;
        gap: 6px;
        align-items: center;
        margin-bottom: 4px;
    }

    .theme-input {
        background-color: #ffffff !important;
        border: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        border-radius: 3px !important;
        height: 28px !important;
        min-height: 28px !important;
        padding: 2px 6px !important;
        line-height: 1.2 !important;
        box-shadow: none !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .theme-input:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 6px rgba(0, 64, 133, 0.3) !important;
        outline: none !important;
    }
    .theme-input-readonly {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
        font-weight: 700 !important;
        cursor: not-allowed !important;
    }

    /* Pure Solid Yellow Style with Black Border (Flat & High-Contrast Aligned to HG02) */
    .input-pure-yellow,
    .input-option-yellow {
        background-color: #ffeb3b !important;
        border: 1.5px solid #000000 !important;
        color: #000000 !important;
        font-weight: 800 !important;
        box-shadow: none !important;
    }
    .input-pure-yellow:focus,
    .input-option-yellow:focus {
        border-color: #000000 !important;
        box-shadow: 0 0 6px rgba(0, 0, 0, 0.45) !important;
        outline: none !important;
    }

    /* Left Sidebar Topic Listing Grid (Compact Rows Aligned to HG02 Standard) */
    #tbl-topic-search-results.theme-table {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
        font-size: 11.5px !important;
        margin-bottom: 0 !important;
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse !important;
    }
    #tbl-topic-search-results thead.theme-thead th {
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        padding: 5px 6px !important;
        text-transform: uppercase !important;
        border: 1px solid #cbd5e1 !important;
        border-bottom: 2px solid #94a3b8 !important;
        position: sticky;
        top: 0;
        z-index: 5;
        line-height: 1.2 !important;
    }
    #tbl-topic-search-results tbody td {
        padding: 4px 6px !important;
        vertical-align: middle !important;
        border: 1px solid #e2e8f0 !important;
        font-size: 11.5px !important;
        line-height: 1.3 !important;
        white-space: nowrap !important;
        text-overflow: ellipsis;
        overflow: hidden;
    }

    /* Refresh Button Standard in Sidebar */
    #btnTopicRefresh {
        background: #004085 !important;
        color: #ffffff !important;
        border: 1.5px solid #004085 !important;
        border-radius: 3px !important;
        transition: all 0.2s ease !important;
    }
    #btnTopicRefresh:hover:not(:disabled) {
        background: transparent !important;
        color: #004085 !important;
        border-color: #004085 !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.3) !important;
    }

    /* Modal Backdrop Standard — No Glitch Blur, Full Coverage Crisp Overlay */
    .modal-backdrop {
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        filter: none !important;
        background-color: #0f172a !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: var(--aintims-vw, 100%) !important;
        height: var(--aintims-vh, 100%) !important;
        min-width: 100% !important;
        min-height: 100% !important;
    }
    .modal-backdrop.show {
        opacity: 0.52 !important;
    }

    /* Grade Mapping Floating Bar / Collapsible Card */
    .grade-floating-card {
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        background: #ffffff !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    .grade-floating-card.is-maximized {
        box-shadow: 0 4px 14px rgba(0, 64, 133, 0.15) !important;
        border-color: #004085 !important;
    }
    .grade-toggle-group {
        display: inline-flex;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        overflow: hidden;
        background: #ffffff;
    }
    .grade-toggle-btn {
        font-size: 9.5px !important;
        font-weight: 800 !important;
        padding: 2px 8px !important;
        height: 21px !important;
        line-height: 16px !important;
        border: none !important;
        border-radius: 0 !important;
        letter-spacing: 0.5px !important;
        transition: all 0.15s ease-in-out !important;
        color: #475569 !important;
        background: #ffffff !important;
        cursor: pointer;
    }
    .grade-toggle-btn:hover {
        background: #f1f5f9 !important;
        color: #004085 !important;
    }
    .grade-toggle-btn.active#btnGradeHide {
        background-color: #004085 !important;
        color: #ffffff !important;
    }
    .grade-toggle-btn.active#btnGradeShow {
        background-color: #004085 !important;
        color: #ffffff !important;
    }

    /* Form Area View Mode & Hint Support (HG03) */
    #detailsPanel.is-view-mode input:disabled,
    #detailsPanel.is-view-mode select:disabled,
    #detailsPanel.is-view-mode textarea:disabled,
    #detailsPanel.is-view-mode button:disabled,
    #detailsPanel.is-view-mode input[readonly] {
        pointer-events: none;
    }

    #detailsPanel.is-view-mode {
        cursor: not-allowed;
    }

    #detailsPanel.is-view-mode .sap-card,
    #detailsPanel.is-view-mode .form-control,
    #detailsPanel.is-view-mode .sap-input,
    #detailsPanel.is-view-mode select,
    #detailsPanel.is-view-mode label,
    #detailsPanel.is-view-mode .form-group,
    #detailsPanel.is-view-mode .input-group,
    #detailsPanel.is-view-mode .col-dense,
    #detailsPanel.is-view-mode .form-check {
        cursor: not-allowed !important;
    }

    /* Keep interactive lookup & toggle buttons clickable in view mode */
    #detailsPanel.is-view-mode #btnTopicLookup,
    #detailsPanel.is-view-mode #btnOjtLookup,
    #detailsPanel.is-view-mode #btnGradeMinMax,
    #detailsPanel.is-view-mode #btnGradeMinMax * {
        cursor: pointer !important;
        pointer-events: auto !important;
    }
</style>
