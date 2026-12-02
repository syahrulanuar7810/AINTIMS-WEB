<style>
    /* High Contrast Titanium Metallic Dashboard for Level 03 */
    body {
        background: linear-gradient(135deg, #cbd5e1 0%, #94a3b8 50%, #64748b 100%) !important;
        color: #0f172a !important;
        overflow-x: hidden;
        min-height: 100vh;
    }

    /* Lock page height and disable page scroll */
    html, body {
        overflow: hidden !important;
        height: 100vh;
    }

    .sup-db-wrapper {
        background: transparent;
        height: calc(100vh - 65px) !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        padding: 0px 12px 6px 12px;
        margin-top: 3px;
        color: #0f172a;
        font-family: 'Roboto Condensed', 'Arial Narrow', Arial, sans-serif !important;
    }

    .layout-vertical .dashboard-hub-row {
        flex-grow: 1 !important;
        min-height: 0 !important;
    }

    .layout-vertical .dashboard-hub-content-col {
        flex-grow: 1 !important;
        min-height: 0 !important;
        display: flex !important;
        flex-direction: column !important;
    }

    .layout-vertical .tab-content {
        flex-grow: 1 !important;
        min-height: 0 !important;
        display: flex !important;
        flex-direction: column !important;
    }

    .layout-vertical .tab-pane {
        flex-grow: 1 !important;
        min-height: 0 !important;
        flex-direction: column !important;
    }

    .layout-vertical .tab-pane.active {
        display: flex !important;
    }

    .sup-db-wrapper input,
    .sup-db-wrapper select,
    .sup-db-wrapper textarea,
    .sup-db-wrapper button,
    .sup-db-wrapper table,
    .sup-db-wrapper div,
    .sup-db-wrapper span,
    .sup-db-wrapper td,
    .sup-db-wrapper th,
    .sup-db-wrapper a {
        font-family: 'Roboto Condensed', 'Arial Narrow', Arial, sans-serif !important;
    }

    /* Top Greeting Bar - Flush & Sleek Titanium Header */
    .sup-top-bar {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border: 1px solid #475569;
        border-radius: 8px;
        padding: 6px 14px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #f8fafc;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    }

    /* Column 1 User Profile Card — Titanium Card */
    .profile-card-col1 {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #94a3b8;
        border-radius: 8px;
        padding: 6px 12px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.8);
        position: relative;
    }

    .profile-card-col1::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #004085 0%, #002752 100%);
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    /* Micro Rounded Square KPI Cards in Column 2 — Titanium Silver Tiles */
    .square-kpi-card {
        border-radius: 8px;
        background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
        border: 1px solid #94a3b8;
        padding: 6px 8px;
        transition: all 0.2s ease-in-out;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        min-height: 56px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .square-kpi-card:hover {
        border-color: #ef4444;
        transform: translateY(-2px);
        box-shadow: 0 0 15px rgba(239, 68, 68, 0.35), 0 4px 8px rgba(0,0,0,0.1);
    }

    .kpi-title-micro {
        font-size: 10px !important;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: var(--text-muted, #64748b);
        font-weight: 700 !important;
        line-height: 1.1;
    }

    .kpi-value-micro {
        font-size: 10px !important;
        font-weight: 700 !important;
        color: #0f172a;
        line-height: 1.2;
        margin-top: 1px;
    }

    /* Master Hub Cards & Navigation Tabs — Titanium Panel & Tabs */
    .master-hub-card {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #94a3b8;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 20px !important;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }

    .nav-tabs-master {
        border-bottom: 2.5px solid #004085;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding-bottom: 8px;
    }

    .nav-tabs-master .nav-item {
        margin-bottom: 0;
    }

    .nav-tabs-master .nav-link {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        padding: 8px 14px !important;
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
        cursor: pointer;
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        line-height: 1.2 !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.95), 
            inset 0 -1px 1px rgba(0, 0, 0, 0.08), 
            0 4px 12px rgba(15, 23, 42, 0.08) !important;
        min-height: 60px !important;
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
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.6) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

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

    #btnToggleDashboardLayout {
        background-color: #fff5f5 !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.1) !important;
        transition: all 0.2s ease-in-out !important;
    }

    #btnToggleDashboardLayout i,
    #btnToggleDashboardLayout span {
        color: #dc2626 !important;
    }

    #btnToggleDashboardLayout:hover,
    #btnToggleDashboardLayout:focus {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: #475569 !important;
        box-shadow: none !important;
        transform: translateY(-1.5px);
    }

    #btnToggleDashboardLayout:hover i,
    #btnToggleDashboardLayout:hover span {
        color: #475569 !important;
    }

    .nav-tabs-master .nav-link.active,
    .nav-tabs-master .nav-link.active:hover,
    .nav-tabs-master .nav-link.active:focus {
        /* Office 2006 Obsidian Black Marble & Aero Glass Gradient (Replicated from Task Center) */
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
    .nav-tabs-master .nav-link.active .subtext-tab {
        color: #cbd5e1 !important;
    }

    /* --- Dashboard Layout Switcher Styles --- */
    .dashboard-hub-row {
        transition: all 0.3s ease;
    }
    
    /* Horizontal Layout */
    .layout-horizontal .dashboard-hub-row {
        display: block;
    }
    .layout-horizontal .dashboard-hub-nav-col {
        width: 100% !important;
        max-width: 100% !important;
        border-right: none !important;
        padding-right: 0 !important;
        margin-bottom: 12px;
    }
    .layout-horizontal .nav-tabs-master {
        flex-direction: row !important;
        border-bottom: 2px solid #cbd5e1 !important;
        padding-bottom: 8px !important;
        gap: 6px !important;
        display: flex !important;
        flex-wrap: wrap !important;
        width: 100% !important;
        align-items: stretch !important;
    }
    .layout-horizontal .nav-tabs-master .nav-item {
        flex: 1 1 0px !important;
        min-width: 230px !important;
        margin-bottom: 0 !important;
        display: flex !important;
    }
    .layout-horizontal .nav-tabs-master .nav-link {
        width: 100% !important;
        height: 100% !important;
        padding: 8px 14px !important;
        gap: 10px !important;
        display: flex !important;
        justify-content: flex-start !important;
    }
    .layout-horizontal .nav-tabs-master .nav-link .tab-text-container {
        text-align: left !important;
    }
    .layout-horizontal .nav-tabs-master .nav-link .badge {
        margin-left: auto !important;
        margin-right: 0 !important;
    }
    .layout-horizontal .dashboard-hub-content-col {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
    }

    /* Vertical Layout */
    .layout-vertical .dashboard-hub-row {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
    }
    .layout-vertical .dashboard-hub-nav-col {
        flex: 0 0 230px !important;
        width: 230px !important;
        max-width: 230px !important;
        border-right: 1.5px solid #cbd5e1 !important;
        padding-right: 12px !important;
    }
    .layout-vertical .nav-tabs-master {
        flex-direction: column !important;
        border-bottom: none !important;
        padding-bottom: 0 !important;
        gap: 8px !important;
        width: 100% !important;
        display: flex !important;
    }
    .layout-vertical .nav-tabs-master .nav-item {
        width: 100% !important;
        margin-bottom: 0 !important;
    }
    .layout-vertical .nav-tabs-master .nav-link {
        width: 100% !important;
        padding: 10px 14px !important;
        gap: 12px !important;
    }
    .layout-vertical .nav-tabs-master .nav-link .tab-text-container {
        text-align: left !important;
    }
    .layout-vertical .nav-tabs-master .nav-link .badge {
        margin-left: auto !important;
        margin-right: 0 !important;
    }
    .layout-vertical .dashboard-hub-content-col {
        flex: 1 1 0% !important;
        max-width: calc(100% - 230px) !important;
        padding-left: 15px !important;
    }

    /* Universal Tab Typography Harmonization — Bold both lines, same format */
    .nav-tabs-master .nav-link .font-weight-extrabold {
        font-size: 12px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        color: inherit !important;
    }
    .nav-tabs-master .nav-link .subtext-tab {
        font-size: 10px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        color: inherit !important;
        opacity: 1 !important;
        margin-top: 1px !important;
    }

    /* Premium Slide-Fade Entrance Animation */
    @keyframes premiumFadeInUp {
        from {
            opacity: 0;
            transform: translateY(12px) scale(0.995);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    .animate-premium-fade-in {
        animation: premiumFadeInUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
    }

    /* Premium Zoom In Animation */
    @keyframes premiumZoomIn {
        from {
            opacity: 0;
            transform: scale(0.95);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }
    .animate-zoom-in {
        animation: premiumZoomIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards !important;
    }

    /* Glass & Marble Card Styling (Replicated from Admin Flow Menu Cards) */
    .flow-action-card:not(.tee-staff-card),
    .training-session-item {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.98) 0%, 
                rgba(248, 250, 252, 0.92) 48%, 
                rgba(241, 245, 249, 0.85) 50%, 
                rgba(226, 232, 240, 0.95) 100%
            ) !important;
        border: 1.5px solid #475569 !important;
        border-radius: 8px !important;
        display: flex !important;
        align-items: stretch !important;
        cursor: pointer !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.95), 
            inset 0 -1px 1px rgba(0, 0, 0, 0.08), 
            0 4px 12px rgba(15, 23, 42, 0.08) !important;
        text-decoration: none !important;
        overflow: hidden !important;
        position: relative !important;
    }

    .flow-action-card::before,
    .tee-staff-card::before,
    .training-session-item::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.6) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

    .flow-action-card.d-none,
    .training-session-item.d-none,
    .tee-staff-card.d-none {
        display: none !important;
    }

    /* Code Badge: Office 2006 Aero Dark Navy Blue Marble / Glass Finish (HG15 / Flow Menu Standard) */
    .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(3, 37, 76, 0.88) 50%, 
                rgba(6, 26, 48, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.4), transparent 75%),
            #061a30 !important;
        border-right: 4px solid #dc2626 !important; /* Thick Red Border after reference code */
        color: #ffffff !important;
        font-weight: 900 !important;
        font-size: 10.5px !important;
        font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace !important;
        letter-spacing: 0.5px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 95px !important;
        width: 95px !important;
        text-align: center !important;
        flex-shrink: 0 !important;
        padding: 4px 6px !important;
        white-space: nowrap !important;
        word-break: normal !important;
        line-height: 1.25 !important;
        transition: all 0.25s ease !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 6px rgba(255, 255, 255, 0.4) !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.6), inset -1px 0 2px rgba(0, 0, 0, 0.6) !important;
        position: relative !important;
        overflow: hidden !important;
        z-index: 2 !important;
    }

    .flow-badge-code::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.35) 0%, rgba(255, 255, 255, 0.02) 100%) !important;
        pointer-events: none !important;
    }

    .flow-action-card:hover,
    .training-session-item:hover:not(.active-session) {
        border-color: #ef4444 !important;
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        box-shadow: 
            0 0 22px rgba(239, 68, 68, 0.65), 
            0 8px 18px rgba(0, 0, 0, 0.18), 
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
        transform: translateY(-2.5px) scale(1.008) !important;
    }

    .flow-action-card:hover .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(185, 28, 28, 0.85) 50%, 
                rgba(220, 38, 38, 1) 100%
            ),
            #dc2626 !important;
        color: #ffffff !important;
        border-right: 4px solid #ef4444 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.8), 0 0 10px rgba(239, 68, 68, 0.6) !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95) !important;
    }

    /* ═══ HG15 TEE Staff Card: Pending State (Crimson Red Marble Glass Finish - Image 1 Standard) ═══ */
    .tee-staff-card,
    .tee-staff-card.is-pending-tee,
    .tee-roster-list .tee-staff-card,
    .tee-roster-list .tee-staff-card.is-pending-tee {
        border: 1.5px solid #fca5a5 !important;
        border-left: 4.5px solid #dc2626 !important;
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.98) 0%, 
                rgba(254, 242, 242, 0.95) 48%, 
                rgba(254, 226, 226, 0.88) 50%, 
                rgba(254, 202, 202, 0.95) 100%
            ) !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.95), 
            inset 0 -1px 1px rgba(0, 0, 0, 0.05), 
            0 2px 6px rgba(239, 68, 68, 0.15) !important;
        border-radius: 6px !important;
        margin-bottom: 0px !important;
        display: flex !important;
        align-items: stretch !important;
        cursor: pointer !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        position: relative !important;
        overflow: hidden !important;
    }

    .tee-staff-card .flow-badge-code,
    .tee-staff-card.is-pending-tee .flow-badge-code,
    .tee-roster-list .tee-staff-card .flow-badge-code,
    .tee-roster-list .tee-staff-card.is-pending-tee .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(185, 28, 28, 0.88) 50%, 
                rgba(153, 27, 27, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(248, 113, 113, 0.5), transparent 75%),
            #7f1d1d !important;
        color: #ffffff !important;
        border-right: 3px solid #ef4444 !important;
        min-width: 80px !important;
        width: 80px !important;
        font-size: 9.5px !important;
        padding: 2px 4px !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.8), 0 0 8px rgba(239, 68, 68, 0.35) !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95) !important;
    }

    /* ═══ HG15 TEE Staff Card: Evaluated/Done State ═══ */
    .tee-staff-card.is-evaluated-tee,
    .tee-roster-list .tee-staff-card.is-evaluated-tee {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-left: 4.5px solid #16a34a !important;
        border-radius: 6px !important;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08) !important;
        margin-bottom: 0px !important;
    }

    .tee-staff-card.is-evaluated-tee .flow-badge-code,
    .tee-roster-list .tee-staff-card.is-evaluated-tee .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.35) 0%, 
                rgba(255, 255, 255, 0.10) 48%, 
                rgba(21, 128, 61, 0.88) 50%, 
                rgba(20, 83, 45, 0.98) 100%
            ),
            #14532d !important;
        color: #ffffff !important;
        border-right: 2.5px solid #22c55e !important;
        min-width: 80px !important;
        width: 80px !important;
        font-size: 9.5px !important;
        padding: 2px 4px !important;
    }

    /* ═══ HG15 TEE Staff Card: Mouse Hover State (See-Through Jade Green Finish - Image 2 Hover Standard) ═══ */
    .tee-staff-card:hover:not(.active-card),
    .tee-roster-list .tee-staff-card:hover:not(.active-card) {
        border-color: #059669 !important;
        border-left: 4.5px solid #059669 !important;
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.98) 0%, 
                rgba(236, 253, 245, 0.95) 48%, 
                rgba(209, 250, 229, 0.88) 50%, 
                rgba(167, 243, 208, 0.95) 100%
            ) !important;
        box-shadow: 
            0 0 16px rgba(16, 185, 129, 0.5), 
            0 4px 10px rgba(6, 78, 59, 0.18), 
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
        transform: translateY(-1.5px) !important;
    }

    .tee-staff-card:hover:not(.active-card) .flow-badge-code,
    .tee-roster-list .tee-staff-card:hover:not(.active-card) .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(5, 150, 105, 0.88) 50%, 
                rgba(6, 95, 70, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(52, 211, 153, 0.5), transparent 75%),
            #064e3b !important;
        color: #ffffff !important;
        border-right: 2.5px solid #34d399 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.8), 0 0 10px rgba(16, 185, 129, 0.6) !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95) !important;
    }

    .flow-action-card.active-card,
    .flow-action-card.active-tee-card,
    .tee-staff-card.active-card,
    .tee-staff-card.active-tee-card,
    .training-session-item.active-session {
        border-color: #004085 !important;
        background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%) !important;
        box-shadow: 
            0 0 22px rgba(0, 64, 133, 0.6), 
            inset 4px 0 0 #004085, 
            inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
    }
    
    .flow-action-card.active-card .flow-badge-code,
    .flow-action-card.active-tee-card .flow-badge-code,
    .tee-staff-card.active-card .flow-badge-code,
    .tee-staff-card.active-tee-card .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(2, 132, 199, 0.85) 50%, 
                rgba(0, 64, 133, 1) 100%
            ),
            #004085 !important;
        color: #ffffff !important;
        border-right: 4px solid #38bdf8 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.8), 0 0 10px rgba(56, 189, 248, 0.6) !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95) !important;
    }

    /* ═══ View Buttons Cluster: 100% Same as HG07 Edit & Save Button Standard (Deep Blue Aero Glass Marble) ═══ */
    .btn-hg08-view {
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
        height: 32px !important;
        min-height: 32px !important;
        padding: 0 14px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.5),
            0 2px 6px rgba(0, 45, 98, 0.35) !important;
        position: relative !important;
        overflow: hidden !important;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        text-decoration: none !important;
        line-height: 1 !important;
        letter-spacing: 0.3px !important;
    }

    .btn-hg08-view::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
        pointer-events: none !important;
    }

    .btn-hg08-view i {
        color: #ffffff !important;
        transition: color 0.2s ease-in-out !important;
    }

    /* Active / Current View Button indicator */
    .btn-hg08-view.active-view-btn,
    span.btn-hg08-view {
        background:
            linear-gradient(180deg,
                #0284c7 0%,
                #0369a1 48%,
                #004085 52%,
                #002d62 100%
            ) !important;
        border: 1.5px solid #002d62 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.6),
            0 0 12px rgba(2, 132, 199, 0.6) !important;
        cursor: default !important;
    }

    /* On Mouse Hover: No Fill, White Border, White Text */
    .btn-hg08-view:hover,
    a.btn-hg08-view:hover,
    span.btn-hg08-view:hover {
        background: transparent !important;
        background-color: transparent !important;
        border: 1.5px solid #ffffff !important;
        border-color: #ffffff !important;
        color: #ffffff !important;
        box-shadow: 0 0 12px rgba(255, 255, 255, 0.5), inset 0 0 4px rgba(255, 255, 255, 0.2) !important;
        transform: translateY(-1px) !important;
        text-decoration: none !important;
        text-shadow: 0 0 8px rgba(255, 255, 255, 0.6) !important;
    }

    .btn-hg08-view:hover i,
    a.btn-hg08-view:hover i,
    span.btn-hg08-view:hover i {
        color: #ffffff !important;
    }

    /* ═══ Card Titles: Mandatory Deep Navy Blue Standard ═══ */
    .flow-action-card .name-label,
    .flow-action-card .font-weight-bold,
    .tee-staff-card .name-label,
    .tee-staff-card .font-weight-bold,
    .training-session-item .font-weight-bold,
    .subordinate-training-item .font-weight-bold,
    .staff-roster-item .font-weight-extrabold,
    .ojt-row .font-weight-extrabold,
    .sup-db-wrapper .card-header:not(.gradient-card-header) h6,
    .sup-db-wrapper .card-header:not(.gradient-card-header) .font-weight-bold:not(.welcome-panel-title):not(.text-white) {
        color: #004085 !important;
    }

    .welcome-panel-title,
    .welcome-panel-title * {
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8) !important;
    }

    /* Light Mode Table Styling — HG08 Professional Typography & Padding */
    .light-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 4px;
        background-color: #ffffff;
    }

    .light-table th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        font-size: 10.5px !important;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        font-weight: 800 !important;
        padding: 7px 10px !important;
        line-height: 1.3 !important;
        border-bottom: 2px solid #cbd5e1 !important;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .light-table td {
        padding: 6px 10px !important;
        font-size: 11.5px !important;
        line-height: 1.3 !important;
        color: #0f172a !important;
        border-bottom: 1px solid #cbd5e1 !important;
        vertical-align: middle !important;
    }

    .light-table tbody tr {
        transition: all 0.15s ease;
    }

    .light-table tbody tr:hover,
    .light-table tbody tr.active-row {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .light-table tbody tr.active-row td {
        color: #004085 !important;
    }

    /* Compact Buttons */
    .btn-detail {
        background-color: #e0f2fe;
        color: #004085;
        border: 1px solid #004085;
        padding: 2px 7px;
        font-size: 10px;
        font-weight: 800;
        border-radius: 3px;
        transition: all 0.2s ease;
        line-height: 1.1;
    }

    .btn-detail:hover {
        background-color: #004085;
        color: #ffffff;
    }

    /* Modal Close Button */
    .btn-close-modal-danger {
        background-color: transparent !important;
        border: 2px solid #dc2626 !important;
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-size: 12px !important;
        padding: 4px 18px !important;
        border-radius: 4px !important;
        transition: all 0.25s ease-in-out !important;
    }

    /* Maroon Fill to Border Hover Button Standard */
    .btn-maroon-fill {
        background-color: #800000 !important;
        color: #ffffff !important;
        border: 1.5px solid #800000 !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        border-radius: 4px !important;
        padding: 6px 22px !important;
        transition: all 0.25s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        box-shadow: 0 2px 6px rgba(128, 0, 0, 0.25) !important;
    }

    .btn-maroon-fill i {
        color: #ffffff !important;
        transition: color 0.25s ease-in-out !important;
    }

    .btn-maroon-fill:hover,
    .btn-maroon-fill:focus {
        background-color: transparent !important;
        border-color: #800000 !important;
        color: #800000 !important;
        box-shadow: 0 0 12px rgba(128, 0, 0, 0.35) !important;
    }

    .btn-maroon-fill:hover i {
        color: #800000 !important;
    }

    /* Subordinate Management Tab — Action Buttons (Hollow Outline Standard) */
    .btn-register-sub {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 9.5px !important;
        padding: 3px 8px !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        box-shadow: 0 2px 6px rgba(0, 64, 133, 0.3) !important;
    }
    .btn-register-sub i {
        color: #ffffff !important;
    }
    .btn-register-sub:hover,
    .btn-register-sub:focus {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: none !important;
    }
    .btn-register-sub:hover i {
        color: #004085 !important;
    }

    .btn-quiz-sub,
    .btn-quiz-save {
        background-color: #16a34a !important;
        border: 1.5px solid #16a34a !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 9.5px !important;
        padding: 3px 8px !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        box-shadow: 0 2px 6px rgba(22, 163, 74, 0.3) !important;
    }
    .btn-quiz-sub i,
    .btn-quiz-save i {
        color: #ffffff !important;
    }
    .btn-quiz-sub:hover,
    .btn-quiz-sub:focus,
    .btn-quiz-save:hover,
    .btn-quiz-save:focus {
        background-color: #ffffff !important;
        border-color: #16a34a !important;
        color: #16a34a !important;
        box-shadow: none !important;
    }
    .btn-quiz-sub:hover i,
    .btn-quiz-save:hover i {
        color: #16a34a !important;
    }

    /* Training Session List Item Hover & Active Selection Styles (HG08 Standard) */
    .training-session-item {
        border: 1px solid #cbd5e1 !important;
        border-left: 5px solid #004085 !important;
        border-radius: 8px !important;
        margin-bottom: 10px !important;
        background-color: #ffffff !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
        padding: 12px 14px !important;
        min-height: 75px !important;
        display: flex;
        flex-direction: column !important;
        justify-content: space-between !important;
    }
    .training-session-item:hover:not(.active-session) {
        background-color: #ffffff !important;
        border-color: #ef4444 !important;
        border-left-color: #dc2626 !important;
        transform: translateY(-2px);
        box-shadow: 0 0 18px rgba(239, 68, 68, 0.55), 0 4px 12px rgba(239, 68, 68, 0.25) !important;
        cursor: pointer;
        z-index: 5;
        position: relative;
    }
    .training-session-item.active-session {
        background: linear-gradient(135deg, #004085 0%, #002752 100%) !important;
        border: 1.5px solid #004085 !important;
        border-left: 6px solid #004085 !important;
        box-shadow: 0 6px 18px rgba(0, 64, 133, 0.35) !important;
    }
    .training-session-item.active-session .topic-title,
    .training-session-item.active-session .topic-title * {
        color: #ffffff !important;
        font-weight: 800 !important;
    }
    .training-session-item.active-session .trs-code {
        color: #93c5fd !important;
        font-weight: 800 !important;
    }
    .training-session-item.active-session .session-date,
    .training-session-item.active-session .session-trainer,
    .training-session-item.active-session i,
    .training-session-item.active-session * {
        color: #f1f5f9 !important;
    }
    @keyframes pulseGlow {
        0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
        70% { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    .pulse-warning {
        animation: pulseGlow 1.8s infinite;
        border-radius: 4px;
    }

    /* Training History Table Panel — HG08 Spacious Readability Standard */
    .history-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 12px 16px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.03);
    }

    .history-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 8px;
    }

    .history-table th {
        background-color: #cbd5e1;
        color: #0f172a;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 800;
        padding: 9px 12px;
        border-bottom: 2px solid #64748b;
    }

    .history-table td {
        padding: 9px 12px;
        font-size: 12.5px;
        color: #0f172a;
        border-bottom: 1px solid #cbd5e1;
        vertical-align: middle;
    }

    .history-table tbody tr {
        transition: all 0.15s ease-in-out;
        cursor: pointer;
    }

    .history-table tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .history-table tbody tr:hover td {
        color: #004085 !important;
    }

    /* Status Badges */
    .badge-verified {
        background: #d1fae5;
        color: #047857;
        border: 1px solid #6ee7b7;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10.5px;
        font-weight: 800;
    }

    .badge-pending {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10.5px;
        font-weight: 800;
    }

    .badge-category {
        background: #e0f2fe;
        color: #004085;
        border: 1px solid #7dd3fc;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .badge-score {
        background: #f3e8ff;
        color: #6b21a8;
        border: 1px solid #c084fc;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 11.5px;
        font-weight: 900;
        font-family: monospace;
    }

    /* Action Buttons */
    .btn-detail {
        background-color: #e0f2fe;
        color: #004085;
        border: 1px solid #004085;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 800;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .btn-detail:hover {
        background-color: #004085;
        color: #ffffff;
        border-color: #004085;
        box-shadow: 0 2px 6px rgba(0, 64, 133, 0.3);
    }

    /* Pagination Controls */
    .pag-btn {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .pag-btn:hover:not(:disabled) {
        background: #004085;
        color: #ffffff;
        border-color: #004085;
    }

    .pag-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    /* Modal Close Button — Hollow Red Border with Hover Red Fill */
    .btn-close-modal-danger {
        background-color: transparent !important;
        border: 2px solid #dc2626 !important;
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-size: 13.5px !important;
        padding: 7px 28px !important;
        border-radius: 6px !important;
        transition: all 0.25s ease-in-out !important;
    }

    .btn-close-modal-danger:hover {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        border-color: #dc2626 !important;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.28) !important;
    }

    /* --- Evaluation Form (TEE 6-MONTH MINIMUM) Embedded Styles --- */
    .printed-document {
        background: #ffffff !important;
        color: #1a1a1a !important;
        border: 2px solid #334155 !important;
        border-radius: 8px 8px 0 0;
        padding: 30px;
        position: relative;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .printed-document .doc-header {
        border-bottom: 2px solid #334155;
        margin-bottom: 20px;
        padding-bottom: 10px;
    }
    .printed-document .doc-title {
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 1.2rem;
        color: #000000;
    }
    .printed-document .doc-label {
        color: #475569;
        font-weight: 700;
        font-size: 0.7rem;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .printed-document .doc-value {
        font-weight: 600;
        font-size: 1rem;
        color: #000000;
        border-bottom: 1px dotted #cbd5e1;
        min-height: 24px;
        margin-bottom: 15px;
    }
    .printed-document .section-title {
        background: #f1f5f9;
        padding: 5px 10px;
        font-weight: 800;
        font-size: 0.85rem;
        margin: 20px 0 15px 0;
        border-left: 4px solid #64748b;
        color: #0f172a;
    }
 
    .main-card { 
        background-color: #e2e8f0 !important; 
        border: 1px solid #94a3b8 !important; 
        color: #0f172a !important;
        margin-top: -5px;
        border-top: none;
        border-radius: 0 0 8px 8px;
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.1);
    }
    
    .section-header { 
        background: #cbd5e1; 
        color: #0f172a;
        padding: 10px 15px; 
        margin: 25px 0 15px 0; 
        font-weight: 800; 
        border-left: 5px solid #004085;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }

    .theme-label { color: #0f172a !important; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; }
    
    .theme-input { 
        background-color: #ffffff !important;
        color: #0f172a !important; 
        border: 1px solid #94a3b8 !important; 
        transition: all 0.2s ease;
    }
    .theme-input:focus {
        background-color: #ffffff !important;
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.22) !important;
    }
    
    .rating-row { border-bottom: 1px solid #94a3b8; padding: 15px 0; }
    .range-value { font-weight: 800; font-size: 1.2rem; min-width: 40px; text-align: center; color: #004085; }
    .custom-range {
        height: 1.5rem;
        padding: 0;
        background: transparent;
        cursor: pointer;
        width: calc(100% + 14px) !important;
        margin-left: -7px !important;
        margin-right: -7px !important;
        -webkit-appearance: none;
        appearance: none;
    }
    .custom-range::-webkit-slider-runnable-track {
        height: 4px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 16px;
        height: 16px;
        margin-top: -6px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.3);
    }
    .custom-range::-moz-range-track {
        height: 4px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range::-moz-range-thumb {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.3);
    }
    .rating-slider-wrap {
        width: calc(100% - 52px);
        min-width: 0;
    }
    .range-scale-labels {
        position: relative;
        height: 16px;
        margin-top: 4px;
        font-size: 0.7rem;
        color: #334155;
        font-weight: 700;
        letter-spacing: 0;
        padding: 0 1px;
    }
    .range-scale-labels span {
        position: absolute;
        top: 0;
        transform: translateX(-50%);
        line-height: 1;
    }

    .theme-section {
        background-color: #ffffff !important;
        border: 1px solid #94a3b8 !important;
        color: #0f172a !important;
    }
    .theme-section .border-right {
        border-right-color: #94a3b8 !important;
    }

    /* Specific swapped styling for My Personal Training Details button */
    .btn-view-personal-details {
        background-color: #004085 !important;
        color: #ffffff !important;
        border-color: #004085 !important;
        box-shadow: 0 2px 6px rgba(0, 64, 133, 0.3) !important;
    }
    .btn-view-personal-details:hover, .btn-view-personal-details:focus {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        border-color: #004085 !important;
    }

    .ojt-action-group {
        --ojt-glass-light: linear-gradient(180deg, #ffffff 0%, #f0f9ff 48%, #dbeafe 52%, #eff6ff 100%);
        --ojt-glass-dark: linear-gradient(180deg, #0874aa 0%, #0369a1 48%, #004085 52%, #002d62 100%);
    }

    .ojt-action-group,
    .ojt-action-state {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    .ojt-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-height: 24px;
        padding: 3px 6px;
        border: 1.5px solid #004085;
        border-radius: 4px;
        background: #ffffff;
        color: #004085;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.15;
        text-decoration: none;
        cursor: pointer;
    }

    .ojt-action-glass {
        background: var(--ojt-glass-light);
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.7), 0 2px 4px rgba(0, 45, 98, 0.2);
    }

    .ojt-action-primary,
    .ojt-action-glass:is(:hover, :focus-visible) {
        background: var(--ojt-glass-dark);
        color: #ffffff;
        text-decoration: none;
    }

    .ojt-action-primary:is(:hover, :focus-visible) {
        background: var(--ojt-glass-light);
        color: #004085;
    }

    .ojt-action-print {
        min-width: 24px;
        padding: 0;
        font-size: 13px;
    }

    .ojt-action-print:hover {
        background-color: #e0f2fe;
        color: #004085;
    }

    .ojt-action:focus-visible {
        outline: 2px solid #004085;
        outline-offset: 1px;
    }
</style>
