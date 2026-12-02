<style>
    /* Standardize Font Family to Match HG03 (Roboto Condensed / Fiori Standard) */
    html body,
    html body .hg01-main-layout,
    html body .hg01-main-layout *,
    html body .sap-container,
    html body .sap-container *,
    html body .modal,
    html body .modal * {
        font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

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
        padding-top: 50px !important; /* Tight navbar clearance: sits right under app title */
        padding-left: 8px !important;
        padding-right: 8px !important;
        height: var(--aintims-vh, 100vh) !important;
        max-height: var(--aintims-vh, 100vh) !important;
        display: flex !important;
        flex-direction: column !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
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

    /* HG08 / HG03 / HG02 Top Panel Aero Slate Frosted Glass Standard */
    .user-profile-panel-sticky {
        position: relative !important;
        top: 0 !important;
        margin-top: 0 !important;
        margin-bottom: 6px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25) !important;
    }

    /* Standard SAP Action Buttons (Filled by default, hollow on hover) */
    .sap-btn {
        padding: 4px 12px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        border-radius: 4px !important;
        transition: all 0.2s ease !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        text-transform: uppercase !important;
        cursor: pointer !important;
        text-decoration: none !important;
        line-height: 1.3 !important;
    }
    .sap-btn-blue {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
    }
    .sap-btn-blue:hover:not(:disabled) {
        background-color: transparent !important;
        color: #004085 !important;
        border-color: #004085 !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.3) !important;
    }
    .sap-btn-danger {
        background-color: #dc2626 !important;
        border: 1.5px solid #dc2626 !important;
        color: #ffffff !important;
    }
    .sap-btn-danger:hover:not(:disabled) {
        background-color: transparent !important;
        color: #dc2626 !important;
        border-color: #dc2626 !important;
        box-shadow: 0 0 8px rgba(220, 38, 38, 0.3) !important;
    }
    .sap-btn-warning {
        background-color: #ca8a04 !important;
        border: 1.5px solid #ca8a04 !important;
        color: #ffffff !important;
    }
    .sap-btn-warning:hover:not(:disabled) {
        background-color: transparent !important;
        color: #ca8a04 !important;
        border-color: #ca8a04 !important;
        box-shadow: 0 0 8px rgba(202, 138, 4, 0.3) !important;
    }
    .sap-btn:disabled {
        opacity: 0.55 !important;
        cursor: not-allowed !important;
        background-color: #e2e8f0 !important;
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        box-shadow: none !important;
    }

    /* Fixed Viewport 2-Column Layout (Matching Legacy VB6 UI & Executive Light Theme) */
    .hg01-main-layout {
        display: flex;
        gap: 8px;
        height: calc(var(--aintims-vh, 100vh) - 200px) !important;
        flex: 1 1 0 !important;
        min-height: 0 !important;
        margin-top: 0px;
        margin-bottom: 4px;
        align-items: stretch;
        overflow: hidden;
    }
    
    .hg01-col {
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    
    .hg01-col-left {
        flex: 0 0 30%;
        max-width: 30%;
        min-width: 360px;
        gap: 6px;
    }
    
    .hg01-col-right {
        flex: 1 1 70%;
        min-width: 650px;
        gap: 6px;
    }

    /* ═════════════════════════════════════════════════════════════════════
       COLLAPSIBLE TOPIC LISTING (MODERN APP SIDEBAR TOGGLE)
       ═════════════════════════════════════════════════════════════════════ */
    .hg01-col-left, .hg01-col-right {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-topic-toggle-collapse {
        background: rgba(255, 255, 255, 0.15) !important;
        border: 1px solid rgba(255, 255, 255, 0.35) !important;
        color: #ffffff !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 3px !important;
        line-height: 1 !important;
        height: 20px !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        letter-spacing: 0.4px !important;
    }
    .btn-topic-toggle-collapse:hover {
        background: #ea580c !important;
        border-color: #ffffff !important;
        color: #ffffff !important;
        box-shadow: 0 0 8px rgba(234, 88, 12, 0.6) !important;
        transform: translateX(-1px);
    }

    /* Docked Reopen Handle (Visible when collapsed) */
    .topic-reopen-dock {
        display: none;
        flex: 0 0 28px;
        width: 28px;
        min-width: 28px;
        max-width: 28px;
        height: 100%;
        background: linear-gradient(180deg, #0f172a 0%, #004085 45%, #0f172a 100%);
        border: 1.5px solid #004085;
        border-radius: 5px;
        cursor: pointer;
        user-select: none;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.18);
        transition: all 0.2s ease;
        overflow: hidden;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        padding-top: 10px;
        padding-bottom: 10px;
    }
    .topic-reopen-dock:hover {
        background: linear-gradient(180deg, #004085 0%, #0284c7 45%, #004085 100%);
        border-color: #38bdf8;
        box-shadow: 0 0 12px rgba(2, 132, 199, 0.5);
    }
    .topic-reopen-dock:hover .topic-reopen-text {
        color: #38bdf8 !important;
    }
    .topic-reopen-dock:hover .bi-chevron-double-right {
        transform: translateX(2px);
    }
    .topic-reopen-text {
        writing-mode: vertical-lr;
        transform: rotate(180deg);
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 1.2px;
        white-space: nowrap;
        margin-top: 12px;
        transition: color 0.2s ease;
    }

    /* Button in Session Details card header */
    .topic-reopen-btn {
        display: none !important;
        background: #004085 !important;
        border: 1px solid #38bdf8 !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 2px 8px !important;
        height: 22px !important;
        border-radius: 4px !important;
        line-height: 1 !important;
        align-items: center !important;
        cursor: pointer !important;
        box-shadow: 0 0 6px rgba(56, 189, 248, 0.4) !important;
        animation: pulse-glow-topic 2s infinite;
    }
    .topic-reopen-btn:hover {
        background: #0284c7 !important;
        color: #ffffff !important;
        border-color: #ffffff !important;
    }

    @keyframes pulse-glow-topic {
        0%, 100% { box-shadow: 0 0 4px rgba(56, 189, 248, 0.3); }
        50% { box-shadow: 0 0 10px rgba(56, 189, 248, 0.7); }
    }

    /* Collapsed state modifier */
    .topic-collapsed .hg01-col-left {
        display: none !important;
        flex: 0 0 0 !important;
        max-width: 0 !important;
        min-width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
        overflow: hidden !important;
    }
    .topic-collapsed .topic-reopen-dock {
        display: flex !important;
    }
    .topic-collapsed .topic-reopen-btn {
        display: inline-flex !important;
    }
    .topic-collapsed .hg01-col-right {
        flex: 1 1 calc(100% - 34px) !important;
        max-width: calc(100% - 34px) !important;
        width: calc(100% - 34px) !important;
        min-width: 0 !important;
    }

    /* Card Panels & Containers (High-Contrast Executive Light Standard) */
    .hg01-card {
        background-color: #ffffff !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 5px !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05) !important;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .hg01-card-header,
    .sap-card-header {
        height: 30px !important;
        padding: 0 10px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        border-top-left-radius: 4px;
        border-top-right-radius: 4px;
    }

    .sap-card-title,
    .hg01-card-title {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        margin: 0;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 6px;
        letter-spacing: 0.5px;
    }

    .hg01-card-header .btn,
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
    .hg01-card-header .btn:hover:not(:disabled),
    .sap-card-header .btn:hover:not(:disabled) {
        background-color: #ff9f43 !important;
        color: #000000 !important;
        box-shadow: 0 0 8px rgba(255, 159, 67, 0.4) !important;
    }

    .hg01-card-body {
        padding: 8px 10px;
        flex-grow: 1;
        overflow-y: auto;
    }

    /* Form Fields & Dense Labels */
    .form-row-dense {
        display: flex;
        gap: 6px;
        align-items: center;
        margin-bottom: 4px;
    }

    .form-group-dense {
        margin-bottom: 5px;
    }
    .form-group-dense label,
    .lbl-dense {
        font-size: 10.5px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        color: #0f172a !important;
        margin-bottom: 2px;
        display: block;
        white-space: nowrap;
        letter-spacing: 0.3px;
    }

    .theme-input {
        background-color: #ffffff !important;
        border: 1px solid #94a3b8 !important;
        color: #0f172a !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        border-radius: 3px !important;
        height: 26px !important;
        padding: 2px 6px !important;
        line-height: 1.25;
    }
    .theme-input:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 6px rgba(0, 64, 133, 0.3) !important;
    }
    .theme-input-readonly {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
        font-weight: 700 !important;
        cursor: not-allowed;
    }

    /* Pure Solid Yellow Style with Black Border (Flat & High-Contrast) */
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

    /* ═══ Master Hub Tabs — Titanium Aero Glass Style ═══ */
    .nav-tabs-master {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 0;
        margin: 0;
        border: none !important;
    }
    .nav-tabs-master .nav-item {
        margin-bottom: 0 !important;
        flex: 0 0 280px !important;
        width: 280px !important;
    }
    .nav-tabs-master .nav-link {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        padding: 4px 10px !important;
        border: 1.5px solid #475569 !important;
        border-radius: 6px !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.95) 0%, rgba(241, 245, 249, 0.85) 48%, rgba(226, 232, 240, 0.75) 50%, rgba(203, 213, 225, 0.95) 100%) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 6px !important;
        line-height: 1.15 !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.95), inset 0 -1px 1px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(15, 23, 42, 0.06) !important;
        width: 280px !important;
        min-width: 280px !important;
        max-width: 280px !important;
        height: 44px !important;
        min-height: 44px !important;
        max-height: 44px !important;
        position: relative !important;
        overflow: hidden !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
    }
    .nav-tabs-master .nav-link:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        transform: translateY(-1px) scale(1.005) !important;
        box-shadow: 0 0 16px rgba(239, 68, 68, 0.5), 0 4px 12px rgba(0, 0, 0, 0.12), inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
    }
    .nav-tabs-master .nav-link.active,
    .nav-tabs-master .nav-link.active:hover {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.38) 0%, rgba(255, 255, 255, 0.12) 48%, rgba(0, 0, 0, 0.65) 50%, rgba(15, 23, 42, 0.98) 100%), radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.35), transparent 75%), #090d16 !important;
        color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.85), inset 0 -1px 2px rgba(0, 0, 0, 0.9), 0 0 18px rgba(56, 189, 248, 0.7), 0 6px 14px rgba(0, 0, 0, 0.35) !important;
    }
    .nav-tabs-master .nav-link.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 10px rgba(56, 189, 248, 0.8) !important;
    }
    .nav-tabs-master .nav-link.active span.font-weight-extrabold {
        color: #ffffff !important;
    }
    .nav-tabs-master .nav-link.active .subtext-tab {
        color: #94a3b8 !important;
    }
    .nav-tabs-master .nav-link .font-weight-extrabold {
        font-size: 11px !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        display: block !important;
        white-space: nowrap !important;
    }
    .nav-tabs-master .nav-link .subtext-tab {
        font-size: 9px !important;
        font-weight: 700 !important;
        letter-spacing: 0.3px !important;
        display: block !important;
        margin-top: 1px !important;
        color: #64748b !important;
        white-space: nowrap !important;
    }

    /* Scope Badge in Master Tabs (High-Visibility Indicator) */
    .tab-scope-badge {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        flex-shrink: 0;
        transition: all 0.2s ease;
    }
    .nav-tabs-master .nav-link:not(.active) .tab-scope-badge {
        background: #004085 !important;
        border: 1px solid #002d62 !important;
    }
    .nav-tabs-master .nav-link:not(.active) .tab-scope-badge .scope-tag {
        font-size: 8.5px !important;
        font-weight: 800 !important;
        color: #93c5fd !important;
        letter-spacing: 0.5px !important;
        border-right: 1px solid rgba(255, 255, 255, 0.25);
        padding-right: 4px;
        line-height: 1;
    }
    .nav-tabs-master .nav-link:not(.active) .tab-scope-badge .scope-val {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        letter-spacing: 0.5px !important;
        min-width: 48px;
        text-align: center;
        line-height: 1;
    }

    .nav-tabs-master .nav-link.active .tab-scope-badge {
        background: #facc15 !important;
        border: 1.5px solid #eab308 !important;
        box-shadow: 0 0 14px rgba(250, 204, 21, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
    }
    .nav-tabs-master .nav-link.active .tab-scope-badge .scope-tag {
        font-size: 8.5px !important;
        font-weight: 900 !important;
        color: #713f12 !important;
        letter-spacing: 0.5px !important;
        border-right: 1px solid rgba(113, 63, 18, 0.35);
        padding-right: 4px;
        line-height: 1;
    }
    .nav-tabs-master .nav-link.active .tab-scope-badge .scope-val {
        font-size: 11.5px !important;
        font-weight: 900 !important;
        color: #000000 !important;
        letter-spacing: 0.5px !important;
        min-width: 48px;
        text-align: center;
        line-height: 1;
    }

    /* Table Styles Standard (Aligned to HG03) */
    .theme-table {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: #0f172a !important;
        font-size: 11.5px !important;
    }
    .theme-thead th {
        background-color: #004085 !important;
        color: #ffffff !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        padding: 4px 6px !important;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border: 1px solid #002d62 !important;
        position: sticky;
        top: 0;
        z-index: 5;
    }
    .theme-table td {
        padding: 4px 6px !important;
        vertical-align: middle !important;
        border: 1px solid #e2e8f0 !important;
        white-space: nowrap;
        font-size: 11.5px !important;
        line-height: 1.3 !important;
    }
    .table-hover tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
        cursor: pointer;
    }
    .table-hover tbody tr.table-active {
        background-color: #bae6fd !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
        font-weight: 800 !important;
    }

    .scroll-table-container {
        flex-grow: 1;
        height: 100%;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 3px;
        background-color: #ffffff;
    }

    /* Updated Training by Topic & Updated Training by Emp No Tables (Aligned to HG03 Standard) */
    #tbl-topic-history,
    #tbl-employee-history {
        font-size: 11px !important;
        width: 100% !important;
        table-layout: auto !important;
    }
    #tbl-topic-history th,
    #tbl-employee-history th {
        font-size: 10.5px !important;
        font-weight: 800 !important;
        padding: 4px 5px !important;
        vertical-align: middle !important;
        letter-spacing: 0.2px !important;
        text-align: center;
        background-color: #004085 !important;
        color: #ffffff !important;
        white-space: nowrap;
    }
    #tbl-topic-history th.th-wrap,
    #tbl-employee-history th.th-wrap {
        white-space: normal !important;
    }
    #tbl-topic-history td,
    #tbl-employee-history td {
        font-size: 11px !important;
        padding: 3px 5px !important;
        vertical-align: middle !important;
        line-height: 1.25 !important;
    }
    #tbl-topic-history tbody tr:hover,
    #tbl-employee-history tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
        color: #004085 !important;
    }

    /* Frame Border for Participants */
    .frame-box {
        border: 1.5px solid #cbd5e1;
        border-radius: 4px;
        padding: 8px 10px;
        position: relative;
        background: #ffffff;
        margin-top: 6px;
    }
    .frame-legend {
        font-size: 10.5px;
        font-weight: 800;
        color: #004085;
        text-transform: uppercase;
        padding: 0 6px;
        position: absolute;
        top: -10px;
        left: 10px;
        background: #ffffff;
    }

    /* Dynamic Employee Typeahead Dropdown */
    .emp-autocomplete-dropdown {
        position: absolute;
        top: 27px;
        left: 0;
        width: 380px;
        max-width: 440px;
        max-height: 250px;
        overflow-y: auto;
        background: #ffffff !important;
        border: 2px solid #004085 !important;
        border-radius: 4px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.25), 0 0 15px rgba(0, 64, 133, 0.15) !important;
        z-index: 99999 !important;
    }
    .emp-autocomplete-dropdown:not(.d-none) {
        display: block !important;
    }
    .emp-autocomplete-dropdown.d-none {
        display: none !important;
    }

    /* Dynamic Trainer Typeahead Dropdown (SKILL Internal) */
    .trainer-autocomplete-dropdown {
        position: absolute;
        top: 28px;
        left: 85px;
        right: 0;
        min-width: 340px;
        max-height: 250px;
        overflow-y: auto;
        background: #ffffff !important;
        border: 2px solid #004085 !important;
        border-radius: 4px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.25), 0 0 15px rgba(0, 64, 133, 0.15) !important;
        z-index: 99999 !important;
    }
    .trainer-autocomplete-dropdown:not(.d-none) {
        display: block !important;
    }
    .trainer-autocomplete-dropdown.d-none {
        display: none !important;
    }

    .emp-autocomplete-item,
    .trainer-autocomplete-item,
    .venue-autocomplete-item {
        padding: 5px 9px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: background-color 0.12s ease;
        background: #ffffff;
    }
    .emp-autocomplete-item:hover,
    .emp-autocomplete-item.active,
    .trainer-autocomplete-item:hover,
    .trainer-autocomplete-item.active,
    .venue-autocomplete-item:hover,
    .venue-autocomplete-item.active {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    .emp-autocomplete-item:last-child,
    .trainer-autocomplete-item:last-child,
    .venue-autocomplete-item:last-child {
        border-bottom: none;
    }

    #card-session-details {
        position: relative !important;
        z-index: 1050 !important;
        overflow: visible !important;
    }
    #card-session-details .hg01-card-body {
        position: relative !important;
        overflow: visible !important;
    }
    #venue-live-search-dropdown {
        z-index: 99999 !important;
    }

    /* Modal Employee Dynamic Search (HG08 Standard: Skyblue hover & Navy accent) */
    .modal-emp-pick-row {
        cursor: pointer !important;
        transition: background-color 0.12s ease, color 0.12s ease;
    }
    .modal-emp-pick-row:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }
    .modal-emp-pick-row:hover td {
        color: #004085 !important;
    }

    .hg01-card-footer,
    .hg02-card-footer {
        background-color: #f8fafc !important;
        border-top: 1.5px solid #cbd5e1 !important;
        padding: 5px 16px !important;
        min-height: 44px !important;
        height: 44px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        box-sizing: border-box !important;
    }

    @keyframes spin { 100% { transform: rotate(360deg); } }
    .spin { display: inline-block; animation: spin 1s linear infinite; }

    /* Workflow Guidance Hint & Attention Callouts (HG05 See-Through Jade Theme) */
    #hg01-flow-hint {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 3px 10px !important;
        border-radius: 5px !important;
        font-size: 10.5px !important;
        font-weight: 600 !important;
        line-height: 1.25 !important;
        letter-spacing: 0.2px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        background: rgba(6, 95, 70, 0.88) !important;
        backdrop-filter: blur(8px) saturate(160%) !important;
        -webkit-backdrop-filter: blur(8px) saturate(160%) !important;
        border: 1.2px solid rgba(16, 185, 129, 0.5) !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(6, 78, 59, 0.35) !important;
        transition: all 0.25s ease !important;
    }

    .hg01-hint-btn-new {
        background: #10b981 !important;
        border: 1px solid #6ee7b7 !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 1px 7px !important;
        height: 19px !important;
        line-height: 1 !important;
        border-radius: 3px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.3) !important;
        vertical-align: baseline !important;
        transition: all 0.15s ease !important;
    }
    .hg01-hint-btn-new:hover {
        background: #059669 !important;
        border-color: #a7f3d0 !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    .hg01-hint-btn-edit {
        background: #0284c7 !important;
        border: 1px solid #7dd3fc !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 1px 7px !important;
        height: 19px !important;
        line-height: 1 !important;
        border-radius: 3px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.3) !important;
        vertical-align: baseline !important;
        transition: all 0.15s ease !important;
    }
    .hg01-hint-btn-edit:hover {
        background: #0369a1 !important;
        border-color: #bae6fd !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    @keyframes hg01PulseNewBtn {
        0% {
            box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7);
        }
        70% {
            box-shadow: 0 0 0 7px rgba(2, 132, 199, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(2, 132, 199, 0);
        }
    }
    .hg01-btn-new-pulse {
        animation: hg01PulseNewBtn 2s infinite !important;
        border-color: #38bdf8 !important;
    }

    /* Assessment Method Box (HG08 Inline Standard) */
    #assessment_method_box .custom-control-input ~ .custom-control-label {
        cursor: pointer !important;
        line-height: 1.4 !important;
    }
    #assessment_method_box .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #004085 !important;
        border-color: #004085 !important;
    }
    #assessment_method_box #chk_method_nr:checked ~ .custom-control-label::before {
        background-color: #dc2626 !important;
        border-color: #dc2626 !important;
    }
    #assessment_method_box #chk_method_prac:checked ~ .custom-control-label::before {
        background-color: #0369a1 !important;
        border-color: #0369a1 !important;
    }
    #assessment_method_box #chk_method_tee:checked ~ .custom-control-label::before {
        background-color: #0284c7 !important;
        border-color: #0284c7 !important;
    }
    #assessment_method_box #chk_method_ojt:checked ~ .custom-control-label::before {
        background-color: #0d9488 !important;
        border-color: #0d9488 !important;
    }
</style>
