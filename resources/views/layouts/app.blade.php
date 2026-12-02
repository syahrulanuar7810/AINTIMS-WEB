@php
    $currentTabName = 'aintims_window';
    if (Route::is('dashboard') || Route::is('admin.dashboard')) {
        $currentTabName = 'aintims_dashboard';
    } elseif (Route::is('user.dashboard')) {
        $currentTabName = 'aintims_user_dashboard';
    } elseif (Route::is('supervisor.dashboard')) {
        $currentTabName = 'aintims_hg15';
    } elseif (Route::is('training.index')) {
        if (request()->query('mode') === 'to_notify') {
            $currentTabName = 'aintims_to_notify';
        } else {
            $currentTabName = 'aintims_hg07';
        }
    } elseif (Route::is('training.attendance')) {
        $currentTabName = 'aintims_hg08';
    } elseif (Route::is('training.topics.*') || Route::is('training.topics')) {
        $currentTabName = 'aintims_hg03';
    } elseif (Route::is('hr.hg01.*') || Route::is('hr.hg01')) {
        $currentTabName = 'aintims_hg01';
    } elseif (Route::is('hr.hg02.*') || Route::is('hr.hg02')) {
        $currentTabName = 'aintims_hg02';
    } elseif (Route::is('training.create')) {
        $currentTabName = 'aintims_hg05';
    } elseif (Route::is('training.self_register')) {
        $currentTabName = 'aintims_hg06';
    } elseif (Route::is('training.verification.evaluations')) {
        $currentTabName = 'aintims_hg10';
    } elseif (Route::is('training.all_records')) {
        $currentTabName = 'aintims_hg11';
    } elseif (Route::is('evaluations*')) {
        if (request()->query('status') === 'Overdue') {
            $currentTabName = 'aintims_overdue_evaluations';
        } else {
            $currentTabName = 'aintims_evaluations';
        }
    } elseif (Route::is('training.print_on_demand')) {
        $currentTabName = 'aintims_hgr1';
    } elseif (Route::is('training.gmp_matrix')) {
        $currentTabName = 'aintims_hg12';
    } elseif (Route::is('training.setup.*') || Route::is('training.setup')) {
        $currentTabName = 'aintims_hg13';
    } elseif (Route::is('admin.settings')) {
        $currentTabName = 'aintims_settings';
    } elseif (Route::is('admin.audit')) {
        $currentTabName = 'aintims_audit';
    } elseif (Route::is('flow_menu')) {
        $currentTabName = 'aintims_flow';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @auth data-level="{{ auth()->user()->level }}" @endauth>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AMSB Training Evaluation')</title>
    <script>window.name = "{{ $currentTabName }}";</script>

    <!-- Peneutral Penskalaan Paparan Windows AINTRIMS (v3 — pendekatan transform:scale) -->
    <!-- Sebab: Penskalaan DPI Windows 125%/150% meningkatkan devicePixelRatio. Kita mengimbangi semula body. -->
    <style id="aintims-zoom-style"></style>
    <script>
        (function() {
            try {
                function applyAintimsZoom(pct) {
                    var scale = pct / 100;
                    var styleEl = document.getElementById('aintims-zoom-style');
                    if (styleEl) styleEl.textContent = '';

                    if (document.body) {
                        document.body.style.transform = '';
                        document.body.style.width = '';
                        document.body.style.minHeight = '';
                    }

                    if (scale >= 0.99 && scale <= 1.01) {
                        document.documentElement.style.zoom = '';
                        if (document.body) document.body.style.zoom = '';
                        document.documentElement.style.setProperty('--aintims-vh', '100vh');
                        document.documentElement.style.setProperty('--aintims-vw', '100vw');
                    } else {
                        // Native CSS zoom: cleanly scales entire page, preserves position:fixed,
                        // eliminates artificial vertical scrollbars
                        document.documentElement.style.zoom = scale;
                        
                        // Compensate CSS viewport units (--aintims-vh / --aintims-vw) so elements using them
                        // stretch 100% of the screen under zoom (e.g. 100vh / 0.8 = 125vh)
                        var compensatedVh = (100 / scale);
                        document.documentElement.style.setProperty('--aintims-vh', compensatedVh + 'vh');
                        document.documentElement.style.setProperty('--aintims-vw', compensatedVh + 'vw');
                    }

                    // Notify dynamic height handlers (HG05, HG07, HG08, etc.) to recalculate immediately
                    setTimeout(function() {
                        window.dispatchEvent(new Event('resize'));
                    }, 40);
                }

                var saved = localStorage.getItem('aintims_display_zoom');
                var dpr   = window.devicePixelRatio || 1;
                var pct;

                if (saved && saved !== 'auto') {
                    pct = parseInt(saved, 10) || 100;
                } else {
                    // Mod auto: songsangan DPR, dibundarkan kepada gandaan 5 terdekat
                    var rawPct = Math.round((1 / dpr) * 20) * 5;
                    pct = Math.min(100, Math.max(60, rawPct));
                }

                applyAintimsZoom(pct);
                window._aintimsZoomApply = applyAintimsZoom;
            } catch(e) {}
        })();
    </script>

    <link rel="icon" type="image/png" href="{{ asset('ain_logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('ain_logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,300;1,400;1,700&family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,400&display=swap" rel="stylesheet">

    <script src="{{ asset('assets/theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('assets/theme.css') }}?v={{ time() }}">

    <style>
        *, html, body, button, input, select, textarea, table, th, td, .form-control, .btn, .nav, .nav-link, .card, .modal, .dropdown-menu, h1, h2, h3, h4, h5, h6 {
            font-family: 'Roboto Condensed', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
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

        .nav-theme-toggle {
            display: flex; align-items: center; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; padding: 2px 10px; gap: 6px; cursor: pointer;
        }
        [data-theme="dark"] .nav-theme-toggle { background: rgba(0,0,0,0.2); }
        
        /* Executive Display Zoom / Density Controller Pill */
        .zoom-controller-pill {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 4px;
            padding: 2px 3px;
            gap: 2px;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .zoom-controller-pill .zoom-label {
            font-size: 9.5px;
            font-weight: 800;
            color: #ffffff;
            padding: 0 4px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        .zoom-controller-pill .btn-zoom-opt {
            background: transparent;
            border: none;
            color: #cbd5e1;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 3px;
            cursor: pointer;
            line-height: 1.2;
            transition: all 0.2s ease;
        }
        .zoom-controller-pill .btn-zoom-opt:hover {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .zoom-controller-pill .btn-zoom-opt.active {
            background: #004085 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.4);
        }

        #greetingBar {
            display: none !important; /* Removed: info relocated to dashboard info card */
        }

        #greetingBar .greeting-text,
        #greetingBar span:not(.badge-sys-pill), 
        #greetingBar strong {
            font-size: 12px !important;
        }

        #greetingBar i.bi-person-circle {
            color: #ffffff !important; /* Default white for dark theme */
            filter: drop-shadow(0 0 5px rgba(255,255,255,0.4));
            font-size: 1.4rem !important;
        }

        [data-theme="light"] #greetingBar i.bi-person-circle {
            color: #0f172a !important; /* Dark color for light theme visibility */
            filter: drop-shadow(0 0 5px rgba(0,0,0,0.1));
        }

        /* Force Badges to 12px */
        #greetingBar .badge-sys-pill,
        #greetingBar .badge-sys-pill * {
            font-size: 12px !important;
        }

        [data-theme="light"] #greetingBar {
            background: rgba(226, 232, 240, 0.9) !important; /* Darkened Marble Glass */
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #cbd5e1;
        }

        [data-theme="light"] #greetingBar .greeting-text,
        [data-theme="light"] #greetingBar span,
        [data-theme="light"] #greetingBar strong {
            color: #1e293b !important; /* High-Contrast Dark Blue */
            text-shadow: 1px 1px 0px rgba(255,255,255,0.5), 1px 1px 2px rgba(0,0,0,0.2) !important; /* Multi-layer 3D effect */
            opacity: 1 !important;
        }

        [data-theme="light"] .badge-sys-pill {
            color: #000000 !important;
            font-weight: 800 !important;
            text-shadow: none !important;
        }

        .navbar {
            top: 0 !important; /* Greeting bar removed — navbar is now the top element */
            height: 50px;
            padding-top: 0;
            padding-bottom: 0;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
            border-bottom: 1px solid #475569 !important;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.3);
            transition: all 0.3s ease;
        }

        [data-theme="light"] .navbar {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
            border-bottom: 1px solid #475569 !important;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.3);
        }

        .navbar-brand,
        .nav-link {
            color: #f8fafc !important;
        }

        [data-theme="light"] .navbar-brand,
        [data-theme="light"] .nav-link {
            color: #f8fafc !important;
        }

        .navbar-brand span.system-title-text {
            font-size: 14px !important;
            font-weight: 700 !important;
            letter-spacing: 1px !important;
        }

        /* Standardize All Main Card Titles Across System */
        .main-card .card-header h6,
        .dashboard-main-card .card-header h6 {
            font-size: 14px !important;
            font-weight: 700 !important;
            letter-spacing: 0.3px !important;
            text-transform: uppercase !important;
        }

        /* Key Fields Override: Maroon & Thick Font as requested by superior (IDs only) */
        #TRS:not(.sap-input-new), #TopicNo:not(.sap-input-new), #OJTCodeNo, 
        #txtCurr_TopicNo, #txtOldTopicNo, 
        #txtNew_TopicNo, #txtNewTopicNo, #emp_disp_no, 
        #TrainerID, #TrainerEmpNo, #paxEmpNo, #EmpNo,
        .sap-card-ojt-code,
        .session-list-item strong, .session-list-item .text-monospace,
        .key-field-maroon {
            color: #800000 !important;
            font-weight: 800 !important;
        }

        /* High-Readability Executive Navy Blue for Topic Reference Numbers (TR No) */
        .sap-list-item:not(.active) .sap-card-topic-code,
        .sap-card-topic-code {
            color: #004085 !important;
            font-weight: 800 !important;
        }
        .sap-list-item.active .sap-card-topic-code {
            color: #ffffff !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }

        .fixed-nav-padding {
            padding-top: 52px !important; /* Navbar ~48px + 4px gap */
        }

        .navbar .nav-item form {
            margin: 0;
            display: flex;
            align-items: center;
            height: 100%;
        }

        .lang-toggle-bar a {
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 4px;
        }

        .btn-switcher-admin {
            background-color: #ff9f43 !important; 
            color: #000 !important;
            border: none !important;
            transition: all 0.3s ease;
        }
        .btn-switcher-admin:hover {
            box-shadow: 0 0 15px rgba(0, 210, 255, 0.7) !important; 
            background-color: #ff9f43 !important;
            color: #000 !important;
            text-decoration: none;
        }

        .btn-switcher-personal {
            background-color: #00d2ff !important; 
            color: #000 !important;
            border: none !important;
            transition: all 0.3s ease;
        }
        /* Global Pill to Rounded Box Transition */
        .badge-pill, 
        .badge-status-sys,
        .badge-sys-pill,
        .btn-switcher-admin,
        .btn-switcher-personal,
        .nav-pills .nav-link {
            border-radius: 4px !important;
        }


        #toast-container {
            pointer-events: none !important;
        }
        #toast-container > * {
            pointer-events: auto !important;
        }

        .card {
            border-radius: 6px !important;
        }

        .disabled-menu-item {
            opacity: 0.3 !important;
            cursor: not-allowed !important;
            filter: grayscale(1) brightness(0.8) !important;
            position: relative;
        }
        
        .disabled-menu-item:after {
            content: "\F471"; 
            font-family: "bootstrap-icons" !important;
            position: absolute;
            top: 2px;
            right: 5px;
            font-size: 8px;
            color: #dc2626;
            opacity: 0.8;
        }

        .nav-link.disabled-menu-item, 
        .dropdown-item.disabled-menu-item {
            pointer-events: none !important;
        }

        .disabled-action,
        .btn.disabled-action {
            opacity: 0.4 !important;
            cursor: not-allowed !important;
            filter: grayscale(0.8) !important;
            pointer-events: none !important;
            text-decoration: none !important;
        }

        /* GAMP 5 High-Density UI Hardening - Font & Button Height Fixes */
        html, body, .navbar, .nav-link, .dropdown-item, .card-body, table, td, th, label, span:not(.badge), p, div:not(.card-header) {
            font-size: 12px !important;
            font-weight: 400 !important;
        }

        /* Re-enable bold for titles and table headers only */
        h1, h2, h3, h4, h5, h6, .font-weight-bold, strong, th, .card-header h6 {
            font-weight: 600 !important;
        }

        .btn {
            height: auto !important;
            min-height: 32px !important;
            padding: 5px 15px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .btn-sm, .btn-xs {
            padding: 3px 10px !important;
            font-size: 11px !important;
            min-height: 26px !important;
        }

        /* ═══════════════════════════════════════════════════════════════════════
           STANDARDIZED AERO GLASS & TITANIUM MARBLE BUTTON ENGINE
           100% Color-Preserving Translucent Shading & Specular Reflection
           ═══════════════════════════════════════════════════════════════════════ */

        /* Universal Glass / Marble Overlay for all Buttons & Sub-buttons */
        .btn:not(.btn-link):not(.close),
        .sap-btn,
        .btn-xs:not(.btn-link),
        .btn-sm:not(.btn-link),
        .btn-quick-verify,
        #btn-bulk-verify,
        .btn-officially-verify-green {
            position: relative !important;
            overflow: hidden !important;
            background-image: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.28) 0%,
                rgba(255, 255, 255, 0.08) 48%,
                rgba(0, 0, 0, 0.10) 50%,
                rgba(0, 0, 0, 0.24) 100%
            ) !important;
            box-shadow:
                inset 0 1px 1px rgba(255, 255, 255, 0.60),
                inset 0 -1px 1px rgba(0, 0, 0, 0.30),
                0 2px 5px rgba(15, 23, 42, 0.15) !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.40) !important;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        /* Corporate Base Colors (Glass Engine Base Shading) */
        .btn-primary, .sap-btn-primary, .btn-quick-verify, #btn-bulk-verify {
            background-color: #004085 !important;
            border: 1.5px solid #002d62 !important;
            color: #ffffff !important;
        }
        .btn-success, .sap-btn-success, .btn-officially-verify-green {
            background-color: #15803d !important;
            border: 1.5px solid #14532d !important;
            color: #ffffff !important;
        }
        .btn-danger, .sap-btn-danger {
            background-color: #dc2626 !important;
            border: 1.5px solid #991b1b !important;
            color: #ffffff !important;
        }
        .btn-warning, .sap-btn-warning {
            background-color: #d97706 !important;
            border: 1.5px solid #b45309 !important;
            color: #ffffff !important;
        }
        .btn-secondary, .btn-dark, .sap-btn-secondary {
            background-color: #475569 !important;
            border: 1.5px solid #334155 !important;
            color: #ffffff !important;
        }
        .btn-info {
            background-color: #0284c7 !important;
            border: 1.5px solid #0369a1 !important;
            color: #ffffff !important;
        }

        /* Dropdown toggles should not clip menus */
        .btn.dropdown-toggle {
            overflow: visible !important;
        }

        /* Top Glass Reflection Specular Sheen (48% Height Horizon) */
        .btn:not(.btn-link):not(.close)::before,
        .sap-btn::before,
        .btn-xs:not(.btn-link)::before,
        .btn-sm:not(.btn-link)::before,
        .btn-quick-verify::before,
        #btn-bulk-verify::before,
        .btn-officially-verify-green::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            height: 48% !important;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.38) 0%, rgba(255, 255, 255, 0.04) 100%) !important;
            pointer-events: none !important;
            border-radius: inherit !important;
            transition: opacity 0.2s ease-in-out !important;
        }

        /* Fade out glass reflection during hollow hover */
        .btn:hover:not(:disabled)::before,
        .sap-btn:hover:not(:disabled)::before,
        .btn-quick-verify:hover:not(:disabled)::before,
        #btn-bulk-verify:hover:not(:disabled)::before,
        .btn-officially-verify-green:hover:not(:disabled)::before {
            opacity: 0 !important;
        }

        /* Light / White / Ghost Buttons: Soft frosted quartz effect */
        .btn-light, .btn-white, .btn-secondary-light {
            color: #0f172a !important;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.8) !important;
            background-image: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(241, 245, 249, 0.85) 48%,
                rgba(226, 232, 240, 0.75) 50%,
                rgba(203, 213, 225, 0.95) 100%
            ) !important;
        }

        /* Outline Buttons: Transparent base with subtle frosted glass inset */
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-outline-success,
        .btn-outline-danger,
        .btn-outline-warning,
        .btn-outline-info {
            background-image: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.15) 0%,
                rgba(255, 255, 255, 0.02) 100%
            ) !important;
            box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.4) !important;
        }

        /* ═══ INTERACTIVE HOVER STANDARD (Hollow with Color Glow) ═══ */

        /* Primary / Navy Blue Buttons */
        .btn-primary:hover:not(:disabled),
        .sap-btn-primary:hover:not(:disabled),
        .btn-quick-verify:hover:not(:disabled),
        #btn-bulk-verify:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #004085 !important;
            border: 1.5px solid #004085 !important;
            text-shadow: none !important;
            box-shadow: 0 0 14px rgba(0, 64, 133, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-primary:hover:not(:disabled) i,
        .sap-btn-primary:hover:not(:disabled) i,
        .btn-quick-verify:hover:not(:disabled) i,
        #btn-bulk-verify:hover:not(:disabled) i {
            color: #004085 !important;
        }

        /* Success / Green Buttons */
        .btn-success:hover:not(:disabled),
        .sap-btn-success:hover:not(:disabled),
        .btn-officially-verify-green:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #15803d !important;
            border: 1.5px solid #15803d !important;
            text-shadow: none !important;
            box-shadow: 0 0 14px rgba(21, 128, 61, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-success:hover:not(:disabled) i,
        .sap-btn-success:hover:not(:disabled) i {
            color: #15803d !important;
        }

        /* Danger / Red Buttons */
        .btn-danger:hover:not(:disabled),
        .sap-btn-danger:hover:not(:disabled),
        .action-del-btn:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #dc2626 !important;
            border: 1.5px solid #dc2626 !important;
            text-shadow: none !important;
            box-shadow: 0 0 14px rgba(220, 38, 38, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-danger:hover:not(:disabled) i,
        .sap-btn-danger:hover:not(:disabled) i {
            color: #dc2626 !important;
        }

        /* Warning / Amber Buttons */
        .btn-warning:hover:not(:disabled),
        .sap-btn-warning:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #b45309 !important;
            border: 1.5px solid #b45309 !important;
            text-shadow: none !important;
            box-shadow: 0 0 14px rgba(180, 83, 9, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-warning:hover:not(:disabled) i,
        .sap-btn-warning:hover:not(:disabled) i {
            color: #b45309 !important;
        }

        /* Secondary / Dark / Slate Buttons */
        .btn-secondary:hover:not(:disabled),
        .btn-dark:hover:not(:disabled),
        .sap-btn-secondary:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #334155 !important;
            border: 1.5px solid #334155 !important;
            text-shadow: none !important;
            box-shadow: 0 0 12px rgba(51, 65, 85, 0.40), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-secondary:hover:not(:disabled) i,
        .btn-dark:hover:not(:disabled) i {
            color: #334155 !important;
        }

        /* Info / Sky Blue Buttons */
        .btn-info:hover:not(:disabled) {
            background-color: transparent !important;
            background-image: none !important;
            color: #0284c7 !important;
            border: 1.5px solid #0284c7 !important;
            text-shadow: none !important;
            box-shadow: 0 0 14px rgba(2, 132, 199, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
            transform: translateY(-1px) !important;
        }
        .btn-info:hover:not(:disabled) i {
            color: #0284c7 !important;
        }

        /* Disabled State: Clean Subdued Glass (No Hover Effect) */
        .btn:disabled,
        .btn.disabled,
        .sap-btn:disabled {
            opacity: 0.50 !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
            transform: none !important;
        }
        .btn:disabled::before,
        .btn.disabled::before,
        .sap-btn:disabled::before {
            opacity: 0.25 !important;
        }

        /* ═══════════════════════════════════════════════════════════════════════
           END STANDARDIZED BUTTON ENGINE
           ═══════════════════════════════════════════════════════════════════════ */

        /* Specific fix for Dashboard Action Buttons (Details, Master, Reminders) */
        .col-4 .btn-block.p-3 {
            height: auto !important;
            min-height: 80px !important;
            padding: 15px !important;
        }

        .col-4 .btn-block.p-3 span {
            font-size: 12px !important;
            margin-top: 5px;
        }

        .col-4 .btn-block.p-3 i {
            font-size: 1.5rem !important;
        }

        /* Summary Card Number Scaling */
        .card-body .h3, 
        .card-body .h5 {
            font-size: 14px !important;
            letter-spacing: -0.5px !important;
        }

        /* Specific high-priority height rule for view switcher buttons on dashboard */
        .btn.btn-switcher-admin,
        .btn.btn-switcher-personal {
            height: 100% !important;
            min-height: 100% !important;
        }

        /* Global SAP Buttons Sizing & Layout styling */
        html body .sap-btn,
        html body .btn.sap-btn,
        html body .sap-btn-group .sap-btn,
        html body .sap-btn-group .btn {
            font-size: 12px !important;
            height: 36px !important;
            padding: 6px 20px !important;
            border-radius: 4px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            transition: all 0.2s ease-in-out !important;
            cursor: pointer !important;
            line-height: 1 !important;
            min-height: 36px !important;
        }

        /* ═══ High-Contrast Titanium Aero Glass / Marble Button Menu Cluster (Global Standard) ═══ */
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn,
        html body .user-profile-panel-sticky .sap-btn-group button,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn,
        html body .user-profile-panel-sticky .sap-btn-group a,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel,
        html body .sap-btn-group .sap-btn,
        html body .sap-btn {
            background:
                linear-gradient(180deg,
                    #475569 0%,
                    #334155 48%,
                    #1e293b 52%,
                    #0f172a 100%
                ) !important;
            border: 1.5px solid #0f172a !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
            box-shadow:
                inset 0 1px 1px rgba(255, 255, 255, 0.4),
                inset 0 -1px 1px rgba(0, 0, 0, 0.4),
                0 2px 6px rgba(15, 23, 42, 0.25) !important;
            position: relative !important;
            overflow: hidden !important;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        html body .user-profile-panel-sticky .sap-btn-group .sap-btn i,
        html body .user-profile-panel-sticky .sap-btn-group button i,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn i,
        html body .user-profile-panel-sticky .sap-btn-group a i,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew i,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit i,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave i,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete i,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint i,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel i,
        html body .sap-btn-group .sap-btn i,
        html body .sap-btn i {
            color: #ffffff !important;
            margin-right: 4px;
            transition: color 0.2s ease-in-out !important;
        }

        /* Glass Specular Reflection Highlight */
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn::before,
        html body .user-profile-panel-sticky .sap-btn-group button::before,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn::before,
        html body .user-profile-panel-sticky .sap-btn-group a::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint::before,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel::before,
        html body .sap-btn-group .sap-btn::before,
        html body .sap-btn::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            height: 48% !important;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
            pointer-events: none !important;
        }

        /* Primary / Blue Action Button Rich Glass Marble */
        html body .sap-btn-blue,
        html body .sap-btn-primary,
        html body .sap-btn-group .sap-btn-blue,
        html body .sap-btn-group .sap-btn-primary,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-blue,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-primary,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave {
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
        }
        html body .sap-btn-blue i,
        html body .sap-btn-primary i,
        html body .sap-btn-group .sap-btn-blue i,
        html body .sap-btn-group .sap-btn-primary i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-blue i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-primary i,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew i,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit i,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave i {
            color: #ffffff !important;
        }

        /* Danger / Close / Delete Button Rich Crimson Marble */
        html body .sap-btn-danger,
        html body .sap-btn-group .sap-btn-danger,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-danger,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn-danger {
            background:
                linear-gradient(180deg,
                    #ef4444 0%,
                    #dc2626 48%,
                    #b91c1c 52%,
                    #991b1b 100%
                ) !important;
            border: 1.5px solid #7f1d1d !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        }
        html body .sap-btn-danger i,
        html body .sap-btn-group .sap-btn-danger i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-danger i,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete i,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn-danger i {
            color: #ffffff !important;
        }

        /* Warning / Cancel Button Rich Amber / Gold Marble */
        html body .sap-btn-warning,
        html body .sap-btn-group .sap-btn-warning,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-warning,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel {
            background:
                linear-gradient(180deg,
                    #fbbf24 0%,
                    #f59e0b 48%,
                    #d97706 52%,
                    #b45309 100%
                ) !important;
            border: 1.5px solid #92400e !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5) !important;
        }
        html body .sap-btn-warning i,
        html body .sap-btn-group .sap-btn-warning i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-warning i,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel i {
            color: #ffffff !important;
        }

        /* Success Button Rich Emerald Marble */
        html body .sap-btn-success,
        html body .sap-btn-group .sap-btn-success,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-success {
            background:
                linear-gradient(180deg,
                    #22c55e 0%,
                    #16a34a 48%,
                    #15803d 52%,
                    #14532d 100%
                ) !important;
            border: 1.5px solid #0f3e1b !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6) !important;
        }
        html body .sap-btn-success i,
        html body .sap-btn-group .sap-btn-success i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-success i {
            color: #ffffff !important;
        }

        /* Hover: Original Hollow State (No fill, colored border, colored text/icons, light reflection overlay & soft glow) */
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group button:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group a:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint:hover:not(:disabled),
        html body .sap-btn-group .sap-btn:hover:not(:disabled),
        html body .sap-btn:hover:not(:disabled) {
            background: transparent !important;
            color: #0f172a !important;
            border: 1.5px solid #0f172a !important;
            text-shadow: none !important;
            transform: translateY(-1.5px) !important;
            box-shadow:
                0 0 12px rgba(15, 23, 42, 0.3),
                inset 0 1px 1px rgba(255, 255, 255, 0.8) !important;
        }
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group button:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group a:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn:hover:not(:disabled) i,
        html body .sap-btn:hover:not(:disabled) i {
            color: #0f172a !important;
        }

        /* Blue / Primary Button Hover */
        html body .sap-btn-blue:hover:not(:disabled),
        html body .sap-btn-primary:hover:not(:disabled),
        html body .sap-btn-group .sap-btn-blue:hover:not(:disabled),
        html body .sap-btn-group .sap-btn-primary:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-blue:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-primary:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnNew:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnSave:hover:not(:disabled) {
            background: transparent !important;
            color: #004085 !important;
            border: 1.5px solid #004085 !important;
            text-shadow: none !important;
            box-shadow:
                0 0 14px rgba(0, 64, 133, 0.45),
                inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        }
        html body .sap-btn-blue:hover:not(:disabled) i,
        html body .sap-btn-primary:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn-blue:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn-primary:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-blue:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-primary:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave:hover:not(:disabled) i {
            color: #004085 !important;
        }

        /* Danger / Close / Delete Button Hover */
        html body .sap-btn-danger:hover:not(:disabled),
        html body .sap-btn-group .sap-btn-danger:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-danger:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn-danger:hover:not(:disabled) {
            background: transparent !important;
            color: #dc2626 !important;
            border: 1.5px solid #dc2626 !important;
            text-shadow: none !important;
            box-shadow:
                0 0 14px rgba(220, 38, 38, 0.5),
                inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        }
        html body .sap-btn-danger:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn-danger:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-danger:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group a.sap-btn-danger:hover:not(:disabled) i {
            color: #dc2626 !important;
        }

        /* Warning / Cancel Button Hover */
        html body .sap-btn-warning:hover:not(:disabled),
        html body .sap-btn-group .sap-btn-warning:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-warning:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel:hover:not(:disabled) {
            background: transparent !important;
            color: #b45309 !important;
            border: 1.5px solid #d97706 !important;
            text-shadow: none !important;
            box-shadow:
                0 0 14px rgba(217, 119, 6, 0.5),
                inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        }
        html body .sap-btn-warning:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn-warning:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-warning:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel:hover:not(:disabled) i {
            color: #b45309 !important;
        }

        /* Success Button Hover */
        html body .sap-btn-success:hover:not(:disabled),
        html body .sap-btn-group .sap-btn-success:hover:not(:disabled),
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-success:hover:not(:disabled) {
            background: transparent !important;
            color: #15803d !important;
            border: 1.5px solid #16a34a !important;
            text-shadow: none !important;
            box-shadow:
                0 0 14px rgba(22, 163, 74, 0.5),
                inset 0 1px 1px rgba(255, 255, 255, 0.9) !important;
        }
        html body .sap-btn-success:hover:not(:disabled) i,
        html body .sap-btn-group .sap-btn-success:hover:not(:disabled) i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn-success:hover:not(:disabled) i {
            color: #15803d !important;
        }

        /* View Switcher Button Cluster (Deep Blue Aero Glass Marble Standard - 100% Matches HG07 Edit & Save) */
        html body .btn-hg08-view {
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
        html body .btn-hg08-view::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            height: 48% !important;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
            pointer-events: none !important;
        }
        html body .btn-hg08-view i {
            color: #ffffff !important;
            transition: color 0.2s ease-in-out !important;
        }
        html body .btn-hg08-view.active-view-btn,
        html body span.btn-hg08-view {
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
        html body .btn-hg08-view:hover,
        html body a.btn-hg08-view:hover,
        html body span.btn-hg08-view:hover {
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
        html body .btn-hg08-view:hover i,
        html body a.btn-hg08-view:hover i,
        html body span.btn-hg08-view:hover i {
            color: #ffffff !important;
        }

        /* Disabled State: High-contrast legible muted frosted glass */
        html body .sap-btn:disabled,
        html body .sap-btn[disabled],
        html body .btn.sap-btn:disabled,
        html body .btn.sap-btn[disabled],
        html body .sap-btn-group .sap-btn:disabled,
        html body .sap-btn-group .sap-btn[disabled],
        html body .sap-btn-group button:disabled,
        html body .sap-btn-group button[disabled],
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn:disabled,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn[disabled],
        html body .user-profile-panel-sticky .sap-btn-group button:disabled,
        html body .user-profile-panel-sticky .sap-btn-group button[disabled],
        html body .user-profile-panel-sticky .sap-btn-group #btnNew:disabled,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit:disabled,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave:disabled,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete:disabled,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint:disabled,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel:disabled {
            opacity: 0.70 !important;
            cursor: not-allowed !important;
            background: linear-gradient(180deg, #e2e8f0 0%, #cbd5e1 100%) !important;
            border: 1.5px solid #94a3b8 !important;
            color: #475569 !important;
            box-shadow: none !important;
            transform: none !important;
            text-shadow: none !important;
        }
        html body .sap-btn:disabled i,
        html body .sap-btn[disabled] i,
        html body .btn.sap-btn:disabled i,
        html body .btn.sap-btn[disabled] i,
        html body .sap-btn-group .sap-btn:disabled i,
        html body .sap-btn-group .sap-btn[disabled] i,
        html body .sap-btn-group button:disabled i,
        html body .sap-btn-group button[disabled] i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group .sap-btn[disabled] i,
        html body .user-profile-panel-sticky .sap-btn-group button:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group button[disabled] i,
        html body .user-profile-panel-sticky .sap-btn-group #btnNew:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group #btnEdit:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group #btnSave:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group #btnDelete:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group #btnPrint:disabled i,
        html body .user-profile-panel-sticky .sap-btn-group #btnCancel:disabled i {
            color: #64748b !important;
        }
    </style>
    <style>
        /* Automatically force all table records, list items, badges, select options, textareas, and input displays to uppercase globally (excluding Email & Password inputs) */
        table td:not(.no-uppercase):not([class*="email"]):not([class*="Email"]):not([class*="password"]):not([class*="Password"]),
        table th:not(.no-uppercase):not([class*="email"]):not([class*="Email"]):not([class*="password"]):not([class*="Password"]),
        table tr:not(.no-uppercase),
        .repo-item,
        .repo-item *,
        .compact-input:not(#emp_disp_sup_email):not([type="email"]):not(.email-field),
        .tr-rec-field-cap,
        #topic_active_label,
        .badge,
        select,
        select option,
        textarea,
        input:not(#emp_disp_sup_email):not([type="email"]):not([type="password"]):not(.email-field):not([name*="email"]):not([name*="Email"]):not([name*="password"]):not([name*="Password"]) {
            text-transform: uppercase !important;
        }

        /* Strict protection for emails and passwords */
        .no-uppercase,
        .no-uppercase *,
        [type="email"],
        [type="password"],
        [name*="email"],
        [name*="Email"],
        [name*="password"],
        [name*="Password"],
        [id*="email"],
        [id*="Email"],
        [class*="password"],
        [class*="Password"] {
            text-transform: none !important;
        }

        /* Access Level Badge Maroon Standard */
        .badge-access-level {
            background-color: #800000 !important;
            border-color: #800000 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
        }

        /* Quiz Menu / Action Buttons — Maroon Standard (High-Contrast White Text) */
        .btn-quiz-maroon {
            background-color: #800000 !important;
            border: 1.5px solid #a00000 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            transition: all 0.25s ease-in-out !important;
            box-shadow: 0 2px 6px rgba(128, 0, 0, 0.3) !important;
            opacity: 1 !important;
            display: inline-flex !important;
            align-items: center !important;
        }

        .btn-quiz-maroon:hover:not(:disabled),
        .btn-quiz-maroon:focus:not(:disabled) {
            background-color: #991b1b !important;
            color: #ffffff !important;
            border-color: #dc2626 !important;
            box-shadow: 0 0 12px rgba(220, 38, 38, 0.5) !important;
        }

        .btn-quiz-maroon:disabled {
            background-color: #580000 !important;
            border-color: #700000 !important;
            color: #ffffff !important;
            opacity: 0.85 !important;
            cursor: not-allowed !important;
        }

        /* Global Print Rule: Suppress Top Navbar & System Title across all prints */
        @media print {
            #greetingBar,
            .user-greeting-bar,
            nav.navbar,
            .navbar,
            .navbar-brand,
            .navbar-collapse,
            .navbar-nav,
            .navbar-toggler,
            .fixed-top,
            .system-title-text,
            .badge-program-id,
            .badge-access-level,
            .sap-top-panel,
            #toast-container,
            .modal,
            header {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                max-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden !important;
            }
            body {
                padding-top: 0 !important;
                margin-top: 0 !important;
                background: #ffffff !important;
            }
        }
    </style>
    @yield('styles')
</head>
<body class="{{ app()->getLocale() == 'ms' ? 'lang-ms' : '' }}">

@auth
<!-- Bekas Pemberitahuan Toast -->
<div id="toast-container" class="position-fixed p-3" style="z-index: 9999; min-width: 320px; max-width: 90%; top: 110px; left: 50%; transform: translateX(-50%) !important; pointer-events: none !important;"></div>

<!-- Modal Pengesahan Global -->
<div class="modal fade modal-obsidian modal-border-orange" id="confirmModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2100;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmTitle">{{ __('ui.confirm_action') ?: 'Confirm Action' }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-4 text-center">
                <i class="bi bi-question-circle text-warning mb-3" style="font-size: 3.5rem; filter: drop-shadow(0 0 10px rgba(255,159,67,0.3));"></i>
                <p class="mb-0 font-weight-bold" id="confirmMessage" style="font-size: 1.1rem; line-height: 1.4;"></p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-4 font-weight-bold xx-small" data-dismiss="modal">{{ __('ui.cancel') }}</button>
                <button type="button" class="btn btn-orange-glow px-4 font-weight-bold xx-small" id="confirmActionBtn">{{ __('ui.confirm') }}</button>
            </div>
        </div>
    </div>
</div>

@php 
    $actualLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
    $isDevUser = $actualLevelNum === 4;

    if (!$isDevUser) {
        session()->forget('test_level');
        $userLevelNum = $actualLevelNum;
    } elseif (request()->has('test_level')) {
        $reqLvl = request()->get('test_level');
        if ($reqLvl === 'reset' || $reqLvl === '00') {
            session()->forget('test_level');
            $userLevelNum = $actualLevelNum;
        } else {
            $userLevelNum = (int)$reqLvl;
            session(['test_level' => sprintf('%02d', $userLevelNum)]);
        }
    } elseif (session()->has('test_level')) {
        $userLevelNum = (int)session('test_level');
    } else {
        $userLevelNum = $actualLevelNum;
    }
    $userLevel = $userLevelNum;
    $dispLevel = sprintf('%02d', $userLevelNum);
    $isTesting = session()->has('test_level');
    
    // Hak Akses & Kebenaran selaras dengan GAMP 5:
    $hasHg01 = in_array($userLevel, [2, 4], true);
    $hasHg02 = in_array($userLevel, [2, 4], true);
    $canTM = $userLevel === 4;
    $canReport = $canTM || $userLevel === 5;
    $canEntry = in_array($userLevel, [2, 3, 4], true);
    $canKIV = in_array($userLevel, [2, 3, 4], true);
    $canEvalList = in_array($userLevel, [3, 4], true);
    $canFinalVer = $userLevel === 4;
    $canSettings = $userLevel === 4;
    $canAudit = $userLevel === 4;
    $canHg14 = in_array($userLevel, [3, 4], true);
@endphp

<!-- Bar Ucapan Atas -->
<div id="greetingBar">
    <div class="d-flex align-items-center">
        <i class="bi bi-person-circle mr-2 greeting-icon" style="font-size: 1.1rem;"></i>
        <div class="d-flex align-items-center">
            <span class="mr-1 greeting-text" style="font-weight: 500;">{{ __('ui.welcome') }},</span>
            <strong class="mr-1 greeting-text" style="text-shadow: 0 1px 2px rgba(0,0,0,0.2);">{{ session('user_name') }}</strong> 
            <span class="greeting-text" style="font-weight: 600;">({{ auth()->user()->EmpNo }})</span>
        </div>
    </div>
    <div class="d-flex align-items-center">
        <div class="mr-4 d-flex align-items-center" style="gap: 10px;">
            @stack('greeting_extra')
            <span class="badge-sys-pill badge-program-id">
                <i class="bi bi-cpu-fill mr-1"></i> PROGRAM ID : @yield('program_code', 'HG10')
            </span>
            <span class="badge-sys-pill badge-access-level {{ $dispLevel === '01' ? 'badge-lv01' : '' }}">
                <i class="bi bi-shield-lock-fill mr-1"></i> ACCESS LEVEL : {{ $dispLevel }} @if($isTesting) <span class="badge badge-warning text-dark ml-1" style="font-size: 9px; padding: 2px 4px;">PREVIEW</span> @endif
            </span>
        </div>
    </div>
</div>

<!-- Navigasi Utama -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="{{ url('/dashboard') }}">
            <img src="{{ asset('ain_logo.png') }}" alt="Logo" class="mr-3" style="height: 30px; width: auto;">
            <span class="system-title-text">TRAINING INFORMATION MANAGEMENT SYSTEM</span>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto ml-lg-4">

                <!-- Papan Pemuka (Sebelah Kiri) -->
                <li class="nav-item">
                    <a class="nav-link {{ Route::is('dashboard') || Route::is('admin.dashboard') || Route::is('supervisor.dashboard') || Route::is('user.dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-speedometer2"></i> {{ __('ui.dashboard') }}
                    </a>
                </li>
            </ul>

            <!-- Menu Penjajaran Kanan: Pilihan Bahasa, Tetapan, PELBAGAI, DEV, dan LOG KELUAR -->
            <ul class="navbar-nav ml-auto align-items-center">
                <!-- Kawalan Zum Skrin / Ketumpatan Paparan (Meneutralkan secara automatik Penskalaan Windows 11 125%/150%) -->
                <li class="nav-item mr-2">
                    <div class="zoom-controller-pill" title="Screen Zoom &amp; Display Density (Auto-neutralizes Windows 11 125%/150% scaling)">
                        <span class="zoom-label"><i class="bi bi-aspect-ratio"></i> ZOOM <span id="dprReadout" style="font-size:8px; opacity:0.7;"></span></span>
                        <button type="button" class="btn-zoom-opt btn-zoom-auto" onclick="setAintimsZoom('auto')" title="Auto-Fit (Automatically counteracts Windows 125%/150% scaling)">Auto</button>
                        <button type="button" class="btn-zoom-opt btn-zoom-100" onclick="setAintimsZoom('100')" title="100% Native Scale">100%</button>
                        <button type="button" class="btn-zoom-opt btn-zoom-80"  onclick="setAintimsZoom('80')"  title="80% Fit (Best for Windows 125% scale)">80%</button>
                        <button type="button" class="btn-zoom-opt btn-zoom-67"  onclick="setAintimsZoom('67')"  title="67% Compact (Best for Windows 150% scale)">67%</button>
                    </div>
                </li>

                <!-- Pilihan Bahasa (Sebelah Menu Jatuh Bawah Tetapan) -->
                <li class="nav-item mr-2">
                    <div style="display: inline-flex; background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.25); border-radius: 4px; padding: 2px; gap: 2px;">
                        <a href="{{ route('lang.switch', 'en') }}" style="padding: 2px 8px; font-size: 10px; font-weight: 800; border-radius: 3px; text-decoration: none; transition: all 0.2s; {{ app()->getLocale() == 'en' ? 'background: #004085; color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.3);' : 'color: #cbd5e1;' }}" title="English">
                            🇬🇧 EN
                        </a>
                        <a href="{{ route('lang.switch', 'ms') }}" style="padding: 2px 8px; font-size: 10px; font-weight: 800; border-radius: 3px; text-decoration: none; transition: all 0.2s; {{ app()->getLocale() == 'ms' ? 'background: #004085; color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.3);' : 'color: #cbd5e1;' }}" title="Bahasa Melayu">
                            🇲🇾 BM
                        </a>
                    </div>
                </li>

                <!-- Menu Jatuh Bawah Tetapan -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ Route::is('admin.settings') || Route::is('admin.audit') ? 'active' : '' }} {{ (!$canSettings && !$canAudit) ? 'disabled-menu-item' : '' }}" href="#" id="settingsDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        @if(!$canSettings && !$canAudit) <i class="bi bi-lock-fill text-danger mr-1" style="font-size: 11px;"></i> @endif
                        <i class="bi bi-gear-fill"></i> {{ __('ui.settings') }}
                    </a>
                    <div class="dropdown-menu bg-dark border-secondary shadow dropdown-menu-right" aria-labelledby="settingsDropdown">
                        <!-- 1. Tetapan Sistem -->
                        <a class="dropdown-item text-white {{ !$canSettings ? 'disabled-menu-item' : '' }}" href="{{ $canSettings ? route('admin.settings') : '#' }}" target="aintims_settings">
                            @if(!$canSettings) <i class="bi bi-lock-fill text-danger mr-1"></i> @else <i class="bi bi-sliders mr-1 text-primary"></i> @endif {{ __('ui.system_settings') }}
                        </a>
                        <!-- 2. Jejak Audit -->
                        <a class="dropdown-item text-white {{ !$canAudit ? 'disabled-menu-item' : '' }}" href="{{ $canAudit ? route('admin.audit') : '#' }}" target="aintims_audit">
                            @if(!$canAudit) <i class="bi bi-lock-fill text-danger mr-1"></i> @else <i class="bi bi-shield-shaded mr-1 text-warning"></i> @endif {{ __('ui.audit_trail') }}
                        </a>
                    </div>
                </li>

                <!-- Menu Jatuh Bawah Pelbagai (MISC) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ Route::is('training.*') || Route::is('evaluations*') || Route::is('hr.*') ? 'active' : '' }}" href="#" id="miscDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="bi bi-box-seam-fill"></i> {{ __('ui.misc') }}
                    </a>
                    <div class="dropdown-menu bg-dark border-secondary shadow dropdown-menu-right" aria-labelledby="miscDropdown" style="min-width: 320px;">
                        <a class="dropdown-item text-white {{ !$canTM ? 'disabled-menu-item' : '' }}" href="{{ $canTM ? route('training.index') : '#' }}" target="aintims_hg11">
                            @if(!$canTM) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-collection-fill mr-2 text-primary"></i> @endif {{ __('ui.all_training_records') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$canTM ? 'disabled-menu-item' : '' }}" href="{{ $canTM ? route('training.index', ['mode' => 'to_notify']) : '#' }}" target="aintims_to_notify">
                            @if(!$canTM) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-bell-fill mr-2 text-warning"></i> @endif {{ __('ui.training_to_notify') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$canEvalList ? 'disabled-menu-item' : '' }}" href="{{ $canEvalList ? route('evaluations', ['status' => 'To Evaluate']) : '#' }}" target="aintims_evaluations">
                            @if(!$canEvalList) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-clock-history mr-2 text-info"></i> @endif {{ __('ui.to_evaluate_tracking') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$canEvalList ? 'disabled-menu-item' : '' }}" href="{{ $canEvalList ? route('evaluations', ['status' => 'Overdue']) : '#' }}" target="aintims_overdue_evaluations">
                            @if(!$canEvalList) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-exclamation-triangle-fill mr-2 text-danger"></i> @endif {{ __('ui.overdue_evaluations') }}
                        </a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white {{ !$canTM ? 'disabled-menu-item' : '' }}" href="{{ $canTM ? route('training.topics.index') : '#' }}" target="aintims_hg03">
                            @if(!$canTM) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-journal-bookmark-fill mr-2 text-info"></i> @endif {{ __('ui.training_topic_master') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$canEntry ? 'disabled-menu-item' : '' }}" href="{{ $canEntry ? route('training.create') : '#' }}" target="aintims_hg05">
                            @if(!$canEntry) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-plus-circle-fill mr-2 text-success"></i> @endif {{ __('ui.add_new_training') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$canKIV ? 'disabled-menu-item' : '' }}" href="{{ $canKIV ? route('training.attendance') : '#' }}" target="aintims_hg08">
                            @if(!$canKIV) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-ui-checks mr-2 text-warning"></i> @endif {{ __('ui.attendance_verification') }}
                        </a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white {{ !$hasHg01 ? 'disabled-menu-item' : '' }}" href="{{ $hasHg01 ? route('hr.hg01.index') : '#' }}" target="aintims_hg01">
                            @if(!$hasHg01) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-person-workspace mr-2 text-info"></i> @endif {{ __('ui.hg01_title') }}
                        </a>
                        <a class="dropdown-item text-white {{ !$hasHg02 ? 'disabled-menu-item' : '' }}" href="{{ $hasHg02 ? route('hr.hg02.index') : '#' }}" target="aintims_hg02">
                            @if(!$hasHg02) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-person-workspace mr-2 text-warning"></i> @endif {{ __('ui.hg02_title') }}
                        </a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white {{ !$canHg14 ? 'disabled-menu-item' : '' }}" href="{{ $canHg14 ? route('training.setup.master') : '#' }}" target="aintims_hg13">
                            @if(!$canHg14) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-gear-wide-connected mr-2 text-warning"></i> @endif Quiz, OJT Criteria & Material Setup (HG13)
                        </a>
                        <a class="dropdown-item text-white {{ !$canReport ? 'disabled-menu-item' : '' }}" href="{{ $canReport ? route('training.print_on_demand') : '#' }}" target="aintims_hgr1">
                            @if(!$canReport) <i class="bi bi-lock-fill text-danger mr-2"></i> @else <i class="bi bi-printer-fill mr-2 text-primary"></i> @endif {{ __('ui.training_reports') }}
                        </a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white" href="{{ route('observation.form', ['mode' => 'blank']) }}" target="_blank">
                            <i class="bi bi-file-earmark-ruled mr-2 text-info"></i> Job Observation Form (TND Template)
                        </a>
                    </div>
                </li>

                <!-- DEV Dropdown -->
                @if($isDevUser)
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ session()->has('test_level') ? 'active text-warning font-weight-bold' : '' }}" href="#" id="devDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="bi bi-tools mr-1"></i> DEV @if(session()->has('test_level')) <span class="badge badge-warning text-dark ml-1">LV {{ session('test_level') }}</span> @endif
                    </a>
                    <div class="dropdown-menu bg-dark border-secondary shadow dropdown-menu-right" aria-labelledby="devDropdown">
                        <a class="dropdown-item text-white {{ !session()->has('test_level') ? 'active' : '' }}" href="{{ route('dashboard', ['test_level' => 'reset']) }}" target="aintims_dashboard">
                            <i class="bi bi-arrow-counterclockwise mr-2 text-success"></i> Reset to Actual Level ({{ str_pad($actualLevelNum, 2, '0', STR_PAD_LEFT) }})
                        </a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white {{ session('test_level') == '02' ? 'active' : '' }}" href="{{ route('dashboard', ['test_level' => '02']) }}" target="aintims_dashboard">
                            <i class="bi bi-eye-fill mr-2 text-warning"></i> [DEV] Preview Level 02 (Dept. Clerk)
                        </a>
                        <a class="dropdown-item text-white {{ session('test_level') == '03' ? 'active' : '' }}" href="{{ route('dashboard', ['test_level' => '03']) }}" target="aintims_dashboard">
                            <i class="bi bi-shield-check mr-2 text-info"></i> [DEV] Preview Level 03 (Supervisor)
                        </a>
                        <a class="dropdown-item text-white {{ session('test_level') == '01' ? 'active' : '' }}" href="{{ route('user.dashboard', ['test_level' => '01']) }}" target="aintims_user_dashboard">
                            <i class="bi bi-person-fill mr-2 text-secondary"></i> [DEV] Preview Level 01 (Normal Staff)
                        </a>
                    </div>
                </li>
                @endif

                <!-- Butang Log Keluar -->
                <li class="nav-item ml-2">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm sap-btn-danger font-weight-bold px-3">
                            <i class="bi bi-box-arrow-right mr-1"></i> {{ __('ui.logout') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
@endauth

<div class="container-fluid fixed-nav-padding">
    @yield('content')
</div>

<!-- Modal Pemberitahuan Berjaya -->
<div class="modal fade modal-obsidian modal-border-success" id="successModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2200;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px;">
        <div class="modal-content shadow-lg">
            <div class="modal-header justify-content-center" style="background-color: #22c55e; border-bottom: none !important;">
                <h6 class="modal-title font-weight-bold text-uppercase text-black mb-0" id="successModalTitle" style="letter-spacing: 1px; font-size: 11px; color: #000 !important;">SUCCESS</h6>
            </div>
            <div class="modal-body text-center py-4 px-4">
                <i class="bi bi-check-circle-fill text-success mb-3 d-block" style="font-size: 2.5rem; filter: drop-shadow(0 0 10px rgba(34,197,94,0.15));"></i>
                <h6 class="font-weight-bold text-uppercase mb-2" style="color: var(--text-body); font-size: 13px;">{{ __('ui.success') ?: 'SUCCESS' }}</h6>
                <p class="mb-0 px-4" style="color: var(--text-muted); font-size: 12px; line-height: 1.5;" id="successModalMessage"></p>
            </div>
            <div class="modal-footer justify-content-center pb-4">
                <button type="button" class="btn btn-glow-green px-5 font-weight-bold" data-dismiss="modal" style="font-size: 11px;">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tandatangan Elektronik (Pematuhan GAMP 5) -->
<div class="modal fade modal-obsidian modal-border-orange" id="esignModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2300;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-lock-fill mr-2 text-warning"></i>{{ __('ui.esign_title') ?: 'ELECTRONIC SIGNATURE' }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-4 px-4">
                <div class="text-center mb-3">
                    <p class="small text-muted mb-2">{{ __('ui.esign_compliance_msg') ?: 'In compliance with GAMP 5 and 21 CFR Part 11, please re-authenticate to sign this action.' }}</p>
                    <div id="esign-purpose-badge" class="badge badge-warning text-dark font-weight-bold py-1 px-3 mb-3" style="font-size: 11px; text-transform: uppercase;">SIGNING ACTION</div>
                </div>
                <div class="form-group mb-0">
                    <label class="xx-small font-weight-bold text-uppercase text-muted mb-1">{{ __('ui.reenter_password') ?: 'Re-enter Password' }}</label>
                    <input type="password" id="esign-password" class="form-control bg-dark text-white border-warning font-weight-bold text-center" placeholder="••••••••" style="letter-spacing: 4px; font-size: 1.2rem; height: 45px;">
                    <div id="esign-error" class="text-danger xx-small font-weight-bold mt-2 text-center" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer justify-content-center pb-4">
                <button type="button" class="btn btn-orange-glow btn-block mx-3 font-weight-bold py-2" id="esignConfirmBtn" style="font-size: 13px;">{{ __('ui.sign_authenticate') ?: 'SIGN & AUTHENTICATE' }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Lapisan Pemprosesan / Penyimpanan Global -->
<div id="processing-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 99999; background: rgba(15, 23, 42, 0.5) !important; backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px);">
    <div class="d-flex flex-column align-items-center justify-content-center h-100">
        <div class="card shadow-lg" style="width: 390px; max-width: 90vw; background: #ffffff !important; background-color: #ffffff !important; border: 2px solid #004085 !important; border-radius: 8px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.45), 0 0 25px rgba(0, 64, 133, 0.2) !important; opacity: 1 !important;">
            <div class="card-body p-4 text-center" style="background: #ffffff !important; background-color: #ffffff !important; border-radius: 6px;">
                <style>
                    @keyframes doc-bounce {
                        0%, 100% { transform: translateY(0); }
                        50% { transform: translateY(-10px); }
                    }
                </style>
                <div class="d-flex justify-content-center mb-3">
                    <div style="width: 64px; height: 64px; background: #e0f2fe; border: 2px solid #004085; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0, 64, 133, 0.2);">
                        <i class="bi bi-arrow-repeat" style="font-size: 2.2rem; display: inline-block; color: #004085 !important; animation: spin 2s linear infinite;"></i>
                    </div>
                </div>
                <h5 class="font-weight-bold mb-2 text-uppercase" style="color: #0f172a !important; font-weight: 800 !important; font-size: 15px; letter-spacing: 0.5px;" id="processing-title">SAVING DATA...</h5>
                <p class="font-weight-bold mb-3" style="color: #334155 !important; font-size: 11.5px; line-height: 1.45;" id="processing-message">Please wait while the system updates records.</p>
                
                <div class="progress" style="height: 10px; background-color: #e2e8f0 !important; border: 1px solid #cbd5e1 !important; border-radius: 10px; overflow: hidden; padding: 1.5px;">
                    <div id="processing-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%; background: linear-gradient(90deg, #004085 0%, #0284c7 100%) !important; border-radius: 8px; transition: width 0.4s ease;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- SYSTEM STARTUP & ASSETS INITIALIZATION MODAL                             -->
<!-- ========================================================================= -->
<div id="db-sync-hud-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('{{ asset('AIN_BG_NEW.png') }}') no-repeat center center fixed; background-size: cover; z-index: 100000; align-items: center; justify-content: center;">
    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.22); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);"></div>
    
    <div id="db-sync-card" class="card border-0" style="position: relative; z-index: 2; width: 490px; max-width: 95vw; background: #ffffff !important; border: 1.5px solid #cbd5e1 !important; border-radius: 8px; box-shadow: 0 25px 70px rgba(15, 23, 42, 0.35), 0 0 35px rgba(0, 64, 133, 0.15); overflow: hidden; transform: scale(0.65); opacity: 0; transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.3s ease;">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center px-4 py-3" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-bottom: 1.5px solid #cbd5e1;">
            <div class="d-flex align-items-center" style="gap: 12px;">
                <div style="position: relative; width: 12px; height: 12px;">
                    <span class="d-inline-block rounded-circle bg-primary" style="width: 10px; height: 10px; box-shadow: 0 0 8px #004085;"></span>
                    <span class="d-inline-block rounded-circle bg-primary position-absolute" style="width: 10px; height: 10px; top: 0; left: 0; animation: ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite; opacity: 0.65;"></span>
                </div>
                <div>
                    <h6 class="font-weight-extrabold mb-0 text-uppercase" style="font-size: 13px; letter-spacing: 0.8px; color: #004085 !important; font-weight: 900 !important;">
                        Loading Assets
                    </h6>
                    <div class="font-weight-bold" style="font-size: 9.5px; letter-spacing: 0.4px; color: #64748b !important;">
                        WORKSPACE INITIALIZATION
                    </div>
                </div>
            </div>
            
            <div class="d-flex align-items-center" style="gap: 6px;">
                <button type="button" class="btn btn-sm btn-light border" onclick="window.runSyncInBackground();" title="Continue in background" style="font-size: 11px; padding: 2px 8px; font-weight: 800; border-radius: 4px; color: #475569;">
                    <i class="bi bi-dash-lg"></i>
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="p-4" style="background: #ffffff;">
            <!-- Status Card -->
            <div class="d-flex align-items-center p-3 mb-3 rounded" style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-left: 5px solid #004085; gap: 14px;">
                <div id="hud-active-icon-box" class="d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #e0f2fe; border: 1.5px solid #004085; color: #004085; font-size: 20px; flex-shrink: 0;">
                    <i id="hud-active-icon" class="bi bi-arrow-repeat spin-slow"></i>
                </div>
                <div style="flex-grow: 1; min-width: 0;">
                    <div id="hud-active-table" class="font-weight-bold text-truncate mb-0.5" style="font-size: 12.5px; color: #0f172a !important; font-weight: 800 !important;">
                        Loading Assets...
                    </div>
                    <div id="hud-active-desc" class="text-truncate font-weight-bold" style="font-size: 11px; color: #64748b !important;">
                        Please wait while application assets and workspace are being prepared.
                    </div>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="mb-1">
                <div class="d-flex justify-content-between align-items-center mb-1.5 font-weight-bold" style="font-size: 11px;">
                    <span style="color: #0f172a !important; font-weight: 800;">
                        <i class="bi bi-cpu mr-1" style="color: #004085;"></i> <span id="hud-progress-step-text">Loading Assets...</span>
                    </span>
                    <span id="hud-progress-percent" class="font-monospace font-weight-extrabold" style="color: #004085; font-size: 13px; font-weight: 900;">
                        0%
                    </span>
                </div>
                <div class="progress" style="height: 10px; background: #e2e8f0; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; padding: 1.5px;">
                    <div id="hud-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%; border-radius: 4px; background: linear-gradient(90deg, #004085 0%, #0284c7 50%, #15803d 100%); transition: width 0.35s cubic-bezier(0.4, 0, 0.2, 1);"></div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="d-flex justify-content-between align-items-center px-4 py-2.5" style="background: #f8fafc; border-top: 1.5px solid #cbd5e1;">
            <div class="d-flex align-items-center font-weight-bold" style="font-size: 10.5px; color: #334155; gap: 6px;">
                <i class="bi bi-shield-check text-success"></i>
                <span id="hud-footer-status">System security &amp; integrity verified.</span>
            </div>
            
            <div class="d-flex" style="gap: 8px;">
                <button type="button" class="btn btn-sm font-weight-bold sap-btn-blue" id="btnHudBackground" onclick="window.runSyncInBackground();" style="font-size: 11px; padding: 4px 14px; border-radius: 4px; height: 28px; min-height: 28px;">
                    <i class="bi bi-box-arrow-in-down-right mr-1"></i> Continue in Background
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Floating Background Status Pill -->
<div id="sync-minimized-pill" onclick="window.reopenSyncHUD();" class="cursor-pointer" style="display: none; position: fixed; bottom: 20px; right: 24px; z-index: 99999; background: #ffffff; border: 1.5px solid #004085; border-radius: 6px; padding: 8px 16px; box-shadow: 0 8px 30px rgba(15, 23, 42, 0.2), 0 0 15px rgba(0, 64, 133, 0.2); color: #0f172a; font-size: 11px; font-weight: 800; align-items: center; gap: 10px; cursor: pointer; transition: all 0.25s ease;">
    <span id="pill-spinner" class="spinner-border spinner-border-sm" role="status" style="width: 13px; height: 13px; border-width: 2px; color: #004085; flex-shrink: 0;"></span>
    <div style="line-height: 1.25;">
        <div class="d-flex align-items-center" style="gap: 6px;">
            <span id="pill-title" style="font-weight: 800; color: #004085; text-transform: uppercase; font-size: 11px;">SYSTEM ASSETS:</span>
            <span id="pill-active-table" class="font-weight-bold" style="max-width: 170px; color: #0f172a; font-size: 11px;">Loading Assets...</span>
            <span id="pill-percent" class="badge" style="background: #e0f2fe; color: #004085; border: 1px solid #93c5fd; font-size: 9.5px; font-weight: 800;">0%</span>
        </div>
        <div id="pill-status-text" style="font-size: 9px; color: #64748b; font-weight: 600; margin-top: 1px;">
            Loading in background &bull; Workspace is ready
        </div>
    </div>
</div>

<style>
    @keyframes ping {
        75%, 100% {
            transform: scale(2);
            opacity: 0;
        }
    }
    .spin-slow {
        animation: spin 2s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    #hud-terminal-log::-webkit-scrollbar {
        width: 6px;
    }
    #hud-terminal-log::-webkit-scrollbar-track {
        background: #04060a;
    }
    #hud-terminal-log::-webkit-scrollbar-thumb {
        background: #1e293b;
        border-radius: 3px;
    }

    /* High-Contrast Executive Light Mode System Modal Buttons */
    #sysModalConfirmBtn {
        background-color: #15803d !important;
        background-image: none !important;
        border: 1.5px solid #14532d !important;
        color: #ffffff !important;
        font-size: 11.5px !important;
        font-weight: 800 !important;
        padding: 5px 20px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        box-shadow: 0 2px 6px rgba(21, 128, 61, 0.4) !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #sysModalConfirmBtn:hover {
        background-color: transparent !important;
        background-image: none !important;
        border: 1.5px solid #15803d !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(21, 128, 61, 0.35) !important;
    }
    #sysModalCancelBtn {
        background-color: #ffffff !important;
        background-image: none !important;
        border: 1.5px solid #64748b !important;
        color: #334155 !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 5px 16px !important;
        border-radius: 4px !important;
        text-transform: uppercase !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #sysModalCancelBtn:hover {
        background-color: #f1f5f9 !important;
        border-color: #0f172a !important;
        color: #0f172a !important;
    }
    .sap-btn-success {
        background-color: #15803d !important;
        background-image: none !important;
        border: 1.5px solid #14532d !important;
        color: #ffffff !important;
        font-weight: 800 !important;
    }
</style>

<!-- Kotak Dialog Mesej Sistem Tersuai Boleh Digunakan Semula Global -->
<div class="modal fade" id="systemMessageModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1085;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); overflow: hidden;">
            <div class="modal-header py-2.5 px-3" id="sysModalHeader" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-bold d-flex align-items-center mb-0" style="font-size: 13px; color: #ffffff;">
                    <i id="sysModalIcon" class="bi bi-exclamation-triangle-fill text-warning mr-2" style="font-size: 16px;"></i>
                    <span id="sysModalTitleText">ATTENTION REQUIRED</span>
                </h5>
                <button type="button" class="close text-white opacity-80" data-dismiss="modal" aria-label="Close" style="font-size: 18px; outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-dark" style="background-color: #ffffff;">
                <p id="sysModalMessageText" class="mb-0 font-weight-semibold" style="font-size: 12.5px; line-height: 1.5; color: #1e293b;"></p>
            </div>
            <div class="modal-footer p-2 justify-content-end" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <button type="button" class="btn sap-btn-dark mr-2" id="sysModalCancelBtn" data-dismiss="modal" style="display: none;">Cancel</button>
                <button type="button" class="btn sap-btn-dark" id="sysModalConfirmBtn" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap4.min.js"></script>

<script>
    // Konfigurasi URL Asas & Laluan Global untuk AINTRIMS
    (function() {
        var serverBasePath = "{{ rtrim(request()->getBaseUrl(), '/') }}";
        var clientBasePath = '';
        var p = (window.location && window.location.pathname) ? window.location.pathname : '';
        var pLower = p.toLowerCase();
        
        if (pLower.startsWith('/aintims/') || pLower === '/aintims') {
            clientBasePath = p.substring(0, 8);
        } else if (pLower.startsWith('/aintimsystem/') || pLower === '/aintimsystem') {
            clientBasePath = p.substring(0, 13);
        } else {
            var knownSegments = [
                '/training', '/employee', '/supervisor', '/dashboard', '/flow-menu', 
                '/tee', '/login', '/logout', '/public', '/api', '/records', '/hr', 
                '/profile', '/settings', '/notifications'
            ];
            for (var i = 0; i < knownSegments.length; i++) {
                var idx = pLower.indexOf(knownSegments[i]);
                if (idx > 0) {
                    clientBasePath = p.substring(0, idx);
                    break;
                }
            }
        }

        window.APP_BASE_PATH = clientBasePath || serverBasePath || '';
        window.APP_BASE_URL = (window.location.origin || '') + window.APP_BASE_PATH;
    })();

    // Konfigurasi Token CSRF Global untuk semua permintaan jQuery AJAX
    if (typeof $ !== 'undefined' && $.ajaxSetup) {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    }

    // Pra-penapis AJAX Global: Halakan semula URL relatif-akar ke laluan asas secara automatik
    if (typeof $ !== 'undefined' && $.ajaxPrefilter) {
        $.ajaxPrefilter(function(options, originalOptions, jqXHR) {
            if (options.url && typeof options.url === 'string' && options.url.startsWith('/') && window.APP_BASE_PATH) {
                if (!options.url.startsWith(window.APP_BASE_PATH + '/') && options.url !== window.APP_BASE_PATH) {
                    options.url = window.APP_BASE_PATH + options.url;
                }
            }
        });
    }

    // Pemintas fetch Global: Halakan semula URL relatif-akar ke laluan asas secara automatik
    if (typeof window.fetch === 'function') {
        const _origFetch = window.fetch;
        window.fetch = function(input, init) {
            if (typeof input === 'string' && input.startsWith('/') && window.APP_BASE_PATH) {
                if (!input.startsWith(window.APP_BASE_PATH + '/') && input !== window.APP_BASE_PATH) {
                    input = window.APP_BASE_PATH + input;
                }
            }
            return _origFetch.call(this, input, init);
        };
    }
</script>

<script>
    /**
     * Fungsi Makluman Modal Sistem Tersuai Global
     * Menggantikan pop timbul amaran pelayar lalai merentas keseluruhan aplikasi
     */
    window.showSystemModal = function(options) {
        const title = options.title || 'ATTENTION REQUIRED';
        const message = options.message || '';
        const type = options.type || 'warning';
        const btnText = options.btnText || 'OK';
        let onConfirm = options.onConfirm || null;
        const autoClose = options.autoClose !== undefined ? options.autoClose : (type === 'success');
        const autoCloseTimeout = options.autoCloseTimeout || 1800; // 1.8s ideal human reading time

        if (window._sysModalTimer) {
            clearTimeout(window._sysModalTimer);
            window._sysModalTimer = null;
        }

        $('#sysModalCancelBtn').hide();
        $('#sysModalTitleText').text(title);
        $('#sysModalMessageText').html(message);
        
        const iconEl = $('#sysModalIcon');
        iconEl.removeClass().addClass('bi mr-2');
        
        if (type === 'warning' || type === 'danger') {
            iconEl.addClass('bi-exclamation-triangle-fill text-warning');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #7f1d1d 0%, #1e293b 100%)').css('border-bottom', '2px solid #dc2626');
        } else if (type === 'success') {
            iconEl.addClass('bi-check-circle-fill text-success');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #14532d 0%, #1e293b 100%)').css('border-bottom', '2px solid #22c55e');
        } else {
            iconEl.addClass('bi-info-circle-fill text-info');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #1e293b 0%, #0f172a 100%)').css('border-bottom', '2px solid #004085');
        }

        const confirmBtn = $('#sysModalConfirmBtn');
        confirmBtn.text(btnText).removeClass('sap-btn-success').addClass('sap-btn-dark');

        const handleDismiss = function() {
            if (window._sysModalTimer) {
                clearTimeout(window._sysModalTimer);
                window._sysModalTimer = null;
            }
            $('#systemMessageModal').modal('hide');
            if (typeof onConfirm === 'function') {
                const cb = onConfirm;
                onConfirm = null;
                cb();
            }
        };

        confirmBtn.off('click').on('click', handleDismiss);

        $('#systemMessageModal').off('hidden.bs.modal').on('hidden.bs.modal', function() {
            if (window._sysModalTimer) {
                clearTimeout(window._sysModalTimer);
                window._sysModalTimer = null;
            }
        });

        $('#systemMessageModal').modal('show');

        // Ciri tutup automatik (masa membaca ideal 1.8s)
        if (autoClose) {
            window._sysModalTimer = setTimeout(() => {
                handleDismiss();
            }, autoCloseTimeout);
        }
    };

    window.showSystemAlert = function(message, title = 'ATTENTION REQUIRED', type = 'warning', onConfirm = null) {
        window.showSystemModal({ title: title, message: message, type: type, onConfirm: onConfirm });
    };

    window.showSystemConfirm = function(options) {
        const title = options.title || 'CONFIRM ACTION';
        const message = options.message || '';
        const type = options.type || 'info';
        const confirmText = options.confirmText || 'Confirm';
        const cancelText = options.cancelText || 'Cancel';
        const onConfirm = options.onConfirm || null;
        const onCancel = options.onCancel || null;

        if (window._sysModalTimer) {
            clearTimeout(window._sysModalTimer);
            window._sysModalTimer = null;
        }

        $('#sysModalTitleText').text(title);
        $('#sysModalMessageText').html(message);

        const iconEl = $('#sysModalIcon');
        iconEl.removeClass().addClass('bi mr-2');

        if (type === 'warning' || type === 'danger') {
            iconEl.addClass('bi-exclamation-triangle-fill text-warning');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #7f1d1d 0%, #1e293b 100%)').css('border-bottom', '2px solid #dc2626');
        } else if (type === 'success') {
            iconEl.addClass('bi-check-circle-fill text-success');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #14532d 0%, #1e293b 100%)').css('border-bottom', '2px solid #22c55e');
        } else {
            iconEl.addClass('bi-shield-check text-primary');
            $('#sysModalHeader').css('background', 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)').css('border-bottom', '2px solid #004085');
        }

        const cancelBtn = $('#sysModalCancelBtn');
        cancelBtn.text(cancelText).show();

        const confirmBtn = $('#sysModalConfirmBtn');
        confirmBtn.text(confirmText).removeClass('sap-btn-dark').addClass('sap-btn-success');

        cancelBtn.off('click').on('click', function() {
            cancelBtn.hide();
            confirmBtn.removeClass('sap-btn-success').addClass('sap-btn-dark');
            $('#systemMessageModal').modal('hide');
            if (typeof onCancel === 'function') onCancel();
        });

        confirmBtn.off('click').on('click', function() {
            cancelBtn.hide();
            confirmBtn.removeClass('sap-btn-success').addClass('sap-btn-dark');
            $('#systemMessageModal').modal('hide');
            if (typeof onConfirm === 'function') onConfirm();
        });

        $('#systemMessageModal').modal('show');
    };

    // Sekat amaran DataTables secara global (Mengelakkan pop timbul "DataTable warning: ...")
    if (typeof $ !== 'undefined' && $.fn.dataTable) {
        $.fn.dataTable.ext.errMode = 'none';

        // Halang pengisian automatik medan carian pelayar secara global untuk semua DataTables
        $.extend(true, $.fn.dataTable.defaults, {
            "initComplete": function() {
                const wrapper = $(this).closest('.dataTables_wrapper');
                const $searchInput = wrapper.find('div.dataTables_filter input');
                if ($searchInput.length) {
                    // 1. Tetapkan kepada baca sahaja pada mulanya bagi menyekat enjin pengisian automatik pelayar
                    $searchInput.attr('readonly', true);
                    $searchInput.attr('autocomplete', 'new-password'); // lumpuhkan pengisian automatik sepenuhnya
                    $searchInput.val('');
                    
                    // 2. Buang status baca sahaja apabila pengguna benar-benar fokus atau klik untuk menaip
                    $searchInput.on('focus click', function() {
                        $(this).removeAttr('readonly');
                    });
                    
                    // 3. Kosongkan secara paksa dengan kelewatan (Pelayar sering mengisi SELEPAS inisialisasi halaman/skrip)
                    setTimeout(() => {
                        $searchInput.val('');
                        const api = this.api ? this.api() : $(this).DataTable();
                        if (api && typeof api.search === 'function') {
                            api.search('').draw(false);
                        }
                    }, 500);
                }
            }
        });
    }

    window.addEventListener('themeChanged', function(e) {
        // Kendalikan pertukaran tema jika diperlukan
    });

    /**
     * Pembantu Kemajuan / Pemprosesan Global
     */
    window.startProcessing = function(title = 'SAVING DATA...', message = 'Please wait while the system updates...') {
        if (typeof title === 'object' && title !== null) {
            message = title.message || title.subtitle || message;
            title = title.title || 'SAVING DATA...';
        }
        $('#processing-title').text(String(title).toUpperCase());
        $('#processing-message').text(message);
        $('#processing-bar').stop(true, true).css('width', '0%');
        $('#processing-overlay').stop(true, true).fadeIn(200);
        
        // Animasikan secara automatik ke 90% selama 1.5 saat untuk menunjukkan aktiviti
        $('#processing-bar').animate({ width: '90%' }, 1500);
    };

    window.stopProcessing = function() {
        $('#processing-bar').stop().css('width', '100%');
        setTimeout(() => {
            $('#processing-overlay').stop(true, false).fadeOut(250);
        }, 250);
    };

    /**
     * Global Transaction Success Modal
     */
    function showSuccessCard(title, message) {
        window.showSystemModal({
            title: title ? title.toUpperCase() : 'TRANSACTION COMPLETED',
            message: message || 'Transaction saved successfully.',
            type: 'success',
            btnText: 'OK'
        });
    }
    window.showSuccessCard = showSuccessCard;
    window.showSuccess = function(msgOrTitle, msg) {
        if (msg) {
            showSuccessCard(msgOrTitle, msg);
        } else {
            showSuccessCard('SUCCESS', msgOrTitle);
        }
    };

    /**
     * Global System Notification Modal Box
     */
    function showAlert(type, title, message) {
        window.showSystemModal({
            title: title ? title.toUpperCase() : 'SYSTEM NOTIFICATION',
            message: message || '',
            type: type || 'info',
            btnText: 'OK'
        });
    }
</script>

@if(session('success'))
<script>
    showAlert('success', 'Success', "{{ session('success') }}");
</script>
@endif

@if(session('error'))
<script>
    showAlert('danger', 'Error', "{{ session('error') }}");
</script>
@endif

<script>
    /**
     * Global Electronic Signature Function (GAMP 5) - Bypassed per user request
     * @param {string} purpose - Meaning of signature (e.g. "Final Verification")
     * @param {function} onSigned - Callback if authentication succeeds
     */
    function showESign(purpose, onSigned) {
        // GAMP 5 re-validation bypassed per user request
        if (typeof onSigned === 'function') {
            onSigned();
        }
    }

    /**
     * Global Elegant Confirmation Function
     * @param {string} title - Modal Title
     * @param {string} message - Question/Message
     * @param {function} onConfirm - Callback if confirmed
     */
    function showConfirm(title, message, onConfirm) {
        $('#confirmTitle').text(title);
        $('#confirmMessage').text(message);
        $('#confirmModal').modal('show');
        
        // Nyahikat klik sebelumnya bagi mengelakkan pencetus berganda
        $('#confirmActionBtn').off('click').on('click', function() {
            $('#confirmModal').modal('hide');
            if (typeof onConfirm === 'function') onConfirm();
        });
    }

    /**
     * GAMP 5: Inactivity Auto-Logout (15 Minutes) - DISABLED DURING DEVELOPMENT
     */
    /*
    (function() {
        let timeout;
        const idleTime = 15 * 60 * 1000; // 15 minutes

        function resetTimer() {
            // Auto logout disabled during development
            return;
            clearTimeout(timeout);
            timeout = setTimeout(logout, idleTime);
        }

        function logout() {
            // Log to console for debugging/audit context
            console.warn('Inactivity detected. Logging out for GAMP 5 compliance.');
            
            // Show a quick overlay before redirecting
            if (typeof window.startProcessing === 'function') {
                window.startProcessing('SESSION EXPIRED', 'Redirecting to login due to inactivity...');
            }
            
            // Perform logout via form submission to ensure CSRF and session invalidation
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("logout") }}';
            
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            
            form.appendChild(csrf);
            document.body.appendChild(form);
            form.submit();
        }

        // List of events to reset the timer
        window.onload = resetTimer;
        window.onmousemove = resetTimer;
        window.onmousedown = resetTimer; // catches touchscreen taps as well
        window.ontouchstart = resetTimer; // explicit touchscreen support
        window.onclick = resetTimer;     // catches touchpad clicks
        window.onkeypress = resetTimer;   
        window.addEventListener('scroll', resetTimer, true); // improved scroll detection
    })();
    */

    /**
     * Pengimbas automatik untuk mengenal pasti alamat e-mel dan medan kata laluan secara dinamik
     * dan mengecualikannya daripada penukaran huruf besar global.
     */
    function scanAndProtect() {
        // Lindungi input, select, dan textarea
        document.querySelectorAll('input, select, textarea').forEach(el => {
            const name = (el.getAttribute('name') || '').toLowerCase();
            const id = (el.getAttribute('id') || '').toLowerCase();
            const type = (el.getAttribute('type') || '').toLowerCase();
            if (name.includes('email') || id.includes('email') || type === 'email' ||
                name.includes('password') || id.includes('password') || type === 'password') {
                el.classList.add('no-uppercase');
                el.style.setProperty('text-transform', 'none', 'important');
            }
        });

        // Imbas elemen teks (seperti sel jadual dan label deskriptif)
        document.querySelectorAll('td, th, span, div, p, a, strong, small').forEach(el => {
            if (el.children.length === 0) { // Hanya sahkan daun/blok teks ringkas
                const text = el.innerText || el.textContent;
                // Pemadanan corak asas untuk alamat e-mel
                if (text.includes('@') && text.includes('.')) {
                    el.classList.add('no-uppercase');
                    el.style.setProperty('text-transform', 'none', 'important');
                }
            }
        });
    }

    /**
     * Perlindungan seluruh aplikasi terhadap pengurus kata laluan pelayar yang mengisi kotak carian
     * dengan nombor pekerja pengguna yang log masuk (cth. C2535). Memastikan input carian bermula kosong.
     */
    function preventSearchAutofill() {
        const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
        const searchInputs = document.querySelectorAll(
            'input[type="text"][id*="search" i], input[type="text"][id*="filter" i], ' +
            'input[type="text"][name*="search" i], input[type="text"][name*="filter" i], ' +
            'input[type="search"], input[placeholder*="search" i], input[placeholder*="filter" i], ' +
            '.dynamic-search-input, [id="filterOjtNo"], [id="sessionSearch"], [id="staffSearchInput"], [id*="OjtNo" i]'
        );

        searchInputs.forEach(input => {
            // Nyahaktifkan heuristik pengisian automatik pelayar asli
            input.setAttribute('autocomplete', 'off');
            input.setAttribute('aria-autocomplete', 'none');
            input.setAttribute('autocorrect', 'off');
            input.setAttribute('autocapitalize', 'off');
            input.setAttribute('spellcheck', 'false');
            
            // Tandakan apabila pengguna manusia sebenar menaip supaya carian manual tidak dikosongkan
            if (!input.dataset.listenerBound) {
                input.dataset.listenerBound = "1";
                input.addEventListener('keydown', function() { this.dataset.humanTyped = "1"; });
            }

            const currentVal = (input.value || '').trim().toUpperCase();
            const isAutoFilled = currentVal === 'C2535' || (userEmpNo && currentVal === userEmpNo.toUpperCase());
            
            // Jika pengurus kata laluan pelayar memasukkan userEmpNo / C2535 ke dalam medan carian secara automatik tanpa taipan manusia
            if (isAutoFilled && input.dataset.humanTyped !== "1") {
                input.value = '';
                // Cetuskan acara supaya jadual dinamik menapis semula dengan bersih
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('keyup', { bubbles: true }));
                if (typeof $ !== 'undefined') {
                    $(input).trigger('input').trigger('keyup').trigger('change');
                }
            }
        });
    }

    // Jalankan secara automatik semasa pemuatan dan pada selang masa awal bagi menyekat pengisian automatik pelayar
    document.addEventListener('DOMContentLoaded', function() {
        scanAndProtect();
        preventSearchAutofill();
        setTimeout(preventSearchAutofill, 50);
        setTimeout(preventSearchAutofill, 150);
        setTimeout(preventSearchAutofill, 300);
        setTimeout(preventSearchAutofill, 600);
    });
    window.addEventListener('load', function() {
        scanAndProtect();
        preventSearchAutofill();
        setTimeout(preventSearchAutofill, 100);
        setTimeout(preventSearchAutofill, 300);
        setTimeout(preventSearchAutofill, 800);
        setTimeout(preventSearchAutofill, 1500);
    });
    
    // Imbas secara berkala untuk meliputi pemaparan dinamik (DataTables, AJAX, pemaparan mirip Vue/React)
    setInterval(scanAndProtect, 300);
    setInterval(scanAndProtect, 1000);
    setInterval(preventSearchAutofill, 400);
    
    // Imbas selepas AJAX jQuery selesai (meliputi titik akhir sistem)
    if (typeof $ !== 'undefined') {
        $(document).ajaxComplete(function() {
            setTimeout(scanAndProtect, 50);
            setTimeout(scanAndProtect, 300);
            setTimeout(preventSearchAutofill, 50);
            setTimeout(preventSearchAutofill, 200);
        });
    }

    /**
     * Enterprise Database Mirror Sync HUD Engine
     */
    /* =========================================================================
     * Enterprise System Startup & Background Assets Loader Engine
     * ========================================================================= */
    window._isSyncHudRunning = false;
    window._isSyncMinimized = false;
    
    window.runDatabaseSyncHUD = function(options = {}) {
        if (window._isSyncHudRunning) {
            if (window._isSyncMinimized) {
                window.reopenSyncHUD();
            }
            return;
        }
        window._isSyncHudRunning = true;
        window._isSyncMinimized = false;

        const $overlay = $('#db-sync-hud-overlay');
        const $pill = $('#sync-minimized-pill');
        const $pillTitle = $('#pill-title');
        const $pillActiveTable = $('#pill-active-table');
        const $pillPercent = $('#pill-percent');
        const $pillStatusText = $('#pill-status-text');
        const $pillSpinner = $('#pill-spinner');
        
        const $activeTable = $('#hud-active-table');
        const $activeDesc = $('#hud-active-desc');
        const $progressBar = $('#hud-progress-bar');
        const $progressPercent = $('#hud-progress-percent');
        const $stepText = $('#hud-progress-step-text');
        const $footerStatus = $('#hud-footer-status');

        $pill.hide();

        // Tunjukkan dialog permulaan pantas
        $overlay.fadeIn(180).css('display', 'flex');
        setTimeout(function() {
            $('#db-sync-card').css({
                'transform': 'scale(1)',
                'opacity': '1'
            });
        }, 30);

        // Peringkat 1: Permulaan pantas (Paparan "Loading Assets" 2-3 saat)
        $activeTable.text('Loading Assets...');
        $activeDesc.text('Please wait while application assets and workspace are prepared.');
        $progressBar.css('width', '45%');
        $progressPercent.text('45%');
        $stepText.text('Loading Assets...');

        setTimeout(function() {
            // Peringkat 2: Memuatkan aset & modul ke 90%
            $activeTable.text('Loading Assets...');
            $activeDesc.text('Finalizing workspace setup...');
            $progressBar.css('width', '90%');
            $progressPercent.text('90%');
            $stepText.text('Loading Assets...');

            setTimeout(function() {
                // Peringkat 3: Siap sedia untuk pengguna & beralih ke latar belakang secara automatik (~2.5s)
                $progressBar.css('width', '100%');
                $progressPercent.text('100%');
                $activeTable.text('System Ready');
                $activeDesc.text('Workspace initialized.');
                $footerStatus.html('<span class="text-success font-weight-bold"><i class="bi bi-check-circle-fill mr-1"></i> System ready.</span>');

                // Minimakan dialog serta-merta selepas 250ms supaya pengguna terus dapat bekerja
                setTimeout(function() {
                    window.runSyncInBackground();

                    // Sediakan pil terapung di latar belakang
                    $pillTitle.text('SYSTEM ASSETS:');
                    $pillActiveTable.text('Loading Assets...');
                    $pillPercent.text('0%');
                    $pillStatusText.html('Loading in background &bull; Workspace is ready');

                    $.ajax({
                        url: '{{ route("api.sync.manifest") }}',
                        method: 'GET',
                        success: function(res) {
                            if (!res.success) {
                                $pill.fadeOut(300);
                                window._isSyncHudRunning = false;
                                return;
                            }

                            const manifest = res.manifest || [];
                            const totalTables = manifest.length;
                            const isReachable = res.is_reachable;
                            let completedCount = 0;
                            let totalSyncedRecords = 0;
                            let totalTimeMs = 0;

                            function syncNext(index) {
                                if (index >= totalTables) {
                                    // Selesai memuatkan semua aset di latar belakang
                                    $pillSpinner.replaceWith('<i id="pill-spinner" class="bi bi-check-circle-fill text-success mr-1" style="font-size: 14px;"></i>');
                                    $pillTitle.css('color', '#15803d').text('SYSTEM ASSETS:');
                                    $pillActiveTable.css('color', '#15803d').text('All Assets Loaded');
                                    $pillPercent.css({ 'background': '#dcfce7', 'color': '#15803d', 'border-color': '#86efac' }).text('100%');
                                    $pillStatusText.html('<span class="text-success font-weight-bold">System assets up-to-date &bull; Ready</span>');

                                    // Tutup modal jika dibuka semula
                                    $activeTable.text('All Assets Loaded');
                                    $activeDesc.text('System assets and cache are fully up-to-date.');
                                    $progressBar.css('width', '100%');
                                    $progressPercent.text('100%');
                                    $stepText.text('Completed');

                                    // Pudarkan pil terapung selepas 2.5 saat
                                    setTimeout(function() {
                                        $pill.fadeOut(500);
                                        window._isSyncHudRunning = false;
                                        window._isSyncMinimized = false;
                                    }, 2500);

                                    // Maklumkan backend penyelarasan selesai
                                    $.ajax({
                                        url: '{{ route("api.sync.complete") }}',
                                        method: 'POST',
                                        data: {
                                            _token: '{{ csrf_token() }}',
                                            total_synced_tables: totalTables,
                                            total_synced_records: totalSyncedRecords,
                                            total_time_ms: Math.round(totalTimeMs),
                                            is_offline: !isReachable
                                        }
                                    });
                                    return;
                                }

                                const item = manifest[index];
                                const currentTableNum = index + 1;
                                const livePercent = Math.round((currentTableNum / totalTables) * 100);

                                // Kemas kini status pil latar belakang tanpa butiran teknikal nama jadual
                                $pillActiveTable.text('Loading Assets...');
                                $pillPercent.text(`${livePercent}%`);
                                $pillStatusText.html(`Loading in background (${livePercent}%) &bull; Workspace is ready`);

                                // Kemas kini modal jika dibuka
                                $activeTable.text('Loading Assets...');
                                $activeDesc.text('Loading workspace assets in background.');
                                $progressBar.css('width', `${livePercent}%`);
                                $progressPercent.text(`${livePercent}%`);
                                $stepText.text(`Loading Assets (${livePercent}%)...`);

                                $.ajax({
                                    url: `/api/sync/table/${item.key}`,
                                    method: 'POST',
                                    data: { _token: '{{ csrf_token() }}' },
                                    success: function(tableRes) {
                                        completedCount++;
                                        const records = tableRes.records_count || 0;
                                        totalSyncedRecords += (records > 0 ? records : 0);
                                        totalTimeMs += (tableRes.time_ms || 0);

                                        setTimeout(function() {
                                            syncNext(index + 1);
                                        }, 15);
                                    },
                                    error: function() {
                                        completedCount++;
                                        setTimeout(function() {
                                            syncNext(index + 1);
                                        }, 15);
                                    }
                                });
                            }

                            // Mula memuatkan aset di latar belakang
                            syncNext(0);
                        },
                        error: function() {
                            $pill.fadeOut(300);
                            window._isSyncHudRunning = false;
                        }
                    });

                }, 500);
            }, 550);
        }, 450);
    };

    window.runSyncInBackground = function() {
        window._isSyncMinimized = true;
        $('#db-sync-card').css({
            'transform': 'scale(0.65)',
            'opacity': '0'
        });
        setTimeout(function() {
            $('#db-sync-hud-overlay').fadeOut(200);
            $('#sync-minimized-pill').fadeIn(300).css('display', 'inline-flex');
        }, 200);
    };

    window.reopenSyncHUD = function() {
        window._isSyncMinimized = false;
        $('#sync-minimized-pill').fadeOut(150);
        $('#db-sync-hud-overlay').fadeIn(200).css('display', 'flex');
        setTimeout(function() {
            $('#db-sync-card').css({
                'transform': 'scale(1)',
                'opacity': '1'
            });
        }, 30);
    };

    window.dismissSyncHUD = function() {
        $('#db-sync-card').css({
            'transform': 'scale(0.75)',
            'opacity': '0'
        });
        setTimeout(function() {
            $('#db-sync-hud-overlay').fadeOut(250);
            $('#sync-minimized-pill').fadeOut(250);
            window._isSyncHudRunning = false;
            window._isSyncMinimized = false;
        }, 200);
    };
</script>

@if(session('needs_post_login_sync') || request()->has('sync'))
<script>
    $(document).ready(function() {
        // Mulakan penyelarasan pangkalan data secara automatik serta-merta selepas pengesahan pengguna atau pada ?sync=1
        window.runDatabaseSyncHUD({ autoStart: true });
    });
</script>
@endif

<!-- Pengurus Tab Pintar Seluruh Sistem: Fokus tab Chrome sedia ada berbanding membuka tab pendua -->
<script>
    (function() {
        const myTabName = "{{ $currentTabName }}";
        window.name = myTabName;

        // Pendaftaran tetingkap dikongsi merentas hierarki pembuka (opener)
        function getTabRegistry() {
            let root = window;
            try {
                while (root.opener && !root.opener.closed) {
                    root = root.opener;
                }
            } catch(e) {}
            
            try {
                if (!root._aintimsWindows) {
                    root._aintimsWindows = {};
                }
                return root._aintimsWindows;
            } catch(e) {
                if (!window._aintimsWindows) {
                    window._aintimsWindows = {};
                }
                return window._aintimsWindows;
            }
        }

        // Daftarkan diri dalam pendaftaran yang dikongsi
        const registry = getTabRegistry();
        registry[myTabName] = window;
        if (window.opener && !window.opener.closed) {
            try {
                if (window.opener._aintimsWindows) {
                    window.opener._aintimsWindows[myTabName] = window;
                }
            } catch(e) {}
        }

        // BroadcastChannel untuk pemberitahuan & pengaktifan rentas tab segera
        let tabChannel = null;
        if ('BroadcastChannel' in window) {
            try {
                tabChannel = new BroadcastChannel('aintims_tab_channel');
                tabChannel.onmessage = function(ev) {
                    const msg = ev.data;
                    if (!msg) return;
                    if (msg.action === 'ACTIVATE_TAB' && msg.target === window.name) {
                        try { window.focus(); } catch(e) {}
                        if (msg.url) {
                            try {
                                const targetUrl = new URL(msg.url, window.location.origin).href;
                                if (window.location.href !== targetUrl) {
                                    window.location.href = targetUrl;
                                }
                            } catch(e) {
                                if (window.location.href !== msg.url) {
                                    window.location.href = msg.url;
                                }
                            }
                        }
                        const cleanTitle = document.title.replace(/^⚡\s*/, '');
                        document.title = "⚡ " + cleanTitle;
                        setTimeout(function() { document.title = cleanTitle; }, 2500);
                    }
                };
            } catch(e) {}
        }

        // Fungsi untuk memfokus atau membuka tab sasaran tanpa tab pendua
        window.openOrFocusAintimsTab = function(href, targetName) {
            if (!href || href === '#' || href.startsWith('javascript:')) return;

            const reg = getTabRegistry();
            const currentName = window.name || myTabName;

            // 1. Jika mengklik pautan ke tab/halaman aktif SEMASA:
            if (targetName === currentName) {
                try {
                    const targetUrl = new URL(href, window.location.origin).href;
                    if (window.location.href !== targetUrl) {
                        window.location.href = targetUrl;
                    }
                } catch(e) {
                    window.location.href = href;
                }
                window.focus();
                return;
            }

            // 2. Periksa sama ada sasaran ialah tetingkap pembuka secara langsung:
            try {
                if (window.opener && !window.opener.closed && window.opener.name === targetName) {
                    try {
                        const targetUrl = new URL(href, window.location.origin).href;
                        if (window.opener.location.href !== targetUrl) {
                            window.opener.location.href = targetUrl;
                        }
                    } catch(e) {
                        window.opener.location.href = href;
                    }
                    window.opener.focus();
                    return;
                }
            } catch(e) {}

            // 3. Periksa sama ada tetingkap sasaran wujud dalam pendaftaran rentas tab dan masih terbuka:
            let existingWin = null;
            try {
                existingWin = reg[targetName];
                if (existingWin && existingWin.closed) {
                    delete reg[targetName];
                    existingWin = null;
                }
            } catch(e) {
                existingWin = null;
            }

            if (existingWin) {
                try {
                    const targetUrl = new URL(href, window.location.origin).href;
                    if (existingWin.location.href !== targetUrl) {
                        existingWin.location.href = targetUrl;
                    }
                    existingWin.focus();
                    return;
                } catch(e) {
                    // Sandaran ke postMessage / window.open jika rentas-asal atau dihadkan
                }
            }

            // 4. Maklumkan tab sedia ada melalui BroadcastChannel:
            if (tabChannel) {
                try {
                    tabChannel.postMessage({
                        action: 'ACTIVATE_TAB',
                        target: targetName,
                        url: href
                    });
                } catch(e) {}
            }

            // 5. Buka / sasarkan tetingkap bernama (tanpa noopener supaya pelayar menggunakan semula tetingkap bernama):
            try {
                const win = window.open(href, targetName);
                if (win) {
                    reg[targetName] = win;
                    try { win.focus(); } catch (err) {}
                }
            } catch(e) {
                window.location.href = href;
            }
        };

        // Pemintas klik global
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[target^="aintims_"]');
            if (link) {
                const targetName = link.getAttribute('target');
                const href = link.getAttribute('href');
                if (href && href !== '#' && !href.startsWith('javascript:')) {
                    e.preventDefault();
                    window.openOrFocusAintimsTab(href, targetName);
                }
            }
        });
    })();

    // Kawalan Zum Paparan & Penskalaan Global (v3 — transform:scale)
    window.setAintimsZoom = function(val) {
        var dpr = window.devicePixelRatio || 1;
        var pct;

        if (val === 'auto') {
            // Auto: songsangan DPR
            var rawPct = Math.round((1 / dpr) * 20) * 5;
            pct = Math.min(100, Math.max(60, rawPct));
            localStorage.setItem('aintims_display_zoom', 'auto');
        } else {
            pct = parseInt(val, 10) || 100;
            localStorage.setItem('aintims_display_zoom', String(pct));
        }

        if (window._aintimsZoomApply) window._aintimsZoomApply(pct);
        window.updateZoomUI();
    };

    window.updateZoomUI = function() {
        var saved = localStorage.getItem('aintims_display_zoom') || 'auto';
        var dpr   = window.devicePixelRatio || 1;

        // Tunjukkan bacaan DPR untuk diagnostik
        var readout = document.getElementById('dprReadout');
        if (readout) readout.textContent = '(DPR:' + dpr.toFixed(2) + ')';

        document.querySelectorAll('.btn-zoom-opt').forEach(function(btn) { btn.classList.remove('active'); });
        if (saved === 'auto') {
            document.querySelectorAll('.btn-zoom-auto').forEach(function(btn) { btn.classList.add('active'); });
        } else if (saved === '100') {
            document.querySelectorAll('.btn-zoom-100').forEach(function(btn) { btn.classList.add('active'); });
        } else if (saved === '80') {
            document.querySelectorAll('.btn-zoom-80').forEach(function(btn) { btn.classList.add('active'); });
        } else if (saved === '67') {
            document.querySelectorAll('.btn-zoom-67').forEach(function(btn) { btn.classList.add('active'); });
        }
    };

    // Inisialisasi automatik UI zum apabila DOM sedia
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', window.updateZoomUI);
    } else {
        window.updateZoomUI();
    }
</script>

@yield('scripts')
</body>
</html>
