<style>
    body { 
        background: #f3f4f6 !important; 
        color: #0f172a !important; 
        overflow-y: auto !important; 
    }
    
    .fixed-nav-padding {
        padding-top: 53px !important; /* Navbar is ~50px, leaving exactly 3px gap */
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .sap-container {
        padding-top: 0 !important;
        padding-left: 0px !important;
        padding-right: 0px !important;
        margin-bottom: 30px;
    }
    
    .sap-toolbar {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-bottom: 3px solid #004085;
        padding: 8px 16px;
        border-radius: 4px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .sap-btn-group { display: flex; gap: 8px; }
    
    .btn-quiz-maroon {
        background-color: #800000 !important;
        border: 1.5px solid #a00000 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        padding: 3px 12px !important;
        border-radius: 4px !important;
        font-size: 11px !important;
        transition: all 0.25s ease-in-out !important;
        box-shadow: 0 2px 6px rgba(128, 0, 0, 0.4) !important;
        opacity: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
    }
    
    .btn-quiz-maroon:hover {
        background-color: #991b1b !important;
        color: #ffffff !important;
        border-color: #dc2626 !important;
        box-shadow: 0 0 12px rgba(220, 38, 38, 0.6) !important;
    }
    
    /* Primary / Standard Action Buttons: Solid Darker Blue, Hollow Outline on Hover */
    html body .sap-btn,
    html body .sap-btn-blue,
    html body .sap-btn-primary,
    html body #btnNew,
    html body #btnEdit,
    html body #btnSave,
    html body #btnPrint,
    html body .btn-add-pax-custom,
    html body #btnAddPax,
    html body #btnRefreshList,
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
    html body .sap-btn-blue i,
    html body .sap-btn-primary i,
    html body #btnNew i,
    html body #btnEdit i,
    html body #btnSave i,
    html body #btnPrint i,
    html body .btn-add-pax-custom i,
    html body #btnAddPax i,
    html body .btn-primary i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }

    /* On Mouse Hover: Hollow, Dark Blue Border, Dark Blue Text, Soft Glow */
    html body .sap-btn:hover:not(:disabled),
    html body .sap-btn-blue:hover:not(:disabled),
    html body .sap-btn-primary:hover:not(:disabled),
    html body #btnNew:hover:not(:disabled),
    html body #btnEdit:hover:not(:disabled),
    html body #btnSave:hover:not(:disabled),
    html body #btnPrint:hover:not(:disabled),
    html body .btn-add-pax-custom:hover:not(:disabled),
    html body #btnAddPax:hover:not(:disabled),
    html body #btnRefreshList:hover:not(:disabled),
    html body #btnFilterList:hover:not(:disabled),
    html body .btn-primary:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        text-decoration: none !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }
    html body .sap-btn:hover:not(:disabled) i,
    html body .sap-btn-blue:hover:not(:disabled) i,
    html body .sap-btn-primary:hover:not(:disabled) i,
    html body #btnNew:hover:not(:disabled) i,
    html body #btnEdit:hover:not(:disabled) i,
    html body #btnSave:hover:not(:disabled) i,
    html body #btnPrint:hover:not(:disabled) i,
    html body .btn-add-pax-custom:hover:not(:disabled) i,
    html body #btnAddPax:hover:not(:disabled) i,
    html body #btnRefreshList:hover:not(:disabled) i,
    html body #btnFilterList:hover:not(:disabled) i,
    html body .btn-primary:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* Disabled State */
    html body .sap-btn:disabled,
    html body .sap-btn-blue:disabled,
    html body .sap-btn-primary:disabled,
    html body #btnNew:disabled,
    html body #btnEdit:disabled,
    html body #btnSave:disabled,
    html body #btnPrint:disabled,
    html body .btn-add-pax-custom:disabled,
    html body #btnAddPax:disabled,
    html body .btn-primary:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    html body .sap-btn:disabled i,
    html body .sap-btn-blue:disabled i,
    html body .sap-btn-primary:disabled i,
    html body #btnNew:disabled i,
    html body #btnEdit:disabled i,
    html body #btnSave:disabled i,
    html body #btnPrint:disabled i,
    html body .btn-add-pax-custom:disabled i,
    html body #btnAddPax:disabled i,
    html body .btn-primary:disabled i {
        color: #94a3b8 !important;
    }

    /* Danger Actions (Delete / Close): Solid Crimson, Hollow Crimson on Hover */
    html body .sap-btn-danger,
    html body #btnDelete {
        background-color: #dc2626 !important;
        border: 1.5px solid #dc2626 !important;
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
    html body .sap-btn-danger i,
    html body #btnDelete i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }
    html body .sap-btn-danger:hover:not(:disabled),
    html body #btnDelete:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #dc2626 !important;
        color: #dc2626 !important;
        box-shadow: 0 0 10px rgba(220, 38, 38, 0.35) !important;
    }
    html body .sap-btn-danger:hover:not(:disabled) i,
    html body #btnDelete:hover:not(:disabled) i {
        color: #dc2626 !important;
    }

    /* Green Setup Actions: Solid Forest Green, Hollow on Hover */
    html body .sap-btn-success {
        background-color: #15803d !important;
        border: 1.5px solid #15803d !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer !important;
    }
    html body #btnSetupHandoutsQuiz {
        background-color: #15803d !important;
        border: 1.5px solid #15803d !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        height: 100% !important;
        min-height: 56px !important;
        line-height: 1.25 !important;
        padding: 6px 12px !important;
        text-align: center !important;
        white-space: normal !important;
        transition: all 0.2s ease-in-out !important;
        cursor: pointer !important;
    }
    html body .sap-btn-success i,
    html body #btnSetupHandoutsQuiz i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }
    html body .sap-btn-success:hover:not(:disabled),
    html body #btnSetupHandoutsQuiz:hover:not(:disabled) {
        background-color: #ffffff !important;
        border-color: #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(21, 128, 61, 0.35) !important;
    }
    html body .sap-btn-success:hover:not(:disabled) i,
    html body #btnSetupHandoutsQuiz:hover:not(:disabled) i {
        color: #15803d !important;
    }
    html body .sap-btn-success:disabled,
    html body #btnSetupHandoutsQuiz:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    html body .sap-btn-success:disabled i,
    html body #btnSetupHandoutsQuiz:disabled i {
        color: #94a3b8 !important;
    }
    
    .sap-card {
        background-color: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03) !important;
        border-radius: 4px !important;
        margin-bottom: 8px;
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
        color: #1e293b !important; /* High contrast dark slate instead of grey */
        font-size: 10px !important;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .sap-input {
        background-color: #ffffff !important;
        border: 1.5px solid #94a3b8 !important; /* Crisp dark border instead of light grey */
        color: #000000 !important;
        font-weight: 600 !important;
        border-radius: 6px !important;
        font-size: 12px !important;
        height: 30px !important;
        padding: 4px 10px !important;
        width: 100%;
        transition: all 0.2s ease-in-out;
    }
    
    .sap-input:focus {
        border-color: #ea580c !important;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.15) !important;
        outline: none;
    }
    
    .sap-input-readonly {
        background-color: #f8fafc !important; /* Clean light slate background */
        border: 1.5px solid #94a3b8 !important; /* Crisp dark border */
        color: #0f172a !important; /* Very high contrast values */
        font-weight: 700 !important; /* Bold value */
        cursor: not-allowed !important;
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
    .sap-table tbody tr {
        transition: all 0.15s ease-in-out !important;
    }
    .sap-table tbody tr:hover {
        background-color: rgba(220, 38, 38, 0.06) !important;
        box-shadow: inset 4px 0 0 #dc2626 !important;
        color: #991b1b !important;
    }

    .badge-vb6 {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 20px;
        width: 100px !important; /* Uniform length */
        padding: 2px 8px;
        border-radius: 3px !important; /* Cornered square style */
        font-size: 9.5px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        white-space: nowrap;
        border: 1.5px solid transparent;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }
    html[data-theme] .badge-open { 
        background: #2e7d32 !important; /* Forest Green */
        color: #ffffff !important; 
        border-color: #1b5e20 !important; 
    }
    html[data-theme] .badge-full { 
        background: #c62828 !important; /* Red */
        color: #ffffff !important; 
        border-color: #b71c1c !important; 
    }
    html[data-theme] .badge-self { 
        background: #eff6ff !important; 
        color: #004085 !important; 
        border-color: #bfdbfe !important; 
    }
    html[data-theme] .badge-other {
        background: #fef3c7 !important;
        color: #92400e !important;
        border-color: #fde68a !important;
    }
    
    .session-list-item {
        border: 1px solid #cbd5e1 !important;
        border-left: 4px solid transparent !important;
        border-radius: 4px !important;
        margin-bottom: 5px !important;
        background-color: #ffffff !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        padding: 6px 9px !important;
        display: block !important;
        width: 100% !important;
        text-decoration: none !important;
    }
    .session-list-item:hover:not(.active) {
        background-color: #ffffff !important;
        border-color: #ef4444 !important;
        border-left-color: #dc2626 !important;
        transform: translateY(-2px);
        box-shadow: 0 0 18px rgba(239, 68, 68, 0.55), 0 4px 12px rgba(239, 68, 68, 0.25) !important;
        cursor: pointer;
        z-index: 5;
        position: relative;
    }
    .session-list-item[data-status="YES"] {
        border-left-color: #22c55e !important; /* Open/Yes is Green */
    }
    .session-list-item[data-status="NO"] {
        border-left-color: #ef4444 !important; /* Closed/No is Red */
    }
    .session-list-item.active,
    .list-group-item.session-list-item.active {
        background: linear-gradient(135deg, #004085 0%, #002752 100%) !important; /* Deep Navy active background */
        border: 1.5px solid #004085 !important;
        border-left: 5px solid #38bdf8 !important;
        box-shadow: 0 4px 14px rgba(0, 64, 133, 0.45) !important;
        color: #ffffff !important;
    }
    .session-list-item.active,
    .session-list-item.active * {
        color: #e2e8f0;
    }

    /* Badges on Inactive Session Cards: Crisp Solid Darker Blue Badge with White Text */
    .session-list-item:not(.active) .badge-primary {
        background-color: #004085 !important;
        border: 1px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
    }
    .session-list-item:not(.active) .badge-info {
        background-color: #004085 !important;
        border: 1px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
    }
    .session-list-item:not(.active) strong.text-primary {
        color: #004085 !important;
        font-weight: 800 !important;
    }

    /* Badges on Active Session Cards: Crisp High-Contrast Pure White Badges with Dark Navy Text to prevent washout */
    .session-list-item.active .badge-primary,
    .session-list-item.active .badge-info {
        background-color: #ffffff !important;
        color: #004085 !important;
        border: 1.5px solid #ffffff !important;
        font-weight: 900 !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4) !important;
    }

    .session-list-item.active strong.text-primary,
    .session-list-item.active .text-primary,
    .session-list-item.active .text-monospace {
        color: #38bdf8 !important; /* Bright Electric Cyan for TRS / Pax */
        font-weight: 800 !important;
    }
    .session-list-item.active .text-dark,
    .session-list-item.active span.text-dark,
    .session-list-item.active strong.text-dark,
    .session-list-item.active p.text-dark,
    .session-list-item.active div.text-dark {
        color: #ffffff !important;
        font-weight: 700 !important;
    }
    .session-list-item.active small.text-muted,
    .session-list-item.active span.text-muted,
    .session-list-item.active div.text-muted,
    .session-list-item.active p.text-muted,
    .session-list-item.active .text-muted,
    .session-list-item.active div,
    .session-list-item.active div span {
        color: #cbd5e1 !important; /* Crisp Soft Slate-White */
    }
    .session-list-item.active strong.text-danger,
    .session-list-item.active span.text-danger,
    .session-list-item.active .text-danger {
        color: #fca5a5 !important; /* High-contrast Bright Coral */
        font-weight: 800 !important;
    }
    .session-list-item.active strong.text-success,
    .session-list-item.active span.text-success,
    .session-list-item.active .text-success {
        color: #86efac !important; /* High-contrast Bright Emerald */
        font-weight: 800 !important;
    }
    .session-list-item.active strong.text-warning,
    .session-list-item.active span.text-warning,
    .session-list-item.active .text-warning {
        color: #fde047 !important; /* Bright Gold / Yellow for OJT No */
        font-weight: 700 !important;
    }
    .session-list-item.active strong:not(.text-primary):not(.text-warning):not(.text-danger):not(.text-success) {
        color: #ffffff !important;
    }
    .session-list-item.active i,
    .session-list-item.active .bi {
        color: #ffffff !important;
    }
    .session-list-item.active .border-top {
        border-color: rgba(255, 255, 255, 0.15) !important;
    }

    /* Widened form input max-widths to optimize wide column spaces */
    .w-xs { max-width: 140px !important; }
    .w-sm { max-width: 200px !important; }
    .w-md { max-width: 320px !important; }
    .w-lg { max-width: 480px !important; }

    /* Seamless Unified Search Capsule for OJT Code / Topic */
    #groupOjtSearch,
    .input-group:has(#OJTNo) {
        display: flex !important;
        align-items: stretch !important;
        width: 100% !important;
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 4px !important;
        background-color: #f8fafc !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out, background-color 0.15s ease-in-out !important;
    }
    #groupOjtSearch:has(#OJTNo:not([readonly])) {
        background-color: #ffffff !important;
    }
    #groupOjtSearch:focus-within {
        border-color: #004085 !important;
        background-color: #ffffff !important;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.15) !important;
    }
    #groupOjtSearch #OJTNo,
    .input-group:has(#OJTNo) #OJTNo {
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
    #groupOjtSearch #OJTNo.sap-input-readonly {
        background: transparent !important;
        border: none !important;
        cursor: not-allowed !important;
    }
    #groupOjtSearch #btnSearchOJT,
    #groupOjtSearch .input-group-append .btn,
    .input-group:has(#OJTNo) .input-group-append .btn {
        height: 100% !important;
        min-height: 100% !important;
        max-height: 100% !important;
        width: 32px !important;
        min-width: 32px !important;
        flex: 0 0 32px !important;
        border: none !important;
        border-left: 1.5px solid #94a3b8 !important;
        border-radius: 0 !important;
        background-color: #004085 !important;
        color: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        box-sizing: border-box !important;
        cursor: pointer !important;
        transition: background-color 0.15s ease-in-out, opacity 0.15s ease-in-out !important;
    }
    #groupOjtSearch:focus-within #btnSearchOJT {
        border-left-color: #004085 !important;
    }
    #groupOjtSearch #btnSearchOJT:hover:not(:disabled) {
        background-color: #0284c7 !important;
        color: #ffffff !important;
    }
    #groupOjtSearch #btnSearchOJT:disabled {
        opacity: 0.65 !important;
        cursor: not-allowed !important;
    }
    #groupOjtSearch #btnSearchOJT i {
        font-size: 13px !important;
        line-height: 1 !important;
    }

    /* Seamless Unified Search Capsule for Session Listing Filter */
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
    #groupFilterSearch #btnFilterList i {
        font-size: 12px !important;
        line-height: 1 !important;
    }

    /* High Visibility Yellow Input for EmpNo */
    .input-pure-yellow {
        background-color: #fef08a !important;
        color: #000000 !important;
        border: 1.5px solid #ca8a04 !important;
    }
    .input-pure-yellow:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.2) !important;
    }

    /* Live Employee Search Dropdown (Matches HG02) */
    .emp-autocomplete-dropdown {
        position: absolute;
        top: calc(100% + 2px);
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
    .emp-autocomplete-item {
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
    .emp-autocomplete-item.active {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }
    .emp-autocomplete-item:last-child {
        border-bottom: none;
    }

    /* Kotak carian OJT/TRS/Title merangkumi 100% lebar kolum dengan ketinggian seragam bersama butang Filter */
    #filterOjtRow {
        width: 100% !important;
    }
    #filterOjtRow .input-group {
        display: flex !important;
        align-items: stretch !important;
        width: 100% !important;
        max-width: 100% !important;
        height: 26px !important;
    }
    #filterOjtRow .input-group #filterOjtNo {
        flex: 1 1 auto !important;
        width: auto !important;
        height: 26px !important;
        line-height: 22px !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border: 1.5px solid #004085 !important;
        border-right: none !important;
        box-sizing: border-box !important;
        padding: 2px 8px !important;
        font-size: 10.5px !important;
        background-color: #ffffff !important;
        color: #0f172a !important;
    }
    #filterOjtRow .input-group #filterOjtNo:focus {
        outline: none !important;
        border-color: #004085 !important;
        box-shadow: inset 0 0 0 1px #004085 !important;
    }
    #filterOjtRow .input-group .input-group-append {
        margin-left: 0 !important;
        display: flex !important;
        align-items: stretch !important;
    }
    #filterOjtRow .input-group .input-group-append .btn {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-radius: 0 4px 4px 0 !important;
        height: 26px !important;
        line-height: 22px !important;
        box-sizing: border-box !important;
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        padding: 0 12px !important;
        border: 1.5px solid #004085 !important;
        background: #004085 !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        transition: all 0.2s ease-in-out !important;
    }
    #filterOjtRow .input-group .input-group-append .btn:hover {
        background-color: #ffffff !important;
        color: #004085 !important;
        border: 1.5px solid #004085 !important;
        box-shadow: 0 0 6px rgba(0, 64, 133, 0.3) !important;
    }
    #filterOjtRow .input-group .input-group-append .btn i {
        font-size: 11px !important;
        line-height: 1 !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }

    /* Highlight Session No & Topic No with thick navy blue border */
    #TRS, #TopicNo {
        border: 2pt solid #004085 !important;
        font-weight: 800 !important;
    }

    /* Selaraskan ketinggian dan gaya hover untuk butang REFRESH mengikut standard sistem */
    #btnRefreshList {
        height: 100% !important;
        min-height: 50px !important;
        transition: all 0.2s ease-in-out !important;
    }
    #btnRefreshList:hover {
        background-color: transparent !important;
        color: #004085 !important;
        border: 1.5px solid #004085 !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.3) !important;
    }

    /* Type Badge legibility on hover state */
    .session-list-item:hover:not(.active) .badge-info,
    .session-list-item:hover:not(.active) .badge-primary {
        background-color: #004085 !important;
        color: #ffffff !important;
        border-color: #004085 !important;
    }

    /* External Badge styling: High readability Amber / Gold */
    .badge-external,
    .badge-warning.text-dark,
    .session-list-item .badge-warning {
        background-color: #fef08a !important; /* Crisp Amber Gold */
        color: #854d0e !important; /* High contrast dark amber text */
        border: 1px solid #eab308 !important;
        font-weight: 900 !important;
        text-shadow: none !important;
    }
    .session-list-item.active .badge-external,
    .session-list-item.active .badge-warning {
        background-color: #ffffff !important;
        color: #854d0e !important;
        border: 1.5px solid #ffffff !important;
        font-weight: 900 !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4) !important;
    }
    .session-list-item:hover:not(.active) .badge-warning {
        background-color: #fef08a !important;
        color: #854d0e !important;
        border-color: #eab308 !important;
    }

    /* Lencana TRS: Kuning terang dengan teks Hitam pekat bagi menyerlahkan visual senarai (Mix-Comment) */
    .badge-trs {
        background-color: #facc15 !important; /* Kuning terang berimpak tinggi */
        color: #000000 !important;
        font-weight: 800 !important;
        border: 1px solid #ca8a04 !important;
        font-family: monospace !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 11px !important;
        letter-spacing: 0.3px !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
    }
    .session-list-item.active .badge-trs,
    .session-list-item.active .badge-trs * {
        background-color: #facc15 !important;
        color: #000000 !important;
        border: 1.5px solid #854d0e !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25) !important;
    }

    /* TR Topic Number beside TRS Badge: Red text */
    .tr-topic-no {
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-family: monospace !important;
        font-size: 11px !important;
        letter-spacing: 0.3px !important;
        white-space: nowrap !important;
    }
    .session-list-item.active .tr-topic-no {
        color: #fca5a5 !important; /* High contrast coral-red on active dark navy card */
    }

    /* External Badge: Skyblue with black text */
    .badge-type-external {
        background-color: #87ceeb !important;
        color: #000000 !important;
        border: 1px solid #38bdf8 !important;
        font-weight: 800 !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 9.5px !important; /* +1 from 8.5px */
        letter-spacing: 0.3px !important;
    }
    .session-list-item.active .badge-type-external,
    .session-list-item.active .badge-type-external * {
        background-color: #87ceeb !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25) !important;
    }

    /* TEE Badge: Vibrant Violet/Indigo with White text */
    .badge-type-tee {
        background-color: #6366f1 !important;
        color: #ffffff !important;
        border: 1px solid #4f46e5 !important;
        font-weight: 800 !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 9.5px !important;
        letter-spacing: 0.3px !important;
    }
    .session-list-item.active .badge-type-tee,
    .session-list-item.active .badge-type-tee * {
        background-color: #6366f1 !important;
        color: #ffffff !important;
        border: 1px solid #ffffff !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25) !important;
    }

    /* In-House with Ext. Trainer Badge: Indigo / Royal Violet with White text */
    .badge-type-inhouse-ext {
        background-color: #4338ca !important;
        color: #ffffff !important;
        border: 1px solid #3730a3 !important;
        font-weight: 800 !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 9px !important;
        letter-spacing: 0.2px !important;
    }
    .session-list-item.active .badge-type-inhouse-ext,
    .session-list-item.active .badge-type-inhouse-ext * {
        background-color: #4338ca !important;
        color: #ffffff !important;
        border: 1px solid #ffffff !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25) !important;
    }

    /* TEE Status Badges (High Contrast: DarkGreen for YES, Black for NO) */
    .badge-tee-yes {
        background-color: #14532d !important; /* Dark Green */
        color: #ffffff !important;
        border: 1px solid #166534 !important;
        font-weight: 800 !important;
        padding: 1.5px 5px !important;
        border-radius: 2px !important;
        font-size: 9.5px !important;
        letter-spacing: 0.2px !important;
    }
    .badge-tee-no {
        background-color: #000000 !important; /* Black */
        color: #ffffff !important;
        border: 1px solid #333333 !important;
        font-weight: 800 !important;
        padding: 1.5px 5px !important;
        border-radius: 2px !important;
        font-size: 9.5px !important;
        letter-spacing: 0.2px !important;
    }
    .session-list-item.active .badge-tee-yes {
        background-color: #14532d !important;
        color: #ffffff !important;
        border: 1px solid #86efac !important;
    }
    .session-list-item.active .badge-tee-no {
        background-color: #000000 !important;
        color: #ffffff !important;
        border: 1px solid #666666 !important;
    }

    /* Internal Badge */
    .badge-type-internal {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        border: 1px solid #0369a1 !important;
        font-weight: 700 !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 9.5px !important; /* +1 from 8.5px */
    }

    /* OJT Badge */
    .badge-type-ojt {
        background-color: #004085 !important;
        color: #ffffff !important;
        border: 1px solid #002d5f !important;
        font-weight: 700 !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 9.5px !important; /* +1 from 8.5px */
    }

    /* 3-Column Equal Full-Height Viewport Layout (HG05 Standard) */
    .ht05-row {
        height: calc(var(--aintims-vh, 100vh) - 195px) !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-bottom: 8px !important;
    }
    
    .ht05-col {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        min-width: 0 !important;
    }
    
    .ht05-col .sap-card {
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

    .ht05-col .sap-card-header {
        width: 100% !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
    }
    
    .ht05-col .sap-card > .card-body {
        flex: 1 1 auto !important;
        display: flex !important;
        flex-direction: column !important;
        overflow-y: auto !important;
        min-height: 0 !important;
    }

    #colListingCard > .card-body {
        overflow: hidden !important;
    }

    #sessionFilterArea {
        flex: 0 0 auto !important;
        flex-shrink: 0 !important;
    }

    .ht05-list-wrapper {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        min-height: 0 !important;
    }

    .btn-add-pax-custom {
        background-color: #ffffff !important;
        border: 2px solid #004085 !important;
        color: #004085 !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
        height: 34px !important;
        width: 50% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        text-transform: uppercase !important;
    }
    .btn-add-pax-custom:hover:not(:disabled) {
        background-color: #004085 !important;
        color: #ffffff !important;
        text-decoration: none !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.4) !important;
    }
    .btn-add-pax-custom:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed !important;
    }

    /* Roster Table Headers & empty row text contrast */
    .sap-table th {
        background: #0f172a !important; /* Darker black header */
        font-weight: 800 !important;
        padding: 3px 6px !important; /* Tighter padding */
        line-height: 1.15 !important; /* Reduced line-height */
    }
    .sap-table td {
        color: #000000 !important; /* High contrast text in rows */
        font-weight: 600 !important;
        padding: 3px 6px !important; /* Tighter padding */
        line-height: 1.15 !important; /* Reduced line-height */
        vertical-align: middle !important;
    }
    
    /* Session List Item text contrast adjustments */
    .session-list-item:not(.active) .text-dark {
        color: #000000 !important;
        font-weight: 800 !important; /* Thicker session title */
    }
    .session-list-item:not(.active) .text-muted {
        color: #475569 !important; /* Darker sub-details */
    }
    .session-list-item:not(.active) strong.text-primary {
        color: #004085 !important; /* Standard Darker Blue */
        font-weight: 800 !important;
    }
    
    /* Improve readability of OJT number in list items */
    .session-list-item strong.text-warning {
        color: #c2410c !important; /* Highly readable dark orange on white background */
    }
    .session-list-item.active strong.text-warning {
        color: #ff9f43 !important; /* High contrast vibrant orange on dark active background */
    }

    /* Summary Card contrast adjustments */
    .ht05-upper-summary .card-body .sap-summary-card {
        border: 1.5px solid #cbd5e1;
        background-color: var(--bg-card);
        width: 100%;
        max-width: 225px; /* Reduced width by 1/4 from 300px */
        flex: 0 0 70px; /* Decreased height by 20% to avoid stretch */
        height: 70px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 6px 10px; /* Compact padding for labels & values */
        border-radius: 8px;
        margin-bottom: 0;
        
        /* Smooth transition for hover/active states */
        transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
    }
    
    /* Staggered organic breathing animations with custom shadows */
    .ht05-upper-summary .card-body .sap-summary-card:nth-child(1) {
        border-color: #004085;
        box-shadow: 0 6px 12px rgba(0, 64, 133, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        animation: cardPulseBlue 4s ease-in-out infinite;
    }
    .ht05-upper-summary .card-body .sap-summary-card:nth-child(2) {
        border-color: #06b6d4;
        box-shadow: 0 6px 12px rgba(6, 182, 212, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        animation: cardPulseCyan 4s ease-in-out infinite;
        animation-delay: 1.3s;
    }
    .ht05-upper-summary .card-body .sap-summary-card:nth-child(3) {
        border-color: #16a34a;
        box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        animation: cardPulseGreen 4s ease-in-out infinite;
        animation-delay: 2.6s;
    }

    @keyframes cardPulseBlue {
        0% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(0, 64, 133, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        50% {
            transform: scale(1.04);
            box-shadow: 0 12px 24px rgba(0, 64, 133, 0.28), 0 0 12px rgba(0, 64, 133, 0.35);
            border-color: #004085;
        }
        100% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(0, 64, 133, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
    }

    @keyframes cardPulseCyan {
        0% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(6, 182, 212, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        50% {
            transform: scale(1.04);
            box-shadow: 0 12px 24px rgba(6, 182, 212, 0.28), 0 0 12px rgba(6, 182, 212, 0.35);
            border-color: #06b6d4;
        }
        100% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(6, 182, 212, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
    }

    @keyframes cardPulseGreen {
        0% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        50% {
            transform: scale(1.04);
            box-shadow: 0 12px 24px rgba(22, 163, 74, 0.28), 0 0 12px rgba(22, 163, 74, 0.35);
            border-color: #16a34a;
        }
        100% {
            transform: scale(1);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15), 0 2px 4px rgba(0, 0, 0, 0.05);
        }
    }

    .ht05-upper-summary .text-muted {
        color: #1e293b !important; /* Dark slate label for summary card */
        font-weight: 800 !important;
        font-size: 9.5px !important; /* Clear small label size */
        letter-spacing: 0.1px !important;
        text-align: center !important;
    }
    .ht05-upper-summary #lblTarget, 
    .ht05-upper-summary #lblRegistered, 
    .ht05-upper-summary #lblActual {
        font-weight: 900 !important; /* Thick counter values */
        font-size: 20px !important; /* Readable size to fit small squares */
        margin-top: 2px !important;
    }

    /* Free Scroll Listview Footer Standard (Matches HG01/HG02/HG03 Executive Light) */
    .hg05-card-footer {
        flex: 0 0 auto !important;
        height: 38px !important;
        min-height: 38px !important;
        background-color: #f8fafc !important;
        border-top: 1.5px solid #cbd5e1 !important;
        padding: 4px 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        font-size: 11px !important;
        box-sizing: border-box !important;
    }

    /* Sticky table header so header stays visible on free scroll */
    #rosterTable thead th {
        position: sticky !important;
        top: 0 !important;
        z-index: 5 !important;
        background-color: #0f172a !important;
        color: #ffffff !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15) !important;
    }

    /* HG05 Right Area Grid & Row Flex Rules */
    .ht05-row > [data-listing-content] {
        flex: 0 0 73% !important;
        max-width: 73% !important;
        height: 100% !important;
        overflow: hidden !important;
    }
    #hg05TopCardsRow {
        flex: 0 0 485px !important;
        height: 485px !important;
        max-height: 485px !important;
        overflow: hidden !important;
    }
    #colSessionSetup,
    #addParticipantSection {
        height: 100% !important;
        max-height: 485px !important;
        overflow: hidden !important;
    }
    #colSessionSetup .card-body {
        padding: 5px 10px 6px 10px !important;
        overflow: hidden !important;
    }
    #trainingSummaryRow .border {
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05) !important;
    }
    #addParticipantSection .card-body {
        overflow: hidden !important;
    }
    #hg05BottomRosterRow {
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
    #colRosterDetails .card-body {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
    }
    #colRosterDetails .ht05-list-wrapper {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        height: 100% !important;
    }
    #staffHistTable thead th {
        position: sticky !important;
        top: 0 !important;
        z-index: 3 !important;
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }
    #staffHistContainer {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    #staffHistTable {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0 !important;
    }
    #staffHistTable td {
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }
    #staffHistTable th {
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }
    #staffHistTableScroll {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        min-height: 0 !important;
        height: 100% !important;
        width: 100% !important;
        max-width: 100% !important;
    }
</style>
