<style>
    /* Theme color system - Aero Slate Frosted Glass matching Dashboard */
    body { 
        background: url('{{ asset('AIN_BG_NEW.png') }}?v={{ time() }}') no-repeat center center fixed !important; 
        background-size: cover !important;
        color: #0f172a !important; 
        overflow-y: auto !important; 
        min-height: 100vh;
    }
    
    .fixed-nav-padding {
        padding-top: 68px !important; /* Proper navbar clearance */
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .sap-container {
        padding-top: 0 !important;
        padding-left: 0px !important;
        padding-right: 0px !important;
        margin-bottom: 30px;
    }
    
    /* Action toolbar styling */
    .sap-btn-group { display: flex; gap: 6px; }
    
    .sap-btn {
        background-color: rgba(255, 255, 255, 0.9);
        border: 1px solid #004085;
        color: #004085;
        font-weight: 600;
        font-size: 11.5px;
        padding: 4px 14px;
        border-radius: 4px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase !important;
        height: 28px !important;
        line-height: 1 !important;
        cursor: pointer;
    }
    
    .sap-btn:hover:not(:disabled) {
        background-color: #004085;
        color: #ffffff;
        text-decoration: none;
    }
    
    .sap-btn:disabled {
        border-color: #cbd5e1 !important;
        color: #94a3b8 !important;
        background-color: rgba(248, 250, 252, 0.7) !important;
        cursor: not-allowed;
    }
    
    .sap-btn-primary { 
        background-color: #004085; 
        color: #ffffff; 
        border-color: #004085; 
    }
    .sap-btn-primary:hover:not(:disabled) { 
        background-color: #002752; 
        color: #ffffff; 
    }
    .sap-btn-danger { 
        border-color: #dc2626; 
        color: #dc2626; 
    }
    .sap-btn-danger:hover:not(:disabled) { 
        background-color: #dc2626; 
        color: #ffffff; 
    }
    
    /* Card designs - Frosted Glass matching Dashboard */
    .sap-card {
        background: rgba(255, 255, 255, 0.78) !important; 
        backdrop-filter: blur(8px) saturate(160%);
        -webkit-backdrop-filter: blur(8px) saturate(160%);
        border: 1.5px solid rgba(255, 255, 255, 0.65) !important;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.22) !important;
        border-radius: 8px !important;
        margin-bottom: 12px;
        transition: border-color 0.2s ease;
    }
    
    .sap-card:hover {
        border-color: #94a3b8 !important;
    }

    .row-tight > [class*="col-"] {
        padding-left: 6px !important;
        padding-right: 6px !important;
    }
    .row-tight {
        margin-left: -6px !important;
        margin-right: -6px !important;
    }
    
    .sap-card-header {
        height: 38px !important;
        min-height: 38px !important;
        padding: 6px 12px !important;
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
        color: #0f172a !important;
        font-size: 10.5px !important;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    /* Form inputs */
    .sap-input {
        background-color: #ffffff !important; 
        border: 1.5px solid #cbd5e1 !important;
        color: #0f172a !important;
        border-radius: 6px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        height: 30px !important;
        padding: 4px 10px !important;
        width: 100%;
        transition: all 0.2s ease-in-out;
    }
    
    .sap-input:focus:not(:disabled):not([readonly]) {
        border-color: #ea580c !important; 
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.15) !important;
        outline: none;
    }
    
    .sap-input-readonly {
        background-color: #f1f5f9 !important;
        border: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        cursor: not-allowed !important;
    }
    
    /* Tables */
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
    .sap-table tbody tr:hover {
        background-color: #f8fafc !important;
    }
    
    /* Session List (HG06 Format & Styling Standard) */
    .session-list-item {
        border: 1px solid #cbd5e1 !important;
        border-left: 4px solid #22c55e !important;
        border-radius: 6px !important;
        margin-bottom: 8px !important;
        background-color: #ffffff !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        padding: 8px 10px !important;
        position: relative;
    }
    .session-list-item[data-full="1"] {
        border-left-color: #ef4444 !important; /* Full is Red */
    }
    .session-list-item[data-status="CLOSED"],
    .session-list-item[data-status="CANCEL"],
    .session-list-item[data-status="CANCELLED"],
    .session-list-item[data-status="NO"] {
        border-left-color: #dc2626 !important; /* Closed/Cancelled is Red */
    }
    .session-list-item[data-status="POSTPONED"] {
        border-left-color: #ea580c !important; /* Postponed is Orange */
    }
    .session-list-item[data-status="OPEN"],
    .session-list-item[data-status="CONFIRMED"],
    .session-list-item[data-status="YES"] {
        border-left-color: #22c55e !important; /* Open is Green */
    }
    .session-list-item:hover:not(.active) {
        background-color: #ffffff !important;
        border-color: #ef4444 !important;
        border-left-color: #dc2626 !important;
        transform: translateY(-2px);
        box-shadow: 0 0 16px rgba(239, 68, 68, 0.5), 0 4px 10px rgba(239, 68, 68, 0.2) !important;
        cursor: pointer;
        z-index: 5;
    }
    .session-list-item.active,
    .list-group-item.session-list-item.active {
        background: linear-gradient(135deg, #004085 0%, #002752 100%) !important; /* Deep Navy active background */
        border: 1.5px solid #004085 !important;
        border-left: 5px solid #004085 !important;
        box-shadow: 0 4px 14px rgba(0, 64, 133, 0.45) !important;
        color: #ffffff !important;
    }
    .session-list-item.active,
    .session-list-item.active * {
        color: #e2e8f0;
    }
    .session-list-item.active strong.text-primary,
    .session-list-item.active .text-primary,
    .session-list-item.active .text-monospace {
        color: #38bdf8 !important; /* Bright Electric Cyan for TRS */
        font-weight: 800 !important;
    }
    .session-list-item.active span.text-dark,
    .session-list-item.active strong.text-dark,
    .session-list-item.active .text-dark,
    .session-list-item.active p.text-dark {
        color: #ffffff !important;
        font-weight: 700 !important;
    }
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
        color: #93c5fd !important;
    }
    .session-list-item.active .border-top {
        border-color: rgba(255, 255, 255, 0.15) !important;
    }

    /* Training Title & Metadata (HG05 / HG07 Standard) */
    .session-list-item .training-title {
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11.5px !important;
        line-height: 1.35 !important;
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
        font-size: 11px !important;
        letter-spacing: 0.3px !important;
        white-space: nowrap !important;
    }
    .session-list-item.active .tr-topic-no {
        color: #fca5a5 !important;
    }

    .badge-open { background: #16a34a !important; color: #ffffff !important; border-color: #15803d !important; }
    .badge-full { background: #dc2626 !important; color: #ffffff !important; border-color: #b91c1c !important; }
    .badge-closed { background: #15803d !important; color: #ffffff !important; border-color: #14532d !important; }
    .badge-confirmed { background: #0284c7 !important; color: #ffffff !important; border-color: #0369a1 !important; }
    .badge-inprogress { background: #004085 !important; color: #ffffff !important; border-color: #004085 !important; }
    .badge-postponed { background: #ea580c !important; color: #ffffff !important; border-color: #c2410c !important; }
    .badge-cancelled { background: #dc2626 !important; color: #ffffff !important; border-color: #b91c1c !important; }
    .badge-self { background: #ea580c !important; color: #ffffff !important; border-color: #c2410c !important; }

    .badge-vb6 {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 18px;
        padding: 2px 8px;
        border-radius: 3px !important; /* Cornered square style */
        font-size: 9px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        white-space: nowrap;
        border: 1.5px solid transparent;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }

    /* 3 Main Cards Screen Height Balance */
    .ht07-main-row {
        height: calc(var(--aintims-vh, 100vh) - 175px) !important;
        display: flex !important;
        align-items: stretch !important;
    }
    .ht07-main-row > [class*="col-"] {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
    }
    .ht07-main-row > [class*="col-"] > .sap-card {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin-bottom: 0 !important;
    }
    .ht07-main-row > [class*="col-"] > .sap-card > .card-body {
        flex-grow: 1 !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    .ht07-list-wrapper {
        flex-grow: 1 !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow-y: auto !important;
    }
    .roster-list-wrapper {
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

    /* Access Level Yellow Badge */
    .level-badge {
        background-color: #eab308 !important;
        color: #000000 !important;
        font-weight: 900 !important;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 11px;
    }

    /* Seamless Search Input-Groups */
    .input-group:has(#Trainer) {
        display: flex !important;
        align-items: stretch !important;
        height: 30px !important;
    }
    .input-group:has(#Trainer) #Trainer {
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border-right: none !important;
        height: 30px !important;
    }
    .input-group:has(#Trainer) .input-group-append {
        margin-left: 0 !important;
        display: flex !important;
    }
    .input-group:has(#Trainer) .input-group-append .btn,
    .input-group:has(#Trainer) .input-group-append button {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        height: 30px !important;
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 10px !important;
    }

    /* ═══ Got It Button (Quick Guide) & Filter Button (Sessions): Match NEW Button Standard ═══ */
    html body #btnDismissTips {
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
        font-size: 10px !important;
        height: 24px !important;
        min-height: 24px !important;
        line-height: 1 !important;
        padding: 0 12px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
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
    }

    html body #btnDismissTips::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

    html body #btnDismissTips:hover:not(:disabled) {
        background: transparent !important;
        color: #004085 !important;
        border: 1.5px solid #004085 !important;
        text-shadow: none !important;
        box-shadow:
            0 0 14px rgba(0, 64, 133, 0.45),
            inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        transform: translateY(-1px) !important;
    }

    html body #btnDismissTips:hover:not(:disabled) i {
        color: #004085 !important;
    }

    html body #btnFilterSessions,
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

    html body #btnFilterSessions::before,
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

    html body #btnFilterSessions i,
    html body .btn-hg07-filter i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }

    html body #btnFilterSessions:hover:not(:disabled),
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

    html body #btnFilterSessions:hover:not(:disabled) i,
    html body .btn-hg07-filter:hover:not(:disabled) i {
        color: #004085 !important;
    }

    /* ═════════════════════════════════════════════════════════════════
       PAX SUMMARY STATS: EXECUTIVE GRADIENT THEME (HG07)
    ═════════════════════════════════════════════════════════════════ */
    .pax-summary-container {
        background: linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%);
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 6px;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.9), 0 2px 5px rgba(15, 23, 42, 0.05);
    }

    .pax-summary-row {
        margin-left: -4px;
        margin-right: -4px;
    }

    .pax-summary-col {
        padding-left: 4px;
        padding-right: 4px;
    }

    .pax-stat-card {
        border-radius: 6px;
        padding: 7px 9px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 72px;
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
        width: 17px;
        height: 17px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 9.5px;
        flex-shrink: 0;
    }

    .pax-stat-title {
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .pax-stat-val-wrap {
        display: flex;
        align-items: baseline;
        gap: 3px;
        margin: 2px 0;
    }

    .pax-stat-number {
        font-size: 19px;
        font-weight: 900;
        line-height: 1;
        letter-spacing: -0.5px;
    }

    .pax-stat-unit {
        font-size: 8.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
    }

    .pax-card-foot {
        font-size: 8px;
        font-weight: 700;
        padding-top: 2px;
        letter-spacing: 0.2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>
