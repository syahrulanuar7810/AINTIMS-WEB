@section('styles')
<style>
    .sap-container {
        padding-top: 0 !important;
        padding-left: 0px !important;
        padding-right: 0px !important;
        margin-bottom: 0px;
    }

    /* HG05 Full-Height Viewport Layout - Extending both cards to just above Windows Taskbar */
    body {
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
        margin-bottom: 0px !important;
    }

    /* 2-Column Equal Full-Height Viewport Layout (HG05 Standard - Extending to above Taskbar) */
    .hgr1-viewport-row {
        height: calc(100vh - 200px) !important;
        min-height: calc(100vh - 200px) !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-bottom: 0px !important;
        margin-top: 2px !important;
        margin-left: -6px !important;
        margin-right: -6px !important;
    }

    .hgr1-col-left {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        padding-left: 6px !important;
        padding-right: 6px !important;
    }

    .hgr1-col-right {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        padding-left: 6px !important;
        padding-right: 6px !important;
    }

    .hgr1-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06) !important;
        border-radius: 4px !important;
        overflow: hidden !important;
        margin-bottom: 0 !important;
    }

    #gmp-matrix-frame {
        flex: 1 1 auto;
        width: 100%;
        min-height: 0;
        border: 0;
    }

    .sap-container.gmp-matrix-active #hgr1-standard-filters,
    .sap-container.gmp-matrix-active .doc-viewer-toolbar,
    .sap-container.gmp-matrix-active #zoom-outer-wrapper {
        display: none !important;
    }

    /* HG05 Standard Gradient Card Header (Matching Session Registration HG05) */
    html body .sap-card-header {
        height: 34px !important;
        min-height: 34px !important;
        padding: 0 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        border-top-left-radius: 4px !important;
        border-top-right-radius: 4px !important;
        flex-shrink: 0 !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.12) !important;
    }

    html body .sap-card-title {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        margin: 0 !important;
        text-transform: uppercase !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        letter-spacing: 0.5px !important;
    }

    /* Scrollable body sections inside cards */
    .hgr1-scroll-body {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        min-height: 0 !important;
    }

    .report-group-title {
        font-size: 10.5px !important;
        font-weight: 900 !important;
        text-transform: uppercase !important;
        color: #000000 !important; /* 100% black for high readability */
        padding: 10px 16px 4px !important;
        letter-spacing: 0.5px !important;
        background: #cbd5e1 !important;
        border-bottom: 1.5px solid #94a3b8 !important;
    }

    .report-nav-item {
        padding: 10px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        transition: all 0.2s ease;
        color: #000000 !important;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none !important;
    }

    .report-nav-item .report-nav-title,
    .report-nav-item .font-weight-bold {
        color: #000000 !important; /* 100% black for Training Title */
        font-weight: 800 !important;
    }

    .report-nav-item:hover {
        background-color: #f1f5f9;
        color: #004085 !important;
    }

    .report-nav-item:hover .report-nav-title,
    .report-nav-item:hover .font-weight-bold {
        color: #004085 !important;
    }

    .report-nav-item.active {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        font-weight: 800;
        border-left: 4px solid #004085;
    }

    .report-nav-item.active .report-nav-title,
    .report-nav-item.active .font-weight-bold {
        color: #004085 !important;
    }

    .report-badge {
        font-size: 9px;
        font-weight: 800;
        padding: 2px 4px;
        border-radius: 4px;
        text-transform: uppercase;
        width: 92px !important;
        min-width: 92px !important;
        max-width: 92px !important;
        height: 20px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        letter-spacing: 0.3px;
        flex-shrink: 0 !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }

    /* Right Main Report Stage */
    .filter-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 16px 20px;
        margin-bottom: 15px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
    }

    .theme-label {
        color: #000000 !important; /* 100% black for all labels */
        font-weight: 800 !important;
        text-transform: uppercase !important;
        font-size: 0.72rem !important;
        letter-spacing: 0.5px !important;
        margin-bottom: 3px !important;
    }

    .theme-input {
        background-color: #ffffff !important;
        color: #000000 !important; /* 100% black for typed text */
        border: 1.5px solid #cbd5e1 !important;
        height: 28px !important;
        font-weight: 700 !important;
        font-size: 11px !important;
        border-radius: 4px !important;
        padding: 2px 8px !important;
    }

    /* Hints / placeholders remain soft muted grey so they do not look like typed text */
    .theme-input::placeholder,
    #report-search-filter::placeholder {
        color: #94a3b8 !important;
        font-weight: 400 !important;
        opacity: 1 !important;
    }

    .theme-input:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.15) !important;
    }

    .employee-search-control {
        display: flex;
        align-items: center;
        height: 32px;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 4px;
    }

    .employee-search-control:focus-within {
        border-color: #004085;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.15);
    }

    .employee-search-icon,
    #btn-clear-emp {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 29px;
        flex-shrink: 0;
        color: #64748b;
        font-size: 12px;
    }

    .employee-search-icon {
        color: #004085;
    }

    .employee-search-control #input-emp-search {
        flex: 1 1 auto;
        min-width: 0;
        height: 29px !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 2px 0 !important;
    }

    .employee-search-control #input-emp-search.is-invalid {
        outline: 1px solid #dc3545;
        outline-offset: -1px;
    }

    .employee-search-control #btn-clear-emp {
        padding: 0 !important;
        background: transparent !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        cursor: pointer;
    }

    .employee-search-control #btn-clear-emp:hover {
        color: #004085;
    }

    /* Action Buttons: Exact Standard SAP Properties */
    html body .sap-btn,
    html body .sap-btn-primary,
    html body #btn-generate-report,
    .btn-action-primary {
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
        width: auto !important;
        white-space: nowrap !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1) !important;
    }

    html body #btn-generate-report:hover,
    .btn-action-primary:hover {
        background-color: transparent !important;
        color: #004085 !important;
        border-color: #004085 !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.3) !important;
    }

    .hgr1-filter-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 6px;
    }

    html body .hgr1-filter-actions .sap-btn {
        height: 32px !important;
    }

    .btn-action-outline {
        background-color: #ffffff;
        color: #0f172a;
        border: 1.5px solid #94a3b8;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 14px;
        border-radius: 4px;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase;
        height: 28px;
    }

    .btn-action-outline:hover {
        background-color: #f8fafc;
        border-color: #0f172a;
        color: #004085;
    }

    /* ============================================================
       A4 DOCUMENT VIEWER & ZOOM ENGINE (TEE STANDARD)
       ============================================================ */
    .doc-viewer-toolbar {
        background: #1e293b !important;
        border-bottom: 1.5px solid #334155 !important;
        padding: 6px 14px !important;
        display: flex !important;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: space-between !important;
        align-items: center !important;
        flex-shrink: 0 !important;
        z-index: 10;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
    }

    #hgr1-large-report-modal .modal-content {
        border: 2px solid #004085;
        border-radius: 8px;
        overflow: hidden;
    }

    #hgr1-large-report-modal .modal-header {
        background: linear-gradient(135deg, #004085, #002752);
        color: #fff;
    }

    #hgr1-large-report-modal .modal-footer {
        background: #f8fafc;
    }

    html body .doc-viewer-toolbar .btn-tool {
        --tool-fill: #334155;
        --tool-border: #64748b;
        --tool-hover-color: #0f172a;
        background: var(--tool-fill) !important;
        border-color: var(--tool-border) !important;
        box-shadow: none !important;
        text-shadow: none !important;
        height: 25px !important;
        min-height: 25px !important;
        padding: 3px 9px !important;
        font-size: 10.5px !important;
        gap: 4px !important;
    }

    html body .doc-viewer-toolbar .btn-tool.sap-btn-primary {
        --tool-fill: #004085;
        --tool-border: #3b82b9;
        --tool-hover-color: #004085;
    }

    html body .doc-viewer-toolbar .btn-tool.sap-btn-success {
        --tool-fill: #166534;
        --tool-border: #4d9a68;
        --tool-hover-color: #166534;
    }

    html body .doc-viewer-toolbar .btn-tool::before {
        content: none !important;
    }

    html body .doc-viewer-toolbar .btn-tool i {
        margin-right: 0;
    }

    html body .doc-viewer-toolbar .btn-tool:is(:hover, :focus-visible):not(:disabled) {
        background: #f8fafc !important;
        color: var(--tool-hover-color) !important;
        border-color: #93c5fd !important;
        box-shadow: 0 0 0 2px rgb(147 197 253 / 45%), 0 3px 8px rgb(0 0 0 / 35%) !important;
        text-shadow: none !important;
        transform: translateY(-1px) !important;
    }

    html body .doc-viewer-toolbar .btn-tool:is(:hover, :focus-visible):not(:disabled) i {
        color: inherit !important;
    }

    .zoom-level {
        color: #ffffff;
        font-size: 11px;
        font-weight: 900;
        display: flex;
        align-items: center;
        padding: 0 8px;
        min-width: 48px;
        justify-content: center;
        font-family: 'Consolas', 'Courier New', monospace;
    }

    /* Document Workspace Desk Backdrop */
    .document-desk {
        background-color: #525659 !important; /* Authentic Adobe/Chrome PDF Reader desk backdrop */
        overflow-y: auto !important;
        overflow-x: auto !important;
        padding: 25px 15px !important;
        position: relative;
    }

    #zoom-container {
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        transform-origin: top center;
        transition: transform 0.12s ease-out;
    }

    /* ==========================================================================
       AUTHENTIC ISO 216 STANDARD A4 SPECIFICATION (SMART ERP REPORT ENGINE)
       A4 Portrait : Width = 21.0 cm (210 mm)  |  Height = 29.7 cm (297 mm)
       A4 Landscape: Width = 29.7 cm (297 mm)  |  Height = 21.0 cm (210 mm)
       Aspect Ratio: 1 : 1.4142 (Exact √2 Proportion)
       ========================================================================== */
    .a4-document-page {
        width: 21.0cm !important;
        height: 29.7cm !important;
        min-width: 21.0cm !important;
        max-width: 21.0cm !important;
        min-height: 29.7cm !important;
        max-height: 29.7cm !important;
        aspect-ratio: 210 / 297 !important;
        background: #ffffff !important;
        box-shadow: 0 6px 25px rgba(0, 0, 0, 0.35), 0 0 1px rgba(0, 0, 0, 0.4) !important;
        margin: 0 auto 30px auto !important;
        padding: 1.5cm !important; /* Strict 1.5 cm on all 4 corners as requested */
        box-sizing: border-box !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        position: relative !important;
        border-radius: 2px !important;
        color: #000000 !important;
        overflow: hidden !important; /* Strict physical boundary: prevents vertical stretching */
    }

    #initial-placeholder,
    #report-loading {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        padding: 40px 20px !important;
    }

    #initial-placeholder.d-none,
    #report-loading.d-none,
    #initial-placeholder[style*="display: none"],
    #report-loading[style*="display: none"] {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
    }

    .a4-document-page.landscape-mode {
        width: 29.7cm !important;
        height: 21.0cm !important;
        min-width: 29.7cm !important;
        max-width: 29.7cm !important;
        min-height: 21.0cm !important;
        max-height: 21.0cm !important;
        aspect-ratio: 297 / 210 !important;
        padding: 1.5cm !important; /* Strict 1.5 cm on all 4 corners as requested */
    }

    .hgr1-page-measure {
        position: absolute;
        top: 0;
        left: -200vw;
        visibility: hidden;
        pointer-events: none;
    }

    .a4-document-page[data-page] {
        height: auto !important;
        max-height: none !important;
        aspect-ratio: auto !important;
    }

    @media screen {
        #report-pages-container > .a4-document-page[data-page] {
            content-visibility: auto;
            contain-intrinsic-height: auto 0px;
        }
    }

    .hgr1-page-measure .a4-document-page {
        min-height: 0 !important;
    }

    .a4-document-page .table-responsive {
        overflow: visible;
    }

    .employee-ojt-table {
        table-layout: fixed;
        overflow-wrap: anywhere;
    }

    .employee-ojt-table .badge {
        white-space: normal;
    }

    /* Landscape Mode Compact Layout Rules */
    .a4-document-page.landscape-mode .report-table th {
        padding: 2.5px 5px !important;
        font-size: 8.5px !important;
        letter-spacing: 0.2px !important;
    }

    .a4-document-page.landscape-mode .report-table td {
        padding: 2px 5px !important;
        font-size: 9px !important;
        line-height: 1.15 !important;
    }

    .a4-document-page.landscape-mode .a4-header-box {
        padding-bottom: 4px !important;
        margin-bottom: 5px !important;
    }

    .a4-document-page.landscape-mode .a4-continuation-header {
        padding-bottom: 3px !important;
        margin-bottom: 5px !important;
    }

    .a4-document-page.landscape-mode .a4-page-footer {
        padding-top: 3px !important;
        margin-top: 4px !important;
    }

    .a4-page-content {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    /* A4 Official Header (Page 1) */
    .a4-header-box {
        border-bottom: 2px solid #000000;
        padding-bottom: 8px;
        margin-bottom: 10px;
    }

    .a4-logo {
        height: 44px;
        width: auto;
        object-fit: contain;
    }

    .a4-company-name {
        font-size: 15px;
        font-weight: 900;
        color: #004085;
        letter-spacing: 0.5px;
        margin: 0;
        text-transform: uppercase;
    }

    .a4-dept-title {
        font-size: 9px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-top: 1px;
    }

    .a4-doc-title {
        font-size: 12px;
        font-weight: 900;
        color: #000000 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 4px;
    }

    .a4-meta-bar {
        font-size: 9px;
        color: #000000 !important;
        display: flex;
        justify-content: space-between;
        margin-top: 5px;
        font-weight: 700;
        border-top: 1px dashed #cbd5e1;
        padding-top: 4px;
    }

    /* A4 Continuation Header (Page 2..N) */
    .a4-continuation-header {
        border-bottom: 1.5px solid #000000;
        padding-bottom: 5px;
        margin-bottom: 10px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
    }

    .a4-cont-title {
        font-size: 10.5px;
        font-weight: 900;
        color: #000000 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .a4-cont-meta {
        font-size: 9px;
        font-weight: 700;
        color: #000000 !important;
    }

    /* A4 Sign-off Box (Last Page) */
    .a4-signoff-box {
        margin-top: 12px;
        padding-top: 8px;
        border-top: 1.5px solid #000000;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .a4-sig-line {
        height: 30px;
        border-bottom: 1.5px dashed #475569;
        width: 85%;
    }

    /* A4 Page Running Footer (Every Page) */
    .a4-page-footer {
        border-top: 1.5px solid #000000;
        padding-top: 4px;
        margin-top: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 8px;
        font-weight: 800;
        color: #000000 !important;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    /* Table Styles */
    .report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }

    .report-table th {
        background-color: #f8fafc;
        color: #000000 !important; /* 100% black */
        font-weight: 800;
        text-transform: uppercase;
        padding: 7px 10px;
        border: 1px solid #cbd5e1;
        letter-spacing: 0.3px;
        font-size: 10px;
    }

    .report-table td {
        padding: 6px 10px;
        border: 1px solid #e2e8f0;
        color: #000000 !important; /* 100% black */
        font-weight: 500;
        vertical-align: middle;
        font-size: 10.5px;
    }

    .report-table.employee-ojt-table th,
    .report-table.employee-ojt-table td {
        padding-right: 5px;
        padding-left: 5px;
    }

    .report-table.employee-ojt-table th {
        font-size: 9px;
        letter-spacing: 0;
    }

    .report-table td.training-title,
    .report-table .training-title,
    .report-table td.font-weight-bold {
        color: #000000 !important; /* 100% black for Training Title */
        font-weight: 800 !important;
    }

    .report-table tbody tr:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }

    /* ==========================================================================
       Executive Transcript Ledger Cards (Card-like presentation with NO borders)
       ========================================================================== */
    .transcript-cards-container {
        display: flex;
        flex-direction: column;
        gap: 13px;
        width: 100%;
    }

    .transcript-card-item {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 4px 6px;
        border-bottom: 1px dashed #cbd5e1;
        transition: background-color 0.15s ease;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .transcript-card-item:last-child {
        border-bottom: none;
    }

    .transcript-card-item:hover {
        background-color: #f8fafc;
    }

    .transcript-index-col {
        width: 24px;
        min-width: 24px;
        flex-shrink: 0;
        display: flex;
        justify-content: center;
        padding-top: 1px;
    }

    .transcript-index {
        font-size: 9.5px;
        font-weight: 800;
        color: #004085;
        background: #e0f2fe;
        padding: 1.5px 0;
        border-radius: 3px;
        line-height: 1.1;
        display: inline-block;
        text-align: center;
        width: 100%;
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .transcript-content-col {
        flex-grow: 1;
        min-width: 0;
    }

    .transcript-header-row {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 1.5px;
    }

    .transcript-title {
        font-size: 10.5px;
        font-weight: 900 !important;
        color: #000000 !important; /* 100% black as required */
        line-height: 1.25;
        letter-spacing: -0.1px;
        text-transform: uppercase;
        margin-bottom: 0;
    }

    .transcript-title strong {
        font-weight: inherit;
    }

    .transcript-right-header {
        display: flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0;
        white-space: nowrap;
    }

    .transcript-date {
        font-size: 9px;
        font-weight: 700;
        color: #0f172a;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 1px 5px;
        border-radius: 3px;
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        line-height: 1.2;
    }

    .transcript-cat-badge {
        font-size: 8px;
        font-weight: 800;
        padding: 1.5px 5px;
        border-radius: 3px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        line-height: 1.2;
    }

    .cat-compulsory {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    .cat-ojt {
        background: #e0e7ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
    }

    .cat-elearning {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .cat-internal {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
    }

    .cat-external {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .transcript-meta-row {
        font-size: 8.5px;
        color: #334155;
        margin-bottom: 2px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        line-height: 1.2;
        padding-left: 0;
    }

    .transcript-meta-row strong {
        color: #000000;
    }

    .meta-sep {
        color: #94a3b8;
        font-size: 8px;
    }

    .transcript-chips-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding-left: 0; /* Aligned with title! */
        margin-top: 2px;
    }

    /* Executive Badges / Chips */
    .tr-chip {
        font-size: 9.5px;
        font-weight: 700;
        padding: 2.5px 7px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        line-height: 1.2;
        letter-spacing: 0.2px;
    }

    .tr-chip i {
        margin-right: 4px;
        font-size: 9px;
    }

    /* 1. OJT Number Chip */
    .chip-ojt-no {
        background: #eef2ff;
        color: #1e1b4b;
        border: 1px solid #c7d2fe;
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    /* 2. Quiz Score & Verdict Chip */
    .chip-quiz-pass {
        background: #f0fdf4;
        color: #14532d;
        border: 1px solid #bbf7d0;
    }

    .chip-quiz-fail {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    /* 3. OJT Observe Compliance Chip */
    .chip-ojt-observe {
        background: #f0f9ff;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }

    /* 4. TEE Evaluation Chip */
    .chip-tee-verified {
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #86efac;
    }

    .chip-tee-pending {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .chip-tee-overdue {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
    }

    /* 5. Just Training / Attendance Only Chip */
    .chip-attendance-only {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #cbd5e1;
        font-size: 9px;
        font-weight: 600;
    }

    /* Assessment Methods & Results Sub-Items Row (Executive Horizontal Flow) */
    .transcript-subitems-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        margin-top: 1.5px;
        line-height: 1.2;
    }

    .subitem-lead {
        font-size: 7.5px;
        font-weight: 800;
        color: #004085;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        margin-right: 2px;
    }

    .subitem-pill {
        font-size: 8.5px;
        font-weight: 600;
        padding: 1px 6px;
        border-radius: 3px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        line-height: 1.2;
    }

    .subitem-pill.pill-quiz {
        border-color: #86efac;
        background: #f0fdf4;
        color: #14532d;
    }

    .subitem-pill.pill-quiz-fail {
        border-color: #fca5a5;
        background: #fef2f2;
        color: #991b1b;
    }

    .subitem-pill.pill-ojt {
        border-color: #bae6fd;
        background: #f0f9ff;
        color: #0369a1;
    }

    .subitem-pill.pill-tee {
        border-color: #fde68a;
        background: #fffbeb;
        color: #92400e;
    }

    .subitem-pill.pill-attendance {
        border-color: #cbd5e1;
        background: #f8fafc;
        color: #334155;
    }

    .quiz-title-text {
        font-weight: 600;
        color: #1e293b;
    }

    /* Cross-Tab Matrix Table */
    .matrix-scroll-wrapper {
        overflow-x: auto;
        max-height: 600px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
    }

    .matrix-table th.sticky-emp,
    .matrix-table td.sticky-emp {
        position: sticky;
        left: 0;
        background-color: #f8fafc;
        z-index: 5;
        border-right: 2px solid #cbd5e1;
        font-weight: 700;
        color: #000000 !important;
    }

    .matrix-table tbody tr:hover td.sticky-emp {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .ojt-department-report,
    .ojt-department-report * {
        font-family: 'Roboto Condensed', 'Arial Narrow', Arial, sans-serif !important;
    }

    .a4-document-page.ojt-department-report .matrix-table :is(th, td) {
        font-size: 10px !important;
        line-height: 1.2 !important;
    }

    .ojt-department-report .matrix-table .badge {
        font-size: 8.5px;
        line-height: 1.15;
    }

    .ojt-department-report :is(.ojt-dept-position, .ojt-matrix-topic-code, .ojt-matrix-date) {
        color: #475569;
        font-size: 9px !important;
        line-height: 1.2;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .ojt-department-report .ojt-matrix-date {
        text-transform: none !important;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .a4-document-page .report-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 18px;
        padding: 4px 0 6px;
        margin-bottom: 8px;
        border-bottom: 1px solid #cbd5e1;
        color: #000000;
    }

    .a4-document-page .report-summary span,
    .a4-document-page .report-summary strong {
        font-size: 10px !important;
    }

    /* Dynamic Employee Search Filter Dropdown */
    #search-results-box {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        max-height: 280px;
        overflow-y: auto;
        z-index: 1050;
        background: #ffffff !important;
        border: 1.5px solid #004085 !important;
        border-radius: 6px !important;
        display: none;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22) !important;
    }

    .emp-search-header {
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
        padding: 6px 12px;
        font-size: 9.5px;
        font-weight: 800;
        color: #334155;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .search-result-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: all 0.12s ease;
        background: #ffffff;
    }

    .search-result-item:last-child {
        border-bottom: none;
    }

    .search-result-item:hover,
    .search-result-item.active-item {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .search-result-item:hover .emp-item-name,
    .search-result-item.active-item .emp-item-name {
        color: #004085 !important;
    }

    .emp-item-badge {
        background: #004085;
        color: #ffffff;
        font-family: monospace;
        font-weight: 800;
        font-size: 11px;
        padding: 2.5px 7px;
        border-radius: 4px;
        letter-spacing: 0.5px;
        flex-shrink: 0;
    }

    .emp-item-name {
        font-weight: 800;
        color: #000000;
        font-size: 11.5px;
        text-transform: uppercase;
        line-height: 1.2;
    }

    .emp-item-sub {
        font-size: 10px;
        color: #64748b;
        font-weight: 600;
        margin-top: 1px;
    }

    .selected-emp-chip-box {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f0f9ff;
        border: 1px solid #0284c7;
        border-radius: 4px;
        padding: 3px 10px;
        font-size: 11px;
    }

    .tee-filters .employee-filter-row {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .tee-filters .employee-search-wrapper {
        flex: 1 1 0;
        min-width: 0;
    }

    .tee-filters #selected-emp-chip {
        flex: 0 1 38%;
        min-width: 0;
        margin-top: 0 !important;
    }

    .tee-filters .selected-emp-chip-box {
        display: flex;
        min-width: 0;
        height: 32px;
        gap: 4px;
        padding: 3px 6px;
    }

    .tee-filters #chip-empno,
    .tee-filters #chip-empname {
        display: none;
    }

    .tee-filters #chip-dept {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    #hgr1-print-alternate {
        display: none;
    }

    /* Print Styles */
    @media print {
        body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        nav,
        .navbar,
        .navbar-brand,
        .navbar-nav,
        .navbar-collapse,
        .navbar-toggler,
        .fixed-top,
        #greetingBar,
        .user-greeting-bar,
        .sap-top-panel,
        .system-title-text,
        .badge-program-id,
        .badge-access-level,
        header,
        .no-print,
        .doc-viewer-toolbar,
        .user-profile-panel-sticky,
        .hgr1-col-left,
        html body .hgr1-card .sap-card-header,
        .filter-panel,
        .border-bottom.bg-light,
        #toast-container,
        #initial-placeholder,
        #report-loading {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
        }
        .sap-container,
        .fixed-nav-padding,
        .hgr1-viewport-row {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            height: auto !important;
            min-height: auto !important;
            max-height: none !important;
        }
        .hgr1-col-right {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            flex: 0 0 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .hgr1-card {
            display: block !important;
            border: none !important;
            box-shadow: none !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            background: transparent !important;
        }
        .document-desk,
        .hgr1-scroll-body {
            background: #ffffff !important;
            overflow: visible !important;
            height: auto !important;
            max-height: none !important;
            padding: 0 !important;
        }
        #zoom-outer-wrapper {
            min-height: auto !important;
            padding: 0 !important;
            overflow: visible !important;
        }
        #zoom-container {
            transform: none !important;
            width: 100% !important;
            display: block !important;
            container: hgr1-paper / inline-size;
        }
        #report-pages-container {
            display: block !important;
        }
        /* The print driver can override @page. Use the measured paper width,
           since the print media orientation can differ from the actual page box. */
        @container hgr1-paper (width < 22cm) {
            .landscape-print #report-pages-container:has(+ #hgr1-print-alternate) {
                display: none !important;
            }
            .landscape-print #hgr1-print-alternate {
                display: block;
            }
        }
        @container hgr1-paper (width >= 22cm) {
            body:not(.landscape-print) #report-pages-container:has(+ #hgr1-print-alternate) {
                display: none !important;
            }
            body:not(.landscape-print) #hgr1-print-alternate {
                display: block;
            }
        }
        #zoom-container .a4-document-page[data-page] {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            height: auto !important;
            min-height: calc(26.7cm - 3px) !important;
            max-height: none !important;
            aspect-ratio: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border: none !important;
            overflow: visible !important;
            page-break-after: always !important;
            break-after: page !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        #zoom-container .a4-document-page[data-page].landscape-mode {
            min-height: calc(18cm - 3px) !important;
        }
        #zoom-container .a4-document-page[data-page]:last-child {
            page-break-after: auto !important;
            break-after: auto !important;
        }
        .matrix-scroll-wrapper {
            overflow: visible !important;
            max-height: none !important;
            border: none !important;
        }
        .report-table {
            width: 100% !important;
            page-break-inside: auto !important;
            border-collapse: collapse !important;
        }
        .report-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .report-table th {
            background: #f1f5f9 !important;
            color: #000000 !important;
            border: 1px solid #000000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .report-table td {
            border: 1px solid #cbd5e1 !important;
            color: #000000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endsection

